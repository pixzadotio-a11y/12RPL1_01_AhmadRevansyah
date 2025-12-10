<?php


require_once 'includes/config.php';
require_once 'includes/auth.php';


if (!isset($_SESSION['user_id'])) {
    die('Please login first: <a href="login.php">Login</a>');
}

$message = '';
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_migration'])) {
    try {

        $checkStmt = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
        $tableExists = $checkStmt->rowCount() > 0;
        
        if ($tableExists && !isset($_POST['force_recreate'])) {
            $message = '⚠️ Table "activity_logs" already exists. Check "Force Recreate" to drop and recreate it.';
        } else {
            if ($tableExists) {
                $pdo->exec("DROP TABLE IF EXISTS activity_logs");
                $message .= "✓ Dropped existing table.<br>";
            }
            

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
            $success = true;
            $message = '✅ Table "activity_logs" created successfully!<br><br>You can now use the activity dashboard at: <a href="dashboard.php?view=dashboard">Dashboard</a>';
        }
    } catch (PDOException $e) {
        $error = '❌ Error: ' . htmlspecialchars($e->getMessage());
    }
}


$tableExists = false;
try {
    $checkStmt = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
    $tableExists = $checkStmt->rowCount() > 0;
} catch (PDOException $e) {

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs Migration</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .migration-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background:
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }
        .status-box {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        .status-box.success {
            background:
            color:
        }
        .status-box.warning {
            background:
            color:
        }
        .status-box.error {
            background:
            color:
        }
        .status-box.info {
            background:
            color:
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-primary {
            background:
            color:
        }
        .btn-primary:hover {
            background:
        }
        .checkbox-group {
            margin: 15px 0;
        }
        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            color:
            cursor: pointer;
        }
    </style>
</head>
<body class="dashboard-body">
    <div class="migration-container">
        <h2 style="color:
        
        <?php if ($tableExists && !$success): ?>
        <div class="status-box info">
            <strong>ℹ️ Status:</strong> Table "activity_logs" already exists.
        </div>
        <?php endif; ?>
        
        <?php if ($message): ?>
        <div class="status-box <?php echo $success ? 'success' : 'warning'; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="status-box error">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <?php if ($tableExists): ?>
            <div class="checkbox-group">
                <label>
                    <input type="checkbox" name="force_recreate" value="1">
                    <span>Force recreate (will drop existing table)</span>
                </label>
            </div>
            <?php endif; ?>
            
            <button type="submit" name="run_migration" class="btn btn-primary">
                <?php echo $tableExists ? 'Recreate Table' : 'Create Table'; ?>
            </button>
        </form>
        
        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid
            <p style="color:
                <strong>Note:</strong> This will create the <code>activity_logs</code> table required for the activity dashboard.
            </p>
            <p style="color:
                <a href="dashboard.php" style="color:
            </p>
        </div>
    </div>
</body>
</html>



