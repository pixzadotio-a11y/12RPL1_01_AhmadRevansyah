<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once __DIR__ . '/includes/config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$projectId = isset($_POST['project_id']) ? intval($_POST['project_id']) : 0;
if ($projectId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing project id']);
    exit;
}


$currentUserId = (int)$_SESSION['user_id'];


try {
    $stmt = $pdo->prepare('SELECT LOWER(r.role_name) FROM users u LEFT JOIN roles r ON u.role_id = r.id WHERE u.id = ?');
    $stmt->execute([$currentUserId]);
    $roleName = $stmt->fetchColumn();
} catch (PDOException $e) { $roleName = null; }


try {
    $stmt = $pdo->prepare('SELECT created_by FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $createdBy = (int)$stmt->fetchColumn();
} catch (PDOException $e) { $createdBy = 0; }

$isGlobalAdmin = ($roleName === 'admin');
$isCreator     = ($createdBy === $currentUserId);

if (!$isGlobalAdmin && !$isCreator) {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

try {
    if (!$pdo->inTransaction()) { $pdo->beginTransaction(); }


    $stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $proj = $stmt->fetch(PDO::FETCH_ASSOC);
    $avatarFile = ($proj && isset($proj['avatar']) && !empty($proj['avatar'])) ? $proj['avatar'] : null;
    $coverFile  = ($proj && isset($proj['cover'])  && !empty($proj['cover']))  ? $proj['cover']  : null;



    try { $pdo->prepare('DELETE FROM reports WHERE task_id IN (SELECT id FROM tasks WHERE project_id = ?)')->execute([$projectId]); } catch (PDOException $e) {}
    try { $pdo->prepare('DELETE FROM tasks WHERE project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}
    try { $pdo->prepare('DELETE FROM schedules WHERE project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}

    try { $pdo->prepare('DELETE tf FROM task_files tf JOIN kanban_tasks kt ON tf.task_id = kt.id WHERE kt.project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}
    try { $pdo->prepare('DELETE FROM kanban_tasks WHERE project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}
    try { $pdo->prepare('DELETE FROM kanban_lists WHERE project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}
    try { $pdo->prepare('DELETE m FROM messages m JOIN channels c ON m.channel_id = c.id WHERE c.project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}
    try { $pdo->prepare('DELETE FROM channels WHERE project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}
    try { $pdo->prepare('DELETE FROM project_members WHERE project_id = ?')->execute([$projectId]); } catch (PDOException $e) {}


    $stmt = $pdo->prepare('DELETE FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);

    if ($pdo->inTransaction()) { $pdo->commit(); }


    $baseDir = __DIR__ . '/assets/images/projects/';
    if ($avatarFile) {
        $path = $baseDir . $avatarFile;
        if (is_file($path)) { @unlink($path); }
    }
    if ($coverFile) {
        $path = $baseDir . $coverFile;
        if (is_file($path)) { @unlink($path); }
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>

