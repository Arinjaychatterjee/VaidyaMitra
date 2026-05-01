<?php
/**
 * Patient Triage API Routes
 * Handles severity calculation and patient report management
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/symptomSeverity.php';

// Get request method and URI
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Route matching
if ($uri === '/api/patients' && $method === 'POST') {
    // Register new patient with severity calculation
    createPatient();
} elseif ($uri === '/api/patients/severity' && $method === 'POST') {
    // Calculate severity without saving
    calculateSeverity();
} elseif (preg_match('#^/api/patients/([^/]+)/reports$#', $uri, $matches) && $method === 'POST') {
    // Add report to patient
    addReport($matches[1]);
} elseif (preg_match('#^/api/patients/([^/]+)/reports$#', $uri, $matches) && $method === 'GET') {
    // Get all reports for patient
    getReports($matches[1]);
} elseif (preg_match('#^/api/patients/([^/]+)/reports/([^/]+)$#', $uri, $matches) && $method === 'DELETE') {
    // Delete a report
    deleteReport($matches[1], $matches[2]);
} elseif (preg_match('#^/api/patients/([^/]+)$#', $uri, $matches) && $method === 'GET') {
    // Get patient by ID
    getPatient($matches[1]);
} else {
    header('Content-Type: application/json');
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found']);
}

/**
 * Create a new patient with automatic severity calculation
 */
function createPatient() {
    try {
        $db = connectDB();
        $collection = $db->patients;
        
        // Get JSON input
        $input = json_decode(file_get_contents('php://input'), true);
        
        $healthId = $input['healthId'] ?? null;
        $symptoms = $input['symptoms'] ?? [];
        $specialistAssigned = $input['specialistAssigned'] ?? null;
        
        if (!$healthId || !$specialistAssigned) {
            sendResponse(400, ['error' => 'healthId and specialistAssigned are required']);
            return;
        }
        
        // Calculate severity
        $severityScore = calculateSeverity($symptoms);
        $severityInfo = getSeverityLabel($severityScore);
        
        $document = [
            'healthId' => $healthId,
            'symptoms' => $symptoms,
            'severityScore' => $severityScore,
            'severityLabel' => $severityInfo['label'],
            'specialistAssigned' => $specialistAssigned,
            'reports' => [],
            'timestamp' => new MongoDB\BSON\UTCDateTime(time() * 1000)
        ];
        
        $result = $collection->insertOne($document);
        
        $patient = $document;
        $patient['_id'] = (string)$result->getInsertedId();
        
        sendResponse(201, [
            'message' => 'Patient entry registered successfully',
            'patient' => $patient,
            'severity' => $severityInfo
        ]);
    } catch (Exception $e) {
        sendResponse(500, ['error' => $e->getMessage()]);
    }
}

/**
 * Calculate severity based on symptoms (without saving)
 */
function calculateSeverity() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $symptoms = $input['symptoms'] ?? [];
        
        if (empty($symptoms)) {
            sendResponse(400, ['error' => 'Symptoms array is required']);
            return;
        }
        
        $severityScore = calculateSeverity($symptoms);
        $severityInfo = getSeverityLabel($severityScore);
        
        sendResponse(200, [
            'symptoms' => $symptoms,
            'severityScore' => $severityScore,
            'severity' => $severityInfo,
            'message' => 'Severity calculated based on provided symptoms'
        ]);
    } catch (Exception $e) {
        sendResponse(500, ['error' => $e->getMessage()]);
    }
}

/**
 * Add a report to an existing patient
 */
function addReport($patientId) {
    try {
        $db = connectDB();
        $collection = $db->patients;
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        $reportType = $input['reportType'] ?? null;
        $reportUrl = $input['reportUrl'] ?? null;
        $description = $input['description'] ?? '';
        
        if (!$reportType || !$reportUrl) {
            sendResponse(400, ['error' => 'reportType and reportUrl are required']);
            return;
        }
        
        $report = [
            'reportId' => 'RPT-' . time() . '-' . bin2hex(random_bytes(4)),
            'reportType' => $reportType,
            'reportUrl' => $reportUrl,
            'description' => $description,
            'uploadedAt' => new MongoDB\BSON\UTCDateTime(time() * 1000)
        ];
        
        $result = $collection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($patientId)],
            ['$push' => ['reports' => $report]]
        );
        
        if ($result->getMatchedCount() === 0) {
            sendResponse(404, ['error' => 'Patient not found']);
            return;
        }
        
        sendResponse(201, [
            'message' => 'Report added successfully',
            'report' => $report
        ]);
    } catch (Exception $e) {
        sendResponse(500, ['error' => $e->getMessage()]);
    }
}

/**
 * Get all reports for a patient
 */
function getReports($patientId) {
    try {
        $db = connectDB();
        $collection = $db->patients;
        
        $patient = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($patientId)]);
        
        if (!$patient) {
            sendResponse(404, ['error' => 'Patient not found']);
            return;
        }
        
        sendResponse(200, [
            'patientId' => $patientId,
            'reports' => $patient->reports ?? []
        ]);
    } catch (Exception $e) {
        sendResponse(500, ['error' => $e->getMessage()]);
    }
}

/**
 * Delete a report from a patient
 */
function deleteReport($patientId, $reportId) {
    try {
        $db = connectDB();
        $collection = $db->patients;
        
        $result = $collection->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId($patientId)],
            ['$pull' => ['reports' => ['reportId' => $reportId]]]
        );
        
        if ($result->getMatchedCount() === 0) {
            sendResponse(404, ['error' => 'Patient not found']);
            return;
        }
        
        if ($result->getModifiedCount() === 0) {
            sendResponse(404, ['error' => 'Report not found']);
            return;
        }
        
        sendResponse(200, ['message' => 'Report deleted successfully']);
    } catch (Exception $e) {
        sendResponse(500, ['error' => $e->getMessage()]);
    }
}

/**
 * Get patient by ID
 */
function getPatient($patientId) {
    try {
        $db = connectDB();
        $collection = $db->patients;
        
        $patient = $collection->findOne(['_id' => new MongoDB\BSON\ObjectId($patientId)]);
        
        if (!$patient) {
            sendResponse(404, ['error' => 'Patient not found']);
            return;
        }
        
        $patientArray = iterator_to_array($patient);
        $patientArray['_id'] = (string)$patient->_id;
        
        sendResponse(200, $patientArray);
    } catch (Exception $e) {
        sendResponse(500, ['error' => $e->getMessage()]);
    }
}

/**
 * Send JSON response
 */
function sendResponse($statusCode, $data) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}