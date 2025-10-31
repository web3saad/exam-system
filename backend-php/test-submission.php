<?php
require_once 'config.php';

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Test submission data
$testData = [
    'submittedAt' => date('Y-m-d H:i:s'),
    'timeSpent' => 300,
    'completionPercentage' => 70,
    'answers' => ['0' => ['B'], '1' => ['A', 'C']],
    'studentName' => 'Test Student',
    'studentEmail' => 'test@example.com',
    'studentPhone' => '1234567890',
    'questionsAttempted' => 2,
    'correctAnswers' => 1,
    'scorePercentage' => 50,
    'token' => 'test-token-for-debugging'
];

echo "Testing submission endpoint...\n\n";

// Test database connection
try {
    echo "Testing database connection...\n";
    $pdo = getDBConnection();
    echo "✅ Database connection successful\n\n";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test token verification (this will likely fail with test token)
echo "Testing token verification...\n";
try {
    $tokenPayload = verifyToken($testData['token']);
    if ($tokenPayload) {
        echo "✅ Token verified successfully\n";
        echo "Token payload: " . json_encode($tokenPayload) . "\n\n";
    } else {
        echo "❌ Token verification failed (expected for test token)\n\n";
    }
} catch (Exception $e) {
    echo "❌ Token verification error: " . $e->getMessage() . "\n\n";
}

// Test database table exists
try {
    echo "Testing exam_submissions table...\n";
    $stmt = $pdo->query("DESCRIBE exam_submissions");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ exam_submissions table exists with columns: " . implode(', ', $columns) . "\n\n";
} catch (Exception $e) {
    echo "❌ exam_submissions table error: " . $e->getMessage() . "\n\n";
}

// Test used_tokens table
try {
    echo "Testing used_tokens table...\n";
    $stmt = $pdo->query("DESCRIBE used_tokens");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "✅ used_tokens table exists with columns: " . implode(', ', $columns) . "\n\n";
} catch (Exception $e) {
    echo "❌ used_tokens table error: " . $e->getMessage() . "\n\n";
}

echo "Test completed.\n";
?>