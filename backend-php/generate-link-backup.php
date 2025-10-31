<?php
require_once 'config.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendError('Invalid JSON input');
}

// Extract student details
$studentName = trim($input['studentName'] ?? '');
$studentEmail = trim($input['studentEmail'] ?? '');
$studentPhone = trim($input['studentPhone'] ?? '');

// Validate required fields
if (empty($studentName) || empty($studentEmail) || empty($studentPhone)) {
    sendError('All fields (name, email, phone) are required');
}

// Validate email format
if (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
    sendError('Invalid email format');
}

try {
    // Generate a unique lead ID (UUID-like)
    $leadId = bin2hex(random_bytes(16));
    $leadId = substr($leadId, 0, 8) . '-' . substr($leadId, 8, 4) . '-' . 
              substr($leadId, 12, 4) . '-' . substr($leadId, 16, 4) . '-' . 
              substr($leadId, 20, 12);
    
    // Create JWT-like token payload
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
    
    $token = $encodedHeader . '.' . $encodedPayload . '.' . $encodedSignature;
    
    // Create the exam access link
    global $FRONTEND_URL;
    $examLink = $FRONTEND_URL . '/exam-access?token=' . $token;
    
    sendResponse([
        'message' => 'Exam link generated successfully',
        'examLink' => $examLink,
        'studentDetails' => [
            'name' => $studentName,
            'email' => $studentEmail,
            'phone' => $studentPhone,
            'leadId' => $leadId
        ]
    ]);
    
} catch (Exception $e) {
    error_log('Error generating exam link: ' . $e->getMessage());
    sendError('Failed to generate exam link', 500);
}
?>