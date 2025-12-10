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
$name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
$description = isset($_POST['description']) ? sanitize($_POST['description']) : null;

if ($projectId <= 0 || empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Missing project id or name']);
    exit;
}


$stmt = $pdo->prepare('SELECT role FROM project_members WHERE project_id = ? AND user_id = ?');
$stmt->execute([$projectId, $_SESSION['user_id']]);
$role = $stmt->fetchColumn();
if ($role !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE projects SET name = ?, description = COALESCE(?, description) WHERE id = ?');
    $stmt->execute([$name, $description, $projectId]);
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>

