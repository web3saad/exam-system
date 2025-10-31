<?php
/**
 * Cron Job Script - Process Scheduled Exam Links
 * 
 * This script should be run periodically (e.g., every 5-15 minutes) via cron
 * 
 * Cron example (runs every 5 minutes):
 * */5 * * * * /usr/bin/php /path/to/backend-php/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1
 * 
 * Or for every minute:
 * * * * * /usr/bin/php /path/to/backend-php/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1
 */

require_once __DIR__ . '/config.php';

// Set timezone
date_default_timezone_set('Asia/Kolkata'); // Adjust as needed

echo "[" . date('Y-m-d H:i:s') . "] Starting scheduled exam link processing...\n";

try {
    $pdo = getDBConnection();
    
    // Get current time in PHP (handles timezone correctly)
    // Add 1 minute buffer for processing
    $currentTime = date('Y-m-d H:i:s', strtotime('+1 minute'));
    echo "[" . date('Y-m-d H:i:s') . "] Checking for links scheduled before: {$currentTime}\n";
    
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
        echo "[" . date('Y-m-d H:i:s') . "] No scheduled links to process.\n";
        exit(0);
    }
    
    echo "[" . date('Y-m-d H:i:s') . "] Found " . count($scheduledLinks) . " scheduled link(s) to process.\n";
    
    // Process each scheduled link
    foreach ($scheduledLinks as $schedule) {
        echo "\n[" . date('Y-m-d H:i:s') . "] Processing schedule ID: {$schedule['id']} for Lead: {$schedule['lead_id']}\n";
        
        try {
            // Mark as processing to prevent duplicate processing
            $updateStmt = $pdo->prepare("
                UPDATE scheduled_exam_links 
                SET status = 'processing', updated_at = CURRENT_TIMESTAMP 
                WHERE id = ? AND status = 'pending'
            ");
            $updated = $updateStmt->execute([$schedule['id']]);
            
            if (!$updated || $updateStmt->rowCount() === 0) {
                echo "[" . date('Y-m-d H:i:s') . "] Schedule ID {$schedule['id']} already being processed by another instance. Skipping.\n";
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
                // Update the record with generated link
                $finalizeStmt = $pdo->prepare("
                    UPDATE scheduled_exam_links 
                    SET status = 'generated', 
                        generated_link = ?, 
                        generated_at = CURRENT_TIMESTAMP,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ");
                $finalizeStmt->execute([$examLink, $schedule['id']]);
                
                echo "[" . date('Y-m-d H:i:s') . "] ✅ Successfully generated exam link for schedule ID: {$schedule['id']}\n";
                echo "[" . date('Y-m-d H:i:s') . "]    Student: {$schedule['student_name']} ({$schedule['student_email']})\n";
                echo "[" . date('Y-m-d H:i:s') . "]    Lead ID: {$schedule['lead_id']}\n";
                
                // Optional: Send email notification here
                // sendExamLinkEmail($schedule['student_email'], $schedule['student_name'], $examLink);
                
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
            
            echo "[" . date('Y-m-d H:i:s') . "] ❌ Failed to process schedule ID: {$schedule['id']}\n";
            echo "[" . date('Y-m-d H:i:s') . "]    Error: {$e->getMessage()}\n";
            
            error_log("Scheduled link processing error - Schedule ID {$schedule['id']}: " . $e->getMessage());
        }
    }
    
    echo "\n[" . date('Y-m-d H:i:s') . "] Scheduled exam link processing completed.\n";
    
} catch (PDOException $e) {
    echo "[" . date('Y-m-d H:i:s') . "] ❌ Database error: {$e->getMessage()}\n";
    error_log("Scheduled link processing database error: " . $e->getMessage());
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

/**
 * Optional: Send email notification with exam link
 * Uncomment and configure if you want to send emails automatically
 */
/*
function sendExamLinkEmail($email, $name, $examLink) {
    $to = $email;
    $subject = "Your Exam Link - NSB Exam Portal";
    $message = "
        <html>
        <head>
            <title>Your Exam Link</title>
        </head>
        <body>
            <h2>Hello {$name},</h2>
            <p>Your exam link has been generated. Please use the link below to access your exam:</p>
            <p><a href='{$examLink}' style='background-color: #4CAF50; color: white; padding: 14px 20px; text-decoration: none; display: inline-block;'>Access Exam</a></p>
            <p>Or copy this link: {$examLink}</p>
            <p>This link is valid for 48 hours.</p>
            <br>
            <p>Best regards,<br>NSB Exam Portal Team</p>
        </body>
        </html>
    ";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@nsb.edu.in" . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}
*/
?>
