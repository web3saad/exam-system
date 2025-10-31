<?php
/**
 * Web-Accessible Version - Process Scheduled Exam Links
 * Visit this page in browser to manually trigger processing
 */

require_once __DIR__ . '/config.php';

// Set headers for JSON response
header('Content-Type: application/json');
setCorsHeaders();

// Set timezone
date_default_timezone_set('Asia/Kolkata');

$logs = [];
$logs[] = "[" . date('Y-m-d H:i:s') . "] Starting scheduled exam link processing...";

try {
    $pdo = getDBConnection();
    
    // Get current time in PHP (handles timezone correctly)
    $currentTime = date('Y-m-d H:i:s');
    $logs[] = "[" . date('Y-m-d H:i:s') . "] Current time: {$currentTime}";
    
    // Find all pending scheduled links that are due to be generated
    $stmt = $pdo->prepare("
        SELECT id, student_name, student_email, student_phone, lead_id, scheduled_datetime
        FROM scheduled_exam_links
        WHERE status = 'pending'
        AND scheduled_datetime <= :current_time
        ORDER BY scheduled_datetime ASC
        LIMIT 50
    ");
    
    $stmt->bindParam(':current_time', $currentTime);
    
    $stmt->execute();
    $scheduledLinks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($scheduledLinks)) {
        $logs[] = "[" . date('Y-m-d H:i:s') . "] No scheduled links to process.";
        echo json_encode([
            'success' => true,
            'message' => 'No scheduled links to process',
            'processed' => 0,
            'logs' => $logs
        ]);
        exit(0);
    }
    
    $logs[] = "[" . date('Y-m-d H:i:s') . "] Found " . count($scheduledLinks) . " scheduled link(s) to process.";
    
    $processedCount = 0;
    $failedCount = 0;
    $results = [];
    
    // Process each scheduled link
    foreach ($scheduledLinks as $schedule) {
        $logs[] = "[" . date('Y-m-d H:i:s') . "] Processing schedule ID: {$schedule['id']} for Lead: {$schedule['lead_id']}";
        
        try {
            // Mark as processing
            $updateStmt = $pdo->prepare("
                UPDATE scheduled_exam_links 
                SET status = 'processing', updated_at = CURRENT_TIMESTAMP 
                WHERE id = ? AND status = 'pending'
            ");
            $updated = $updateStmt->execute([$schedule['id']]);
            
            if (!$updated || $updateStmt->rowCount() === 0) {
                $logs[] = "[" . date('Y-m-d H:i:s') . "] Schedule ID {$schedule['id']} already processed. Skipping.";
                continue;
            }
            
            // Generate the exam link
            $examLink = generateExamLink(
                $schedule['student_name'],
                $schedule['student_email'],
                $schedule['student_phone'],
                $schedule['lead_id']
            );
            
            if ($examLink) {
                // Update with generated link
                $finalizeStmt = $pdo->prepare("
                    UPDATE scheduled_exam_links 
                    SET status = 'generated', 
                        generated_link = ?, 
                        generated_at = CURRENT_TIMESTAMP,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $finalizeStmt->execute([$examLink, $schedule['id']]);
                
                $logs[] = "[" . date('Y-m-d H:i:s') . "] ✅ Successfully generated exam link for schedule ID: {$schedule['id']}";
                $logs[] = "[" . date('Y-m-d H:i:s') . "]    Student: {$schedule['student_name']} ({$schedule['student_email']})";
                
                $processedCount++;
                $results[] = [
                    'scheduleId' => $schedule['id'],
                    'leadId' => $schedule['lead_id'],
                    'studentName' => $schedule['student_name'],
                    'status' => 'success',
                    'examLink' => $examLink
                ];
            } else {
                throw new Exception("Failed to generate exam link");
            }
            
        } catch (Exception $e) {
            // Mark as failed
            $errorStmt = $pdo->prepare("
                UPDATE scheduled_exam_links 
                SET status = 'failed', 
                    error_message = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $errorStmt->execute([$e->getMessage(), $schedule['id']]);
            
            $logs[] = "[" . date('Y-m-d H:i:s') . "] ❌ Failed to process schedule ID: {$schedule['id']}";
            $logs[] = "[" . date('Y-m-d H:i:s') . "]    Error: {$e->getMessage()}";
            
            $failedCount++;
            $results[] = [
                'scheduleId' => $schedule['id'],
                'leadId' => $schedule['lead_id'],
                'status' => 'failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    $logs[] = "[" . date('Y-m-d H:i:s') . "] Processing completed. Success: {$processedCount}, Failed: {$failedCount}";
    
    echo json_encode([
        'success' => true,
        'message' => "Processed {$processedCount} link(s) successfully, {$failedCount} failed",
        'processed' => $processedCount,
        'failed' => $failedCount,
        'results' => $results,
        'logs' => $logs
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    $logs[] = "[" . date('Y-m-d H:i:s') . "] ❌ Database error: {$e->getMessage()}";
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred',
        'message' => $e->getMessage(),
        'logs' => $logs
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit(1);
}

/**
 * Generate exam link using JWT
 */
function generateExamLink($studentName, $studentEmail, $studentPhone, $leadId) {
    global $JWT_SECRET, $FRONTEND_URL;
    
    // Create payload
    $payload = [
        'access' => 'exam-portal',
        'studentName' => $studentName,
        'studentEmail' => $studentEmail,
        'studentPhone' => $studentPhone,
        'lead_id' => $leadId,
        'issuedAt' => time() * 1000,
        'iat' => time(),
        'exp' => time() + (48 * 60 * 60) // 48 hours validity
    ];
    
    // Create JWT
    $header = '{"alg":"HS256","typ":"JWT"}';
    $encodedHeader = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
    $encodedPayload = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
    
    $signature = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, $JWT_SECRET, true);
    $encodedSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    
    $authKey = $encodedHeader . '.' . $encodedPayload . '.' . $encodedSignature;
    $examUrl = $FRONTEND_URL . '/exam-access?token=' . urlencode($authKey);
    
    return $examUrl;
}
?>
