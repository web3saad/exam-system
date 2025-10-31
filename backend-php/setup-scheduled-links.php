<?php
/**
 * Database Setup for Scheduled Exam Links
 * Run this script to add the scheduled_exam_links table to your database
 */

require_once 'config.php';

echo "Setting up scheduled exam links table...\n\n";

try {
    $pdo = getDBConnection();
    
    // Create scheduled_exam_links table
    $sql = "
    CREATE TABLE IF NOT EXISTS scheduled_exam_links (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_name VARCHAR(255) NOT NULL,
        student_email VARCHAR(255) NOT NULL,
        student_phone VARCHAR(20) NOT NULL,
        lead_id VARCHAR(255) NOT NULL,
        scheduled_datetime DATETIME NOT NULL,
        status ENUM('pending', 'processing', 'generated', 'failed') DEFAULT 'pending',
        generated_link TEXT NULL,
        generated_at DATETIME NULL,
        error_message TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_lead_id (lead_id),
        INDEX idx_status (status),
        INDEX idx_scheduled_datetime (scheduled_datetime),
        INDEX idx_status_scheduled (status, scheduled_datetime)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    $pdo->exec($sql);
    echo "✅ Created scheduled_exam_links table\n\n";
    
    // Show table structure
    echo "Table structure:\n";
    echo "----------------\n";
    $stmt = $pdo->query("DESCRIBE scheduled_exam_links");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo sprintf("%-20s %-30s %s\n", 
            $column['Field'], 
            $column['Type'], 
            $column['Null'] === 'NO' ? 'NOT NULL' : 'NULL'
        );
    }
    
    echo "\n✅ Scheduled exam links database setup completed successfully!\n\n";
    
    echo "Next steps:\n";
    echo "1. Set up a cron job to run process-scheduled-links.php periodically\n";
    echo "2. Example cron (every 5 minutes):\n";
    echo "   */5 * * * * /usr/bin/php " . __DIR__ . "/process-scheduled-links.php >> /var/log/exam-cron.log 2>&1\n\n";
    echo "3. Use the schedule-exam-link.php API endpoint to schedule exam links\n";
    echo "4. API Endpoint: POST /backend-php/schedule-exam-link.php\n";
    echo "   Required fields:\n";
    echo "   - studentName\n";
    echo "   - studentEmail\n";
    echo "   - studentPhone\n";
    echo "   - leadId\n";
    echo "   - scheduledDate (YYYY-MM-DD)\n";
    echo "   - scheduledTime (HH:MM or HH:MM:SS)\n\n";
    
} catch (PDOException $e) {
    echo "❌ Error setting up database: " . $e->getMessage() . "\n";
    exit(1);
}
?>
