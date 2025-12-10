<?php
function sanitize($data) {
    return htmlspecialchars(trim($data));
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function getUserById($id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
function logActivity(PDO $pdo, int $userId, string $actionType, string $description, ?int $projectId = null, ?string $pageUrl = null): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        $tableCheck = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
        if ($tableCheck->rowCount() === 0) {
            return;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO activity_logs (user_id, project_id, action_type, action_description, page_url, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $userId,
            $projectId,
            $actionType,
            $description,
            $pageUrl,
            $ip,
            $agent,
        ]);
    } catch (Throwable $e) {
    }
}
?>

