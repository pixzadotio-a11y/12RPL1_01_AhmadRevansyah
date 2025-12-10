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

$projectId = isset($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
$members   = isset($_POST['members']) ? (array)$_POST['members'] : [];

if ($projectId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing project id']);
    exit;
}


$desiredIds = [];
foreach ($members as $m) {
    $id = (int)$m;
    if ($id > 0) { $desiredIds[] = $id; }
}
$desiredIds = array_values(array_unique($desiredIds));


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


$existingIds = [];
$stmt = $pdo->prepare('SELECT user_id FROM project_members WHERE project_id = ?');
$stmt->execute([$projectId]);
foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) {
    $existingIds[] = (int)$uid;
}

$toAdd = array_diff($desiredIds, $existingIds);
$toRemove = array_diff($existingIds, $desiredIds);


if ($createdBy > 0) {
    $toRemove = array_diff($toRemove, [$createdBy]);
}

$added = 0;
$removed = 0;


if (!empty($toAdd)) {
    $insert = $pdo->prepare('INSERT INTO project_members (project_id, user_id, role) VALUES (?, ?, ?)');
    foreach ($toAdd as $uid) {
        try {
            $insert->execute([$projectId, $uid, 'member']);
            $added++;
        } catch (PDOException $e) {

        }
    }
}


if (!empty($toRemove)) {
    $place = implode(',', array_fill(0, count($toRemove), '?'));
    $params = $toRemove;
    array_unshift($params, $projectId);
    $del = $pdo->prepare("DELETE FROM project_members WHERE project_id = ? AND user_id IN ($place)");
    try {
        $del->execute($params);
        $removed = $del->rowCount();
    } catch (PDOException $e) {

    }
}

echo json_encode([
    'success' => true,
    'added'   => $added,
    'removed' => $removed,
]);

