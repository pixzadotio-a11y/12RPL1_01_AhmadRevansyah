<?php

if (!function_exists('createChatChannel')) {
    function createChatChannel(PDO $pdo, int $project_id, string $name, int $user_id): int {
        $stmt = $pdo->prepare("INSERT INTO channels (project_id, name, type, created_by) VALUES (?, ?, 'text', ?)");
        $stmt->execute([$project_id, $name, $user_id]);
        return (int)$pdo->lastInsertId();
    }
}

if (!function_exists('createProjectChannel')) {
    function createProjectChannel(PDO $pdo, int $project_id, string $name, int $user_id): int {
        $stmt = $pdo->prepare("INSERT INTO channels (project_id, name, type, created_by) VALUES (?, ?, 'project', ?)");
        $stmt->execute([$project_id, $name, $user_id]);
        return (int)$pdo->lastInsertId();
    }
}

if (!function_exists('renameChannelById')) {
    function renameChannelById(PDO $pdo, int $project_id, int $channel_id, string $new_name): bool {
        $stmt = $pdo->prepare("UPDATE channels SET name = ? WHERE id = ? AND project_id = ?");
        return $stmt->execute([$new_name, $channel_id, $project_id]);
    }
}

if (!function_exists('deleteChannelById')) {
    function deleteChannelById(PDO $pdo, int $project_id, int $channel_id): bool {
        $stmt = $pdo->prepare("DELETE FROM channels WHERE id = ? AND project_id = ?");
        return $stmt->execute([$channel_id, $project_id]);
    }
}

