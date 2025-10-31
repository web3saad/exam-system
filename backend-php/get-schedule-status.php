<?php
/**
 * Get Scheduled Exam Link Status
 * 
 * API endpoint to check the status of a scheduled exam link request
 * Can query by schedule ID or lead ID
 */

require_once 'config.php';
setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_SLASHES);
    exit();
}

// Get query parameters
$scheduleId = isset($_GET['scheduleId']) ? trim($_GET['scheduleId']) : '';
$leadId = isset($_GET['leadId']) ? trim($_GET['leadId']) : '';

if (empty($scheduleId) && empty($leadId)) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Missing parameter',
        'message' => 'Please provide either scheduleId or leadId'
    ], JSON_UNESCAPED_SLASHES);
    exit();
}

try {
    $pdo = getDBConnection();
    
    if (!empty($scheduleId)) {
        // Query by schedule ID
        $stmt = $pdo->prepare("
            SELECT id, student_name, student_email, student_phone, lead_id, 
                   scheduled_datetime, status, generated_link, generated_at, 
                   error_message, created_at, updated_at
            FROM scheduled_exam_links
            WHERE id = ?
        ");
        $stmt->execute([$scheduleId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            http_response_code(404);
            echo json_encode([
                'error' => 'Not found',
                'message' => 'No scheduled exam link found with this ID'
            ], JSON_UNESCAPED_SLASHES);
            exit();
        }
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'schedule' => formatScheduleResponse($result)
        ], JSON_UNESCAPED_SLASHES);
        
    } else {
        // Query by lead ID (get latest)
        $stmt = $pdo->prepare("
            SELECT id, student_name, student_email, student_phone, lead_id, 
                   scheduled_datetime, status, generated_link, generated_at, 
                   error_message, created_at, updated_at
            FROM scheduled_exam_links
            WHERE lead_id = ?
            ORDER BY scheduled_datetime DESC, created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$leadId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($results)) {
            http_response_code(404);
            echo json_encode([
                'error' => 'Not found',
                'message' => 'No scheduled exam links found for this lead ID'
            ], JSON_UNESCAPED_SLASHES);
            exit();
        }
        
        $formattedResults = array_map('formatScheduleResponse', $results);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'leadId' => $leadId,
            'count' => count($formattedResults),
            'schedules' => $formattedResults
        ], JSON_UNESCAPED_SLASHES);
    }
    
} catch (PDOException $e) {
    error_log('Database error in get-schedule-status.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error occurred',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_SLASHES);
}

function formatScheduleResponse($schedule) {
    $response = [
        'scheduleId' => (int)$schedule['id'],
        'studentDetails' => [
            'name' => $schedule['student_name'],
            'email' => $schedule['student_email'],
            'phone' => $schedule['student_phone'],
            'leadId' => $schedule['lead_id']
        ],
        'scheduledFor' => $schedule['scheduled_datetime'],
        'status' => $schedule['status'],
        'createdAt' => $schedule['created_at'],
        'updatedAt' => $schedule['updated_at']
    ];
    
    // Add status-specific information
    if ($schedule['status'] === 'generated' && !empty($schedule['generated_link'])) {
        $response['examLink'] = $schedule['generated_link'];
        $response['generatedAt'] = $schedule['generated_at'];
    }
    
    if ($schedule['status'] === 'failed' && !empty($schedule['error_message'])) {
        $response['errorMessage'] = $schedule['error_message'];
    }
    
    // Add human-readable status messages
    $statusMessages = [
        'pending' => 'Scheduled and waiting for the specified time',
        'processing' => 'Currently being processed',
        'generated' => 'Exam link has been generated successfully',
        'failed' => 'Failed to generate exam link'
    ];
    
    $response['statusMessage'] = $statusMessages[$schedule['status']] ?? 'Unknown status';
    
    return $response;
}
?>
