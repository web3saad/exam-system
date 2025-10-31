<?php
require_once 'config.php';

setCorsHeaders();

// Log errors but don't display them (to keep JSON response clean)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// CRM Integration function
function notifyCRM($submissionData) {
    global $CRM_WEBHOOK_URL;
    
    if (empty($CRM_WEBHOOK_URL)) {
        return;
    }
    
    if (!isset($submissionData['leadId']) || empty($submissionData['leadId'])) {
        return;
    }
    
    try {
        // Append the lead_id to the base webhook URL
        $webhookUrl = $CRM_WEBHOOK_URL . $submissionData['leadId'];
        
        // Prepare payload in LeadsSquared format
        $webhookPayload = [
            [
                "Attribute" => "mx_Exam_Score",
                "Value" => (string)$submissionData['scorePercentage']
            ]
        ];
        
        error_log("Sending webhook to CRM: " . $webhookUrl);
        error_log("CRM Payload (LeadsSquared format): " . json_encode($webhookPayload));
        
        // Send POST request using cURL
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $webhookUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($webhookPayload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        error_log("CRM webhook sent successfully: " . $httpCode);
        
    } catch (Exception $e) {
        error_log('Failed to send CRM webhook: ' . $e->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed', 405);
}

// Get JSON input
$rawInput = file_get_contents('php://input');
error_log('Raw input received: ' . $rawInput);

$input = json_decode($rawInput, true);
error_log('JSON decode result: ' . ($input ? 'SUCCESS' : 'FAILED'));
error_log('JSON decode error: ' . json_last_error_msg());

if (!$input) {
    error_log('Failed to decode JSON input');
    sendError('Invalid JSON input: ' . json_last_error_msg());
}

try {
    error_log('Attempting to connect to database...');
    $pdo = getDBConnection();
    error_log('Database connection successful');
    
    // Extract data from request
    $submittedAt = $input['submittedAt'] ?? date('Y-m-d H:i:s');
    $timeSpent = $input['timeSpent'] ?? 0;
    $completionPercentage = $input['completionPercentage'] ?? 0;
    $answers = $input['answers'] ?? [];
    $studentName = $input['studentName'] ?? '';
    $studentEmail = $input['studentEmail'] ?? '';
    $studentPhone = $input['studentPhone'] ?? '';
    $questionsAttempted = $input['questionsAttempted'] ?? 0;
    $correctAnswers = $input['correctAnswers'] ?? 0;
    $scorePercentage = $input['scorePercentage'] ?? 0;
    $token = $input['token'] ?? '';
    
    error_log('Received submission data: ' . json_encode([
        'studentName' => $studentName,
        'studentEmail' => $studentEmail,
        'questionsAttempted' => $questionsAttempted,
        'correctAnswers' => $correctAnswers,
        'scorePercentage' => $scorePercentage
    ]));
    
    if (empty($token)) {
        error_log('No token provided in submission');
        sendError('Token is required');
    }
    
    error_log('Verifying token: ' . substr($token, 0, 20) . '...');
    // Verify and decode token
    $tokenPayload = verifyToken($token);
    if (!$tokenPayload) {
        error_log('Token verification failed');
        sendError('Invalid or expired token', 401);
    }
    error_log('Token verified successfully. Payload: ' . json_encode($tokenPayload));
    
    // Extract data from token
    $leadId = $tokenPayload['lead_id'] ?? '';
    $examAccessLink = $FRONTEND_URL . '/exam-access?token=' . $token;
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Check if this token has already been used
        $tokenHash = hashToken($token);
        $stmt = $pdo->prepare('SELECT id FROM used_tokens WHERE token_hash = ?');
        $stmt->execute([$tokenHash]);
        
        if ($stmt->fetch()) {
            $pdo->rollback();
            sendError('This exam has already been submitted', 409);
        }
        
        // Insert exam submission
        error_log('Preparing to insert exam submission into database');
        $stmt = $pdo->prepare('
            INSERT INTO exam_submissions
            (submitted_at, time_spent, completion_percentage, answers, 
             student_name, student_email, student_phone, lead_id,
             questions_attempted, correct_answers, score_percentage, exam_access_link)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $insertResult = $stmt->execute([
            $submittedAt,
            $timeSpent,
            $completionPercentage,
            json_encode($answers),
            $studentName,
            $studentEmail,
            $studentPhone,
            $leadId,
            $questionsAttempted,
            $correctAnswers,
            $scorePercentage,
            $examAccessLink
        ]);
        
        if (!$insertResult) {
            error_log('Failed to insert exam submission. Error: ' . print_r($stmt->errorInfo(), true));
            throw new Exception('Failed to insert exam submission');
        }
        error_log('Exam submission inserted successfully. ID: ' . $pdo->lastInsertId());
        
        // Mark token as used
        $stmt = $pdo->prepare('INSERT INTO used_tokens (token_hash, student_email) VALUES (?, ?)');
        $stmt->execute([$tokenHash, $studentEmail]);
        
        // Commit transaction
        $pdo->commit();
        
        // Send webhook notification to CRM (async simulation)
        notifyCRM([
            'studentName' => $studentName,
            'studentEmail' => $studentEmail,
            'studentPhone' => $studentPhone,
            'scorePercentage' => $scorePercentage,
            'leadId' => $leadId
        ]);
        
        sendResponse([
            'message' => 'Exam submitted successfully',
            'submissionId' => $pdo->lastInsertId()
        ]);
        
    } catch (Exception $e) {
        $pdo->rollback();
        error_log('Error saving exam submission: ' . $e->getMessage());
        sendError('Failed to save exam submission', 500);
    }
    
} catch (Exception $e) {
    error_log('Database error: ' . $e->getMessage());
    sendError('Database error', 500);
}
?>