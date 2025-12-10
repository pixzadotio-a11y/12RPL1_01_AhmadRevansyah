<?php


require_once 'includes/config.php';

echo "=== Activity Logs Migration ===\n\n";

try {

    $checkStmt = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
    if ($checkStmt->rowCount() > 0) {
        echo "⚠️  Table 'activity_logs' already exists!\n";
        echo "Do you want to drop and recreate it? (y/n): ";
        $handle = fopen("php://stdin", "r");
        $line = trim(fgets($handle));
        fclose($handle);
        
        if (strtolower($line) !== 'y') {
            echo "Migration cancelled.\n";
            exit(0);
        }
        
        echo "Dropping existing table...\n";
        $pdo->exec("DROP TABLE IF EXISTS activity_logs");
        echo "✓ Table dropped.\n\n";
    }
    
    echo "Creating table 'activity_logs'...\n";
    

    $sql = "
    CREATE TABLE `activity_logs` (
      `id` int NOT NULL AUTO_INCREMENT,
      `user_id` int NOT NULL,
      `project_id` int DEFAULT NULL,
      `action_type` varchar(50) NOT NULL,
      `action_description` text NOT NULL,
      `page_url` varchar(255) DEFAULT NULL,
      `ip_address` varchar(45) DEFAULT NULL,
      `user_agent` text,
      `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_user_id` (`user_id`),
      KEY `idx_project_id` (`project_id`),
      KEY `idx_created_at` (`created_at`),
      KEY `idx_action_type` (`action_type`),
      CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
      CONSTRAINT `activity_logs_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
    ";
    
    $pdo->exec($sql);
    
    echo "✓ Table 'activity_logs' created successfully!\n\n";
    echo "=== Migration Complete ===\n";
    echo "You can now use the activity dashboard.\n";
    echo "Access it at: dashboard.php?view=dashboard\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "\nIf you prefer to run SQL manually, use the file:\n";
    echo "databse/activity_logs_migration.sql\n";
    exit(1);
}
?>



