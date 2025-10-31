<?php
require_once 'config.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON input']);
    exit();
}

// Extract student details
$studentName = trim($input['studentName'] ?? '');
$studentEmail = trim($input['studentEmail'] ?? '');
$studentPhone = trim($input['studentPhone'] ?? '');

// Validate required fields
if (empty($studentName) || empty($studentEmail) || empty($studentPhone)) {
    http_response_code(400);
    echo json_encode(['error' => 'All fields (name, email, phone) are required']);
    exit();
}

// Validate email format
if (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email format']);
    exit();
}

try {
    // Generate unique lead ID
    $leadId = generateUniqueId();
    
    // Create JWT-like authentication payload
    $payload = [
        'access' => 'exam-portal',
        'studentName' => $studentName,
        'studentEmail' => $studentEmail,
        'studentPhone' => $studentPhone,
        'lead_id' => $leadId,
        'issuedAt' => time() * 1000, // milliseconds
        'iat' => time(),
        'exp' => time() + (48 * 60 * 60) // 48 hours
    ];
    
    // Simple JWT creation (header.payload.signature)
    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
    $encodedHeader = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
    $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    
    // Create signature
    global $JWT_SECRET;
    $signature = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $JWT_SECRET, true);
    $encodedSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    
    $authKey = $encodedHeader . '.' . $encodedPayload . '.' . $encodedSignature;
    
    // Create the exam access link
    global $FRONTEND_URL;
    $examUrl = $FRONTEND_URL . '/exam-access?token=' . $authKey;
    
    // Manually construct response with different field names
    $result = [
        'status' => 'success',
        'message' => 'Exam link generated successfully',
        'link' => $examUrl,
        'student' => [
            'name' => $studentName,
            'email' => $studentEmail,
            'phone' => $studentPhone,
            'leadId' => $leadId
        ]
    ];
    
    // Send response directly
    http_response_code(200);
    echo json_encode($result);
    exit();
    
} catch (Exception $e) {
    error_log('Error generating exam link: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Failed to generate exam link']);
    exit();
}
?>