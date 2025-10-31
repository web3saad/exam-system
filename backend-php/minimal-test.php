<?php
// Minimal test without including config.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$testResponse = [
    'message' => 'Test response',
    'examLink' => 'http://localhost:5173/exam-access?token=testtoken123'
];

echo json_encode($testResponse);
?>