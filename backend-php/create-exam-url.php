<?php
require_once 'config.php';
setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '{"error":"Method not allowed"}';
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo '{"error":"Invalid JSON input"}';
    exit();
}

$studentName = trim($input['studentName'] ?? '');
$studentEmail = trim($input['studentEmail'] ?? '');
$studentPhone = trim($input['studentPhone'] ?? '');

// Try multiple possible field names for leadId
$leadId = '';
if (isset($input['leadId']) && !empty(trim($input['leadId']))) {
    $leadId = trim($input['leadId']);
} elseif (isset($input['lead_id']) && !empty(trim($input['lead_id']))) {
    $leadId = trim($input['lead_id']);
} elseif (isset($input['LeadId']) && !empty(trim($input['LeadId']))) {
    $leadId = trim($input['LeadId']);
}

// Check for scheduling parameters
$scheduledDate = trim($input['scheduledDate'] ?? '');
$scheduledTime = trim($input['scheduledTime'] ?? '');

// If scheduling is requested, redirect to schedule-exam-link.php logic
if (!empty($scheduledDate) || !empty($scheduledTime)) {
    // Both date and time must be provided for scheduling
    if (empty($scheduledDate) || empty($scheduledTime)) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Both scheduledDate and scheduledTime are required for scheduled link generation',
            'note' => 'For immediate link generation, omit both fields'
        ]);
        exit();
    }
    
    // Validate and parse date/time
    try {
        $scheduledDateTime = $scheduledDate . ' ' . $scheduledTime;
        $dateTimeObj = new DateTime($scheduledDateTime, new DateTimeZone('Asia/Kolkata'));
        $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
        
        if ($dateTimeObj <= $now) {
            http_response_code(400);
            echo json_encode([
                'error' => 'Scheduled date/time must be in the future',
                'currentTime' => $now->format('Y-m-d H:i:s'),
                'scheduledTime' => $dateTimeObj->format('Y-m-d H:i:s')
            ]);
            exit();
        }
        
        // Redirect to scheduling logic
        require_once 'schedule-exam-link.php';
        exit();
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Invalid date/time format',
            'message' => $e->getMessage()
        ]);
        exit();
    }
}

// Debug: Log received data
error_log('Received data: ' . json_encode($input));
error_log('Available keys: ' . implode(', ', array_keys($input)));
error_log('After processing - Name: "' . $studentName . '", Email: "' . $studentEmail . '", Phone: "' . $studentPhone . '", LeadId: "' . $leadId . '"');

// Check each field individually and provide specific error
$missingFields = [];
if (empty($studentName)) $missingFields[] = 'studentName';
if (empty($studentEmail)) $missingFields[] = 'studentEmail';
if (empty($studentPhone)) $missingFields[] = 'studentPhone';
if (empty($leadId)) $missingFields[] = 'leadId';

if (!empty($missingFields)) {
    http_response_code(400);
    echo '{"error":"Missing or empty fields: ' . implode(', ', $missingFields) . '", "receivedFields": ' . json_encode(array_keys($input)) . ', "debug": {"studentName": "' . $studentName . '", "studentEmail": "' . $studentEmail . '", "studentPhone": "' . $studentPhone . '", "leadId": "' . $leadId . '"}}';
    exit();
}

if (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo '{"error":"Invalid email"}';
    exit();
}

// Use the provided leadId instead of generating a new one

// Create payload
$payload = [
    'access' => 'exam-portal',
    'studentName' => $studentName,
    'studentEmail' => $studentEmail,
    'studentPhone' => $studentPhone,
    'lead_id' => $leadId,
    'issuedAt' => time() * 1000,
    'iat' => time(),
    'exp' => time() + (48 * 60 * 60)
];

// Create JWT
$header = '{"alg":"HS256","typ":"JWT"}';
$encodedHeader = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
$encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');

$signature = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $JWT_SECRET, true);
$encodedSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

$authKey = $encodedHeader . '.' . $encodedPayload . '.' . $encodedSignature;
$examUrl = $FRONTEND_URL . '/exam-access?token=' . $authKey;

// Build clean response with only examLink and studentDetails
$cleanResponse = [];
$cleanResponse['examLink'] = $examUrl;
$cleanResponse['studentDetails'] = [];
$cleanResponse['studentDetails']['name'] = $studentName;
$cleanResponse['studentDetails']['email'] = $studentEmail;
$cleanResponse['studentDetails']['phone'] = $studentPhone;
$cleanResponse['studentDetails']['leadId'] = $leadId;

// Output clean response
http_response_code(200);
echo json_encode($cleanResponse);
?>