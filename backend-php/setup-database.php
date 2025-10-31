<?php
// Database setup script for PHP backend
require_once 'config.php';

echo "Setting up database tables for NSB Exam Portal...\n";

try {
    $pdo = getDBConnection();
    
    // Create exam_submissions table
    $sql1 = "
    CREATE TABLE IF NOT EXISTS exam_submissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        submitted_at DATETIME NOT NULL,
        time_spent INT NOT NULL,
        completion_percentage INT NOT NULL,
        answers JSON NOT NULL,
        student_name VARCHAR(255) NOT NULL,
        student_email VARCHAR(255) NOT NULL,
        student_phone VARCHAR(20) NOT NULL,
        lead_id VARCHAR(255),
        questions_attempted INT DEFAULT 0,
        correct_answers INT DEFAULT 0,
        score_percentage INT DEFAULT 0,
        exam_access_link TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql1);
    echo "✅ Created exam_submissions table\n";
    
    // Create used_tokens table
    $sql2 = "
    CREATE TABLE IF NOT EXISTS used_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token_hash VARCHAR(64) UNIQUE NOT NULL,
        student_email VARCHAR(255) NOT NULL,
        used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql2);
    echo "✅ Created used_tokens table\n";
    
    echo "🎉 Database setup completed successfully!\n";
    
} catch (PDOException $e) {
    echo "❌ Error setting up database: " . $e->getMessage() . "\n";
    exit(1);
}
?>