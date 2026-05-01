<?php
require __DIR__ . '/config/db.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, ['error' => 'Method not allowed. Please use POST.']);
}

try {
    $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $action = $input['action'] ?? '';

    if ($action === 'register') {
        registerPatient($input);
    }

    if ($action === 'login') {
        loginPatient($input);
    }

    respond(400, ['error' => 'Invalid auth action.']);
} catch (JsonException $exception) {
    respond(400, ['error' => 'Invalid JSON body.']);
} catch (Throwable $exception) {
    respond(500, ['error' => $exception->getMessage()]);
}

function registerPatient(array $input): void
{
    $name = trim((string) ($input['name'] ?? ''));
    $aadharNumber = preg_replace('/\D+/', '', (string) ($input['aadharNumber'] ?? ''));

    if ($name === '' || !preg_match('/^\d{12}$/', $aadharNumber)) {
        respond(422, ['error' => 'Enter a valid name and 12-digit Aadhar number.']);
    }

    $db = connectDB();
    $users = $db->users;
    $aadharHash = hashAadhar($aadharNumber);
    $existingUser = $users->findOne(['aadharHash' => $aadharHash]);

    if ($existingUser) {
        respond(200, [
            'message' => 'Patient already registered.',
            'healthId' => $existingUser['healthId'],
            'requiresExistingOtp' => true,
        ]);
    }

    $healthId = createHealthId($users);
    $totpSecret = createBase32Secret();

    $users->insertOne([
        'name' => $name,
        'healthId' => $healthId,
        'aadharHash' => $aadharHash,
        'totpSecret' => $totpSecret,
        'createdAt' => new MongoDB\BSON\UTCDateTime(),
    ]);

    respond(201, [
        'message' => 'Patient registered successfully.',
        'healthId' => $healthId,
        'totpSetupKey' => $totpSecret,
    ]);
}

function loginPatient(array $input): void
{
    $healthId = strtoupper(trim((string) ($input['healthId'] ?? '')));
    $otp = preg_replace('/\D+/', '', (string) ($input['otp'] ?? ''));

    if ($healthId === '' || !preg_match('/^\d{6}$/', $otp)) {
        respond(422, ['error' => 'Enter a valid Health ID and 6-digit OTP.']);
    }

    $db = connectDB();
    $user = $db->users->findOne(['healthId' => $healthId]);

    if (!$user || empty($user['totpSecret']) || !verifyTotp((string) $user['totpSecret'], $otp)) {
        respond(401, ['error' => 'Invalid Health ID or OTP.']);
    }

    $token = createSessionToken($healthId);

    respond(200, [
        'message' => 'Authenticated successfully.',
        'token' => $token,
        'user' => [
            'healthId' => $healthId,
            'name' => $user['name'] ?? 'Patient',
        ],
    ]);
}

function createHealthId(MongoDB\Collection $users): string
{
    do {
        $healthId = 'VM-' . date('Y') . '-' . random_int(100000, 999999);
    } while ($users->countDocuments(['healthId' => $healthId]) > 0);

    return $healthId;
}

function hashAadhar(string $aadharNumber): string
{
    return hash_hmac('sha256', $aadharNumber, getAuthSecret('AUTH_HASH_SECRET'));
}

function createSessionToken(string $healthId): string
{
    $payload = [
        'sub' => $healthId,
        'iat' => time(),
        'exp' => time() + 3600,
    ];

    $encodedPayload = base64UrlEncode(json_encode($payload));
    $signature = base64UrlEncode(hash_hmac('sha256', $encodedPayload, getAuthSecret('AUTH_TOKEN_SECRET'), true));

    return $encodedPayload . '.' . $signature;
}

function verifyTotp(string $secret, string $otp, int $window = 1): bool
{
    $timeStep = 30;
    $counter = (int) floor(time() / $timeStep);

    for ($offset = -$window; $offset <= $window; $offset++) {
        if (hash_equals(generateTotp($secret, $counter + $offset), $otp)) {
            return true;
        }
    }

    return false;
}

function generateTotp(string $secret, int $counter): string
{
    $key = base32Decode($secret);
    $binaryCounter = pack('N*', 0) . pack('N*', $counter);
    $hash = hash_hmac('sha1', $binaryCounter, $key, true);
    $offset = ord(substr($hash, -1)) & 0x0f;
    $code = (
        ((ord($hash[$offset]) & 0x7f) << 24) |
        ((ord($hash[$offset + 1]) & 0xff) << 16) |
        ((ord($hash[$offset + 2]) & 0xff) << 8) |
        (ord($hash[$offset + 3]) & 0xff)
    ) % 1000000;

    return str_pad((string) $code, 6, '0', STR_PAD_LEFT);
}

function createBase32Secret(int $length = 32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';

    for ($i = 0; $i < $length; $i++) {
        $secret .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    return $secret;
}

function base32Decode(string $input): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $input = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input));
    $buffer = 0;
    $bitsLeft = 0;
    $output = '';

    foreach (str_split($input) as $char) {
        $value = strpos($alphabet, $char);

        if ($value === false) {
            continue;
        }

        $buffer = ($buffer << 5) | $value;
        $bitsLeft += 5;

        if ($bitsLeft >= 8) {
            $bitsLeft -= 8;
            $output .= chr(($buffer >> $bitsLeft) & 0xff);
        }
    }

    return $output;
}

function getAuthSecret(string $name): string
{
    return $_ENV[$name] ?? $_SERVER[$name] ?? getenv($name) ?: 'dev-local-secret-change-me';
}

function base64UrlEncode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit();
}
