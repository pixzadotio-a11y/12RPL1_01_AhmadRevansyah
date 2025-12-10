<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$projectId = isset($_POST['project_id']) ? intval($_POST['project_id']) : 0;
$members = isset($_POST['members']) ? (array)$_POST['members'] : [];
$roles = isset($_POST['roles']) ? (array)$_POST['roles'] : [];

if ($projectId <= 0 || empty($members)) {
    echo json_encode(['success' => false, 'message' => 'Missing project id or members']);
    exit;
}



$creatorStmt = $pdo->prepare('SELECT created_by FROM projects WHERE id = ?');
$creatorStmt->execute([$projectId]);
$createdBy = (int)$creatorStmt->fetchColumn();

$currentUserId = (int)$_SESSION['user_id'];
$isCreator = ($createdBy === $currentUserId);


$role = null;
if (!$isCreator) {
    $stmt = $pdo->prepare('SELECT role FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $currentUserId]);
    $role = $stmt->fetchColumn();
}

if (!$isCreator && $role !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$insert = $pdo->prepare('INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, ?)');
$added = 0;
for ($i = 0; $i < count($members); $i++) {
    $userId = intval($members[$i]);
    if ($userId <= 0) continue;
    $r = isset($roles[$i]) ? strtolower(trim($roles[$i])) : 'member';
    if ($r !== 'admin' && $r !== 'member') $r = 'member';
    try {
        $insert->execute([$projectId, $userId, $r]);
        $added++;
    } catch (PDOException $e) {

    }
}

echo json_encode(['success' => true, 'added' => $added]);
?>

