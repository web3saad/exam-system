<?php
require_once 'config.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Method not allowed', 405);
}

// Get token from query parameter
$token = $_GET['token'] ?? '';

if (empty($token)) {
    sendError('Token is required');
}

try {
    $pdo = getDBConnection();
    
    // Verify token
    $tokenPayload = verifyToken($token);
    if (!$tokenPayload) {
        sendError('Invalid or expired token', 401);
    }
    
    // Check if token has already been used
    $tokenHash = hashToken($token);
    $stmt = $pdo->prepare('SELECT id FROM used_tokens WHERE token_hash = ?');
    $stmt->execute([$tokenHash]);
    
    if ($stmt->fetch()) {
        sendError('This exam link has already been used', 403);
    }
    
    // Return student information
    sendResponse([
        'valid' => true,
        'studentName' => $tokenPayload['studentName'] ?? '',
        'studentEmail' => $tokenPayload['studentEmail'] ?? '',
        'studentPhone' => $tokenPayload['studentPhone'] ?? '',
        'leadId' => $tokenPayload['lead_id'] ?? '',
        'issuedAt' => $tokenPayload['issuedAt'] ?? 0
    ]);
    
} catch (Exception $e) {
    error_log('Error validating token: ' . $e->getMessage());
    sendError('Failed to validate token', 500);
}
?>