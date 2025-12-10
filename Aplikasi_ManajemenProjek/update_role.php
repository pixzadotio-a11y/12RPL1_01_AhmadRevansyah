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

try {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        echo json_encode(['success' => false, 'message' => 'Invalid payload']);
        exit;
    }

    $userId    = isset($data['user_id']) ? (int)$data['user_id'] : 0;
    $projectId = isset($data['project_id']) ? (int)$data['project_id'] : 0;
    $newRole   = isset($data['new_role']) ? strtolower(trim($data['new_role'])) : '';

    if ($userId <= 0 || $projectId <= 0 || $newRole === '') {
        echo json_encode(['success' => false, 'message' => 'Missing parameters']);
        exit;
    }

    $allowedRoles = ['admin', 'member'];
    if (!in_array($newRole, $allowedRoles, true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid role']);
        exit;
    }


    $stmt = $pdo->prepare('SELECT created_by FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $createdBy = $stmt->fetchColumn();
    if ($createdBy === false) {
        echo json_encode(['success' => false, 'message' => 'Project not found']);
        exit;
    }

    $currentUserId = (int)$_SESSION['user_id'];
    $isCreator = ((int)$createdBy === $currentUserId);


    $currentRole = null;
    if (!$isCreator) {
        $stmt = $pdo->prepare('SELECT role FROM project_members WHERE project_id = ? AND user_id = ?');
        $stmt->execute([$projectId, $currentUserId]);
        $currentRole = $stmt->fetchColumn();
    }

    if (!$isCreator && $currentRole !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Permission denied']);
        exit;
    }


    $stmt = $pdo->prepare('SELECT role FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $userId]);
    $existing = $stmt->fetchColumn();
    if ($existing === false) {
        echo json_encode(['success' => false, 'message' => 'User is not a member of this project']);
        exit;
    }


    $stmt = $pdo->prepare('UPDATE project_members SET role = ? WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$newRole, $projectId, $userId]);

    echo json_encode(['success' => true]);
    exit;
} catch (PDOException $e) {
    error_log('Update role error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
} catch (Exception $e) {
    error_log('Update role general error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
    exit;
}
?>

