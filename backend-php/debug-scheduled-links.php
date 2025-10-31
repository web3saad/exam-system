<?php
/**
 * Debug Script - Check Scheduled Links in Database
 */

require_once __DIR__ . '/config.php';

header('Content-Type: application/json');
setCorsHeaders();

date_default_timezone_set('Asia/Kolkata');

try {
    $pdo = getDBConnection();
    
    // Check all records
    $stmt = $pdo->prepare("SELECT * FROM scheduled_exam_links ORDER BY created_at DESC LIMIT 10");
    $stmt->execute();
    $allRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check pending records
    $stmt2 = $pdo->prepare("SELECT * FROM scheduled_exam_links WHERE status = 'pending'");
    $stmt2->execute();
    $pendingRecords = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    // Check current time
    $stmt3 = $pdo->prepare("SELECT NOW() as server_time");
    $stmt3->execute();
    $timeInfo = $stmt3->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'currentServerTime' => $timeInfo['server_time'],
        'currentPHPTime' => date('Y-m-d H:i:s'),
        'totalRecords' => count($allRecords),
        'pendingRecords' => count($pendingRecords),
        'allRecords' => $allRecords,
        'pendingOnly' => $pendingRecords
    ], JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
?>
