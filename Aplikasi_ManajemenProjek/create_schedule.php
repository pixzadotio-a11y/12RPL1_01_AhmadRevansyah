<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    $projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
    $title = trim($_POST['title'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $color = trim($_POST['color'] ?? '#7289da');
    $pinned = !empty($_POST['pinned']) ? 1 : 0;
    $desc = trim($_POST['description'] ?? '');

    if (!$projectId || !$title || !$date) {
        echo json_encode(['success' => false, 'message' => 'Missing fields']);
        exit;
    }




    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN u.is_admin = 1 THEN 'admin'
                ELSE pm.role 
            END as role
        FROM users u
        LEFT JOIN project_members pm ON pm.user_id = u.id AND pm.project_id = ?
        WHERE u.id = ?
        LIMIT 1
    ");
    $stmt->execute([$projectId, $userId]);
    $roleRow = $stmt->fetch(PDO::FETCH_ASSOC);
    $role = $roleRow ? $roleRow['role'] : null;
    if (!in_array($role, ['admin', 'owner', 'admin'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }


    $encodedDesc = "COLOR:::$color:::PIN:::$pinned:::".$desc;

    $stmt = $pdo->prepare("
        INSERT INTO schedules (project_id, title, description, start_date, created_by)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$projectId, $title, $encodedDesc, $date . " 00:00:00", $userId]);


    logActivity($pdo, $userId, 'create_schedule', "Created schedule: {$title}", $projectId, 'create_schedule.php');

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>


