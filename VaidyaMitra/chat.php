<?php
require __DIR__ . '/vendor/autoload.php';

// Load the environment variables (.env should be in the backend/ folder)
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad(); // Prevents a fatal PHP crash if the .env file is missing

// Allow Cross-Origin requests from your frontend
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle CORS preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Please use POST.']);
    exit();
}

// Fetch the API key from environment variables
$apiKey = $_ENV['GEMINI_API_KEY'] ?? $_SERVER['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY') ?? null;
if (!$apiKey) {
    http_response_code(500);
    echo json_encode(['error' => 'GEMINI_API_KEY is not set in the environment.']);
    exit();
}

// Get POST data sent by the frontend
$input = json_decode(file_get_contents('php://input'), true);
$contents = [];

if (isset($input['messages']) && is_array($input['messages'])) {
    // Allows passing a complete chat history array
    $contents = $input['messages'];
} elseif (isset($input['message'])) {
    // Fallback: Allows passing just a single string message
    $contents = [
        [
            "role" => "user",
            "parts" => [ ["text" => $input['message']] ]
        ]
    ];
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Please provide a "message" or "messages" array in the JSON body.']);
    exit();
}

// Define the Gemini API endpoint using the recommended 2.5-flash model
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent";
$payload = json_encode(["contents" => $contents]);

// Initialize cURL to make the request to Google
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "x-goog-api-key: " . $apiKey
]);

// Execute and capture response
$response = curl_exec($ch);

if (curl_errno($ch)) {
    $error_msg = curl_error($ch);
    http_response_code(500);
    echo json_encode(['error' => "cURL Error: $error_msg"]);
    curl_close($ch);
    exit();
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

http_response_code($httpCode);

// Return the Gemini API response directly to the frontend
echo $response;