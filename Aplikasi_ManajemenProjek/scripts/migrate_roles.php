<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');

session_start();

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
try {
    $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $isAdmin = (bool)$stmt->fetchColumn();
    
    if (!$isAdmin) {
        echo json_encode(['success' => false, 'message' => 'Access denied. Admin only.']);
        exit;
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("UPDATE project_members SET role = 'admin' WHERE role = 'owner'");
    $stmt->execute();
    $updatedRows = $stmt->rowCount();

    $stmt = $pdo->prepare("
        UPDATE project_members pm 
        JOIN projects p ON pm.project_id = p.id AND pm.user_id = p.created_by 
        SET pm.role = 'admin' 
        WHERE pm.role != 'admin'
    ");
    $stmt->execute();
    $updatedCreators = $stmt->rowCount();
    try {
        $pdo->exec("ALTER TABLE project_members MODIFY COLUMN role ENUM('admin','member') NOT NULL DEFAULT 'member'");
        $alteredTable = true;
    } catch (PDOException $e) {
        $alteredTable = false;
    }
    $pdo->commit();

    echo json_encode([
        'success' => true, 
        'message' => 'Migration completed successfully',
        'updated_owner_rows' => $updatedRows,
        'updated_creator_rows' => $updatedCreators,
        'table_altered' => $alteredTable
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Migration failed: ' . $e->getMessage()]);
}
?>