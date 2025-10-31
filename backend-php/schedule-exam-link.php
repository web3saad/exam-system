<?php
require_once 'config.php';
setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_SLASHES);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON input'], JSON_UNESCAPED_SLASHES);
    exit();
}

// Extract student details
$studentName = trim($input['studentName'] ?? '');
$studentEmail = trim($input['studentEmail'] ?? '');
$studentPhone = trim($input['studentPhone'] ?? '');

// Try multiple possible field names for leadId
$leadId = '';
if (isset($input['leadId']) && !empty(trim($input['leadId']))) {
    $leadId = trim($input['leadId'], JSON_UNESCAPED_SLASHES);
} elseif (isset($input['lead_id']) && !empty(trim($input['lead_id']))) {
    $leadId = trim($input['lead_id'], JSON_UNESCAPED_SLASHES);
} elseif (isset($input['LeadId']) && !empty(trim($input['LeadId']))) {
    $leadId = trim($input['LeadId'], JSON_UNESCAPED_SLASHES);
}

// Extract scheduling details
$scheduledDate = trim($input['scheduledDate'] ?? ''); // Format: YYYY-MM-DD
$scheduledTime = trim($input['scheduledTime'] ?? ''); // Format: HH:MM or HH:MM:SS

// Validate required fields
$missingFields = [];
if (empty($studentName)) $missingFields[] = 'studentName';
if (empty($studentEmail)) $missingFields[] = 'studentEmail';
if (empty($studentPhone)) $missingFields[] = 'studentPhone';
if (empty($leadId)) $missingFields[] = 'leadId';
if (empty($scheduledDate)) $missingFields[] = 'scheduledDate';
if (empty($scheduledTime)) $missingFields[] = 'scheduledTime';

if (!empty($missingFields)) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Missing or empty fields: ' . implode(', ', $missingFields),
        'receivedFields' => array_keys($input)
    ], JSON_UNESCAPED_SLASHES);
    exit();
}

// Validate email
if (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email'], JSON_UNESCAPED_SLASHES);
    exit();
}

// Validate and parse date/time
try {
    // Combine date and time
    $scheduledDateTime = $scheduledDate . ' ' . $scheduledTime;
    
    // Try to create DateTime object
    $dateTimeObj = new DateTime($scheduledDateTime, new DateTimeZone('Asia/Kolkata')); // Adjust timezone as needed
    
    // Check if scheduled time is in the future
    $now = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
    if ($dateTimeObj <= $now) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Scheduled date/time must be in the future',
            'currentTime' => $now->format('Y-m-d H:i:s'),
            'scheduledTime' => $dateTimeObj->format('Y-m-d H:i:s')
        ], JSON_UNESCAPED_SLASHES);
        exit();
    }
    
    // Format for database storage (MySQL DATETIME format)
    $scheduledDateTimeForDB = $dateTimeObj->format('Y-m-d H:i:s');
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Invalid date/time format',
        'message' => $e->getMessage(),
        'expectedDateFormat' => 'YYYY-MM-DD',
        'expectedTimeFormat' => 'HH:MM or HH:MM:SS'
    ], JSON_UNESCAPED_SLASHES);
    exit();
}

try {
    $pdo = getDBConnection();
    
    // Check if there's already a pending/processed request for this lead
    $checkStmt = $pdo->prepare("
        SELECT id, status, scheduled_datetime, generated_link 
        FROM scheduled_exam_links 
        WHERE lead_id = ? 
        AND (status = 'pending' OR (status = 'generated' AND scheduled_datetime > DATE_SUB(NOW(), INTERVAL 48 HOUR)))
        ORDER BY scheduled_datetime DESC 
        LIMIT 1
    ");
    $checkStmt->execute([$leadId]);
    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        if ($existing['status'] === 'pending') {
            // Update existing pending request
            $updateStmt = $pdo->prepare("
                UPDATE scheduled_exam_links 
                SET student_name = ?, 
                    student_email = ?, 
                    student_phone = ?, 
                    scheduled_datetime = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $updateStmt->execute([
                $studentName,
                $studentEmail,
                $studentPhone,
                $scheduledDateTimeForDB,
                $existing['id']
            ]);
            
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Scheduled exam link request updated successfully',
                'scheduleId' => $existing['id'],
                'studentDetails' => [
                    'name' => $studentName,
                    'email' => $studentEmail,
                    'phone' => $studentPhone,
                    'leadId' => $leadId
                ],
                'scheduledFor' => $dateTimeObj->format('Y-m-d H:i:s'),
                'status' => 'pending'
            ], JSON_UNESCAPED_SLASHES);
            exit();
            
        } elseif ($existing['status'] === 'generated' && !empty($existing['generated_link'])) {
            // Already has a recent generated link
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => 'Exam link already generated for this lead',
                'examLink' => $existing['generated_link'],
                'studentDetails' => [
                    'name' => $studentName,
                    'email' => $studentEmail,
                    'phone' => $studentPhone,
                    'leadId' => $leadId
                ],
                'generatedAt' => $existing['scheduled_datetime'],
                'status' => 'already_generated'
            ], JSON_UNESCAPED_SLASHES);
            exit();
        }
    }
    
    // Insert new scheduled request
    $insertStmt = $pdo->prepare("
        INSERT INTO scheduled_exam_links 
        (student_name, student_email, student_phone, lead_id, scheduled_datetime, status) 
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    
    $insertStmt->execute([
        $studentName,
        $studentEmail,
        $studentPhone,
        $leadId,
        $scheduledDateTimeForDB
    ]);
    
    $scheduleId = $pdo->lastInsertId();
    
    // Return success response
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Exam link scheduled successfully',
        'scheduleId' => $scheduleId,
        'studentDetails' => [
            'name' => $studentName,
            'email' => $studentEmail,
            'phone' => $studentPhone,
            'leadId' => $leadId
        ],
        'scheduledFor' => $dateTimeObj->format('Y-m-d H:i:s'),
        'status' => 'pending',
        'note' => 'The exam link will be generated automatically at the scheduled time'
    ], JSON_UNESCAPED_SLASHES);
    
} catch (PDOException $e) {
    error_log('Database error in schedule-exam-link.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error occurred',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_SLASHES);
}
?>
