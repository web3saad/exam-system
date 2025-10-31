<?php
require_once 'config.php';

setCorsHeaders();

$testData = [
    'message' => 'Test message',
    'examLink' => 'http://localhost:5173/exam-access?token=abc123'
];

sendResponse($testData);
?>