<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);


ob_start();

try {
    require_once 'includes/config.php';
    require_once 'includes/auth.php';
    require_once 'includes/functions.php';
} catch (Exception $e) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Initialization error: ' . $e->getMessage()]);
    exit;
}


ob_clean();


header('Content-Type: application/json');


if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    $projectName = isset($_POST['projectName']) ? sanitize($_POST['projectName']) : '';
    $projectDescription = isset($_POST['projectDescription']) ? sanitize($_POST['projectDescription']) : '';
    

    if (empty($projectName)) {
        $projectName = isset($_POST['teamName']) ? sanitize($_POST['teamName']) : '';
        $projectDescription = isset($_POST['teamDescription']) ? sanitize($_POST['teamDescription']) : '';
    }

    if (empty($projectName)) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Project name is required']);
        exit;
    }


    $stmt = $pdo->query("SHOW COLUMNS FROM projects LIKE 'avatar'");
    $avatarColumnExists = $stmt->rowCount() > 0;


    $avatarFilename = null;
    if ($avatarColumnExists && isset($_FILES['teamAvatar']) && $_FILES['teamAvatar']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['teamAvatar']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $upload_dir = 'assets/images/projects/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['teamAvatar']['name'], PATHINFO_EXTENSION);
            $filename = 'project_' . time() . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['teamAvatar']['tmp_name'], $file_path)) {
                $avatarFilename = $filename;
            }
        }
    }

    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }


    $stmt = $pdo->prepare("INSERT INTO projects (name, description, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$projectName, $projectDescription, $userId]);
    $projectId = $pdo->lastInsertId();


    logActivity($pdo, $userId, 'create_project', "Created project: {$projectName}", $projectId, 'create_team.php');


    $defaultLists = [
        ['name' => 'To Do', 'position' => 1],
        ['name' => 'Progress', 'position' => 2],
        ['name' => 'Done', 'position' => 3]
    ];
    


    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS kanban_lists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            position INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            INDEX idx_project_position (project_id, position)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS kanban_tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            list_id INT NOT NULL,
            project_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            due_date DATE,
            position INT NOT NULL DEFAULT 0,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (list_id) REFERENCES kanban_lists(id) ON DELETE CASCADE,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_list_position (list_id, position),
            INDEX idx_project (project_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS task_files (
            id INT AUTO_INCREMENT PRIMARY KEY,
            task_id INT NOT NULL,
            filename VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_size INT NOT NULL,
            uploaded_by INT NOT NULL,
            uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (task_id) REFERENCES kanban_tasks(id) ON DELETE CASCADE,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_task (task_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } catch (PDOException $e) {

        error_log("Table creation warning: " . $e->getMessage());
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("INSERT INTO kanban_lists (project_id, name, position) VALUES (?, ?, ?)");
    foreach ($defaultLists as $list) {
        $stmt->execute([$projectId, $list['name'], $list['position']]);
    }



    if (isset($_POST['teamMembers']) && is_array($_POST['teamMembers'])) {
        $members = $_POST['teamMembers'];
        $rolesMap = isset($_POST['memberRoles']) && is_array($_POST['memberRoles']) ? $_POST['memberRoles'] : [];
        $validRoles = ['admin', 'member'];

        $insertMemberStmt = $pdo->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, ?)");
        foreach ($members as $memberIdRaw) {
            $memberId = intval($memberIdRaw);
            if ($memberId <= 0) {
                continue;
            }

            if ($memberId === $userId) {
                continue;
            }


            $role = 'member';
            if (isset($rolesMap[$memberId])) {
                $candidateRole = strtolower(trim($rolesMap[$memberId]));
                if (in_array($candidateRole, $validRoles)) {
                    $role = $candidateRole;
                }
            }

            try {
                $insertMemberStmt->execute([$projectId, $memberId, $role]);
            } catch (PDOException $e) {

                try {
                    $insertMemberStmt->execute([$projectId, $memberId, 'member']);
                } catch (PDOException $e2) {

                    error_log("Failed adding member $memberId to project $projectId: " . $e2->getMessage());
                }
            }
        }
    }


    if ($pdo->inTransaction()) {
        $pdo->commit();
    }

    ob_end_clean();
    echo json_encode(['success' => true, 'message' => 'Project created successfully!', 'project_id' => $projectId]);
    exit;
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Create team error: " . $e->getMessage());
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Failed to create project: ' . $e->getMessage()]);
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Create team PDO error: " . $e->getMessage());
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}
?>

