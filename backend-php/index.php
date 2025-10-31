<?php
require_once 'config.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Method not allowed', 405);
}

// Simple API root endpoint
sendResponse([
    'message' => 'NSB Exam Portal PHP Backend API',
    'version' => '1.0.0',
    'endpoints' => [
        'POST /generate-link.php' => 'Generate exam access link',
        'GET /validate-token.php?token=' => 'Validate exam token',
        'POST /submit-exam.php' => 'Submit exam answers'
    ],
    'status' => 'active'
]);
?>