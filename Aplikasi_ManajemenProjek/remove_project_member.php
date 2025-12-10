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
$userId = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

if ($projectId <= 0 || $userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}


$stmt = $pdo->prepare('SELECT role FROM project_members WHERE project_id = ? AND user_id = ?');
$stmt->execute([$projectId, $_SESSION['user_id']]);
$role = $stmt->fetchColumn();
if ($role !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}


if ($userId === $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Cannot remove yourself']);
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $userId]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>

