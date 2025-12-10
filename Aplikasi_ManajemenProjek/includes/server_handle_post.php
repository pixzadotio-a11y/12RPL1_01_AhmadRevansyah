<?php
require_once __DIR__ . '/channel_service.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_message'])) {
        $channelId = isset($_POST['channel_id']) ? (int)$_POST['channel_id'] : 0;
        $content   = isset($_POST['message_content']) ? trim($_POST['message_content']) : '';

        $hasAttachment = isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK;

        if ($channelId <= 0 || ($content === '' && !$hasAttachment)) {
            header('Location: server.php?project_id=' . $project_id . '&channel_id=' . $channelId);
            exit();
        }

        $finalContent = $content;

        if ($hasAttachment) {
            $uploadDir = __DIR__ . '/../assets/storage/' . $project_id . '/chat_attachments/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }

            $orig = $_FILES['attachment']['name'] ?? '';
            $orig = preg_replace('/[\\\\\/:*?"<>|]/', '', $orig);
            if ($orig === '') {
                $orig = 'file_' . time();
            }
            $safeName = uniqid('att_', true) . '_' . $orig;
            $targetPath = $uploadDir . $safeName;

            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath)) {
                $fileUrl = 'assets/storage/' . $project_id . '/chat_attachments/' . $safeName;
                $finalContent = 'FILE:::' . $fileUrl . ':::' . $content;
            }
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO messages (channel_id, user_id, content) VALUES (?, ?, ?)');
            $stmt->execute([$channelId, $user_id, $finalContent]);
            
            $channelName = 'channel';
            try {
                $chStmt = $pdo->prepare('SELECT name FROM channels WHERE id = ?');
                $chStmt->execute([$channelId]);
                $channelData = $chStmt->fetch(PDO::FETCH_ASSOC);
                if ($channelData) {
                    $channelName = $channelData['name'];
                }
            } catch (PDOException $e) {
            }
            
            $messagePreview = mb_substr(strip_tags($content), 0, 50);
            if (mb_strlen($content) > 50) $messagePreview .= '...';
            logActivity($pdo, $user_id, 'send_message', "Sent message in channel #{$channelName}: {$messagePreview}", $project_id, 'server.php');
        } catch (PDOException $e) {
        }

        $redirectView = isset($_GET['view']) ? $_GET['view'] : '';
        if ($redirectView === 'approval' && isset($approval_channel_id) && (int)$approval_channel_id === $channelId) {
            header('Location: server.php?project_id=' . $project_id . '&view=approval');
        } else {
            header('Location: server.php?project_id=' . $project_id . '&channel_id=' . $channelId);
        }
        exit();
    }

    if (isset($_POST['create_channel_chat'])) {
        if (!in_array($project['role'], ['admin', 'owner'], true)) {
            $error = 'You do not have permission to create channels';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }

        $channel_name = isset($_POST['channel_name']) ? trim($_POST['channel_name']) : '';
        if ($channel_name === '') {
            $error = 'Channel name is required';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }

        try {
            $chatChannelId = createChatChannel($pdo, (int)$project_id, $channel_name, (int)$user_id);
            header('Location: server.php?project_id=' . $project_id . '&channel_id=' . $chatChannelId);
            exit();
        } catch (PDOException $e) {
            $error = 'Failed to create chat channel';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }
    }

    if (isset($_POST['create_channel_project'])) {
        if (!in_array($project['role'], ['admin', 'owner'], true)) {
            $error = 'You do not have permission to create channels';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }

        $channel_name = isset($_POST['channel_name']) ? trim($_POST['channel_name']) : '';
        if ($channel_name === '') {
            $error = 'Channel name is required';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }

        try {
            $projectChannelId = createProjectChannel($pdo, (int)$project_id, $channel_name, (int)$user_id);
            header('Location: server.php?project_id=' . $project_id . '&channel_id=' . $projectChannelId);
            exit();
        } catch (PDOException $e) {
            $error = 'Failed to create project channel';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }
    }

    if (isset($_POST['create_channel'])) {
        if (!in_array($project['role'], ['admin', 'owner'], true)) {
            $error = 'You do not have permission to create channels';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }

        $channel_name = isset($_POST['channel_name']) ? trim($_POST['channel_name']) : '';
        if ($channel_name === '') {
            $error = 'Channel name is required';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }

        try {
            $chatChannelId = createChatChannel($pdo, (int)$project_id, $channel_name, (int)$user_id);
            $projectChannelId = createProjectChannel($pdo, (int)$project_id, $channel_name, (int)$user_id);
            header('Location: server.php?project_id=' . $project_id . '&channel_id=' . $chatChannelId);
            exit();
        } catch (PDOException $e) {
            $error = 'Failed to create channels';
            header('Location: server.php?project_id=' . $project_id . '&view=members');
            exit();
        }
    }

    if (isset($_POST['rename_channel'])) {
        $error = 'Channels are disabled in the current schema';
        header('Location: server.php?project_id=' . $project_id . '&view=members');
        exit();
    }

    if (isset($_POST['delete_channel'])) {
        $error = 'Channels are disabled in the current schema';
        header('Location: server.php?project_id=' . $project_id . '&view=members');
        exit();
    }
    if (isset($_POST['kb_create_list']) || isset($_POST['kb_create_task']) || isset($_POST['kb_update_task'])) {
        $error = 'Kanban feature is disabled in the current schema';
        header('Location: server.php?project_id=' . $project_id . '&view=members');
        exit();
    }

    if (isset($_POST['save_members'])) {
        if ($project['role'] !== 'admin') {
            $error = 'Permission denied';
            header('Location: server.php?project_id=' . $project_id . '&view=edit');
            exit();
        }
        $members = isset($_POST['members']) && is_array($_POST['members']) ? $_POST['members'] : [];
        $ids = [];
        foreach ($members as $mid) {
            $n = intval($mid);
            if ($n > 0) { $ids[] = $n; }
        }
        $ids = array_values(array_unique($ids));
        $valid_ids = [];
        if (!empty($ids)) {
            $place = implode(',', array_fill(0, count($ids), '?'));
            try {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE id IN (' . $place . ')');
                $stmt->execute($ids);
                $valid_ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            } catch (PDOException $e) { $valid_ids = []; }
        }
        $data = [ 'members' => $valid_ids ];
        $dir = __DIR__ . '/../assets/storage/' . $project_id . '/';
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
        $ok = @file_put_contents($dir . 'members.json', json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT));
        if ($ok === false) { $error = 'Failed to save members'; }
        else { $success = 'Members updated'; }
        header('Location: server.php?project_id=' . $project_id . '&view=edit');
        exit();
    }


    if (isset($_POST['add_project_task'])) {
        if (!in_array($project['role'], ['admin', 'member'], true)) {
            $error = 'You do not have permission to add tasks';
            header('Location: server.php?project_id=' . $project_id . '&view=project');
            exit();
        }

        $title = isset($_POST['task_title']) ? trim($_POST['task_title']) : '';
        $description = isset($_POST['task_description']) ? trim($_POST['task_description']) : '';

        if ($title === '') {
            $error = 'Task title is required';
            header('Location: server.php?project_id=' . $project_id . '&view=project');
            exit();
        }

        $baseDir = __DIR__ . '/../assets/storage/' . $project_id . '/';
        if (!is_dir($baseDir)) { @mkdir($baseDir, 0777, true); }
        $file = $baseDir . 'project_tasks.json';
        $tasksData = ['tasks' => []];
        if (file_exists($file)) {
            $raw = @file_get_contents($file);
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['tasks']) && is_array($decoded['tasks'])) {
                $tasksData = $decoded;
            }
        }

        $tasks = $tasksData['tasks'];
        $newId = time();
        $existingIds = array_column($tasks, 'id');
        while (in_array($newId, $existingIds, true)) {
            $newId++;
        }

        $tasks[] = [
            'id' => $newId,
            'title' => $title,
            'description' => $description,
            'created_by' => (int)$user_id,
            'created_at' => date('c'),
        ];

        $tasksData['tasks'] = $tasks;
        @file_put_contents($file, json_encode($tasksData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

        header('Location: server.php?project_id=' . $project_id . '&view=project');
        exit();
    }


    if (isset($_POST['update_project_task'])) {
        if (!in_array($project['role'], ['admin', 'member'], true)) {
            $error = 'You do not have permission to update tasks';
            header('Location: server.php?project_id=' . $project_id . '&view=project');
            exit();
        }

        $taskId = isset($_POST['task_id']) ? (int)$_POST['task_id'] : 0;
        $title  = isset($_POST['task_title']) ? trim($_POST['task_title']) : '';
        $desc   = isset($_POST['task_description']) ? trim($_POST['task_description']) : '';
        $deadline = isset($_POST['task_deadline']) ? trim($_POST['task_deadline']) : '';
        $status = isset($_POST['task_status']) ? trim($_POST['task_status']) : '';
        $priority = isset($_POST['task_priority']) && $_POST['task_priority'] === '1' ? 1 : 0;
        $comment  = isset($_POST['task_comment']) ? trim($_POST['task_comment']) : '';

        if ($taskId <= 0 || $title === '') {
            $error = 'Task ID and title are required';
            header('Location: server.php?project_id=' . $project_id . '&view=project');
            exit();
        }

        $baseDir = __DIR__ . '/../assets/storage/' . $project_id . '/';
        if (!is_dir($baseDir)) { @mkdir($baseDir, 0777, true); }
        $file = $baseDir . 'project_tasks.json';
        $tasksData = ['tasks' => []];
        if (file_exists($file)) {
            $raw = @file_get_contents($file);
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['tasks']) && is_array($decoded['tasks'])) {
                $tasksData = $decoded;
            }
        }

        $updated = false;
        foreach ($tasksData['tasks'] as &$t) {
            if (isset($t['id']) && (int)$t['id'] === $taskId) {

                if ($project['role'] === 'member') {
                    $t['status'] = $status;
                } else {
                    $t['title'] = $title;
                    $t['description'] = $desc;
                    $t['deadline'] = $deadline;
                    $t['priority'] = $priority;
                    $t['status'] = $status;
                }


                if (isset($_FILES['task_files']) && isset($_FILES['task_files']['name']) && is_array($_FILES['task_files']['name'])) {
                    $uploadDir = $baseDir . 'project_task_files/';
                    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

                    $fileUrls = isset($t['file_urls']) && is_array($t['file_urls']) ? $t['file_urls'] : [];

                    $names = $_FILES['task_files']['name'];
                    $tmpNames = $_FILES['task_files']['tmp_name'];
                    $errors = $_FILES['task_files']['error'];
                    $count = count($names);

                    for ($i = 0; $i < $count; $i++) {
                        if ($errors[$i] !== UPLOAD_ERR_OK) { continue; }
                        $orig = $names[$i] ?? '';
                        $orig = preg_replace('/[\\\/:*?"<>|]/', '', $orig);
                        if ($orig === '') { $orig = 'task_file_' . time() . '_' . $i; }
                        $safeName = uniqid('pt_', true) . '_' . $orig;
                        $targetPath = $uploadDir . $safeName;
                        if (move_uploaded_file($tmpNames[$i], $targetPath)) {
                            $relUrl = 'assets/storage/' . $project_id . '/project_task_files/' . $safeName;
                            $fileUrls[] = $relUrl;
                        }
                    }

                    if (!empty($fileUrls)) {
                        $t['file_urls'] = $fileUrls;

                        $t['file_url'] = $fileUrls[0];
                    }
                }

                $updated = true;
                break;
            }
        }
        unset($t);

        if ($updated) {
            @file_put_contents($file, json_encode($tasksData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        } else {
            $error = 'Task not found';
        }

        header('Location: server.php?project_id=' . $project_id . '&view=project');
        exit();
    }

    if (isset($_POST['create_storage_folder'])) {
        if (!in_array($project['role'], ['admin', 'member'], true)) { $error = 'You do not have permission to create folders'; }
        else {
            $parent_path = isset($_POST['parent_path']) ? trim($_POST['parent_path'], "/\\") : '';
            if (strpos($parent_path, '..') !== false) { $parent_path = ''; }
            $folder_name = trim($_POST['folder_name'] ?? '');
            $folder_name = preg_replace('/[\\\\\\/:*?"<>|]/', '', $folder_name);
            if ($folder_name === '') { $error = 'Folder name is required'; }
            else {
                $baseDir = __DIR__ . '/../assets/storage/' . $project_id . '/';
                if (!is_dir($baseDir)) { @mkdir($baseDir, 0777, true); }
                $targetDir = $baseDir . ($parent_path ? $parent_path . '/' : '');
                $newPath = $targetDir . $folder_name;
                if (is_dir($newPath)) {
                    $redir = 'server.php?project_id=' . $project_id . '&view=storage';
                    if ($parent_path) { $redir .= '&path=' . urlencode($parent_path); }
                    $redir .= '&err=folder_exists';
                    header('Location: ' . $redir);
                    exit();
                }
                if (!@mkdir($newPath, 0777, true)) {
                    $redir = 'server.php?project_id=' . $project_id . '&view=storage';
                    if ($parent_path) { $redir .= '&path=' . urlencode($parent_path); }
                    $redir .= '&err=folder_create_failed';
                    header('Location: ' . $redir);
                    exit();
                }
                $redir = 'server.php?project_id=' . $project_id . '&view=storage';
                if ($parent_path) { $redir .= '&path=' . urlencode($parent_path); }
                header('Location: ' . $redir);
                exit();
            }
        }
    }

    if (isset($_POST['upload_storage_file'])) {
        if (!in_array($project['role'], ['admin', 'member'], true)) { $error = 'You do not have permission to upload files'; }
        else {
            $parent_path = isset($_POST['parent_path']) ? trim($_POST['parent_path'], '/\\') : '';
            if (strpos($parent_path, '..') !== false) { $parent_path = ''; }
            if (isset($_FILES['storage_file']) && $_FILES['storage_file']['error'] === UPLOAD_ERR_OK) {
                $baseDir = __DIR__ . '/../assets/storage/' . $project_id . '/';
                $targetDir = $baseDir . ($parent_path ? $parent_path . '/' : '');
                if (!is_dir($targetDir)) { @mkdir($targetDir, 0777, true); }
                $orig = $_FILES['storage_file']['name'];
                $orig = preg_replace('/[\\\\\\/:*?"<>|]/', '', $orig);
                $safe = $orig ?: ('file_' . time());
                $path = $targetDir . $safe;
                if (move_uploaded_file($_FILES['storage_file']['tmp_name'], $path)) {
                    $redir = 'server.php?project_id=' . $project_id . '&view=storage';
                    if ($parent_path) { $redir .= '&path=' . urlencode($parent_path); }
                    header('Location: ' . $redir);
                    exit();
                } else { $error = 'Failed to upload file'; }
            } else { $error = 'No file selected'; }
        }
    }

    if (isset($_POST['rename_storage_entry'])) {
        if (!in_array($project['role'], ['admin', 'member'], true)) { $error = 'You do not have permission to rename'; }
        else {
            $parent_path = isset($_POST['parent_path']) ? trim($_POST['parent_path'], '/\\') : '';
            if (strpos($parent_path, '..') !== false) { $parent_path = ''; }
            $old_name = trim($_POST['old_name'] ?? '');
            $new_name = trim($_POST['new_name'] ?? '');
            $is_dir = isset($_POST['is_dir']) && $_POST['is_dir'] == '1';
            $old_name = preg_replace('/[\\\\\\/:*?"<>|]/', '', $old_name);
            $new_name = preg_replace('/[\\\\\\/:*?"<>|]/', '', $new_name);
            $redir = 'server.php?project_id=' . $project_id . '&view=storage' . ($parent_path ? ('&path=' . urlencode($parent_path)) : '');
            if ($new_name === '' || $old_name === '') { header('Location: ' . ($redir . '&err=rename_invalid')); exit(); }
            $baseDir = __DIR__ . '/../assets/storage/' . $project_id . '/';
            $targetDir = $baseDir . ($parent_path ? $parent_path . '/' : '');
            $src = $targetDir . $old_name;
            $dst = $targetDir . $new_name;
            if (!file_exists($src)) { header('Location: ' . ($redir . '&err=rename_missing')); exit(); }
            if (file_exists($dst)) { header('Location: ' . ($redir . '&err=rename_exists')); exit(); }
            if (@rename($src, $dst)) { header('Location: ' . $redir); exit(); }
            header('Location: ' . ($redir . '&err=rename_failed')); exit();
        }
    }

    if (isset($_POST['delete_storage_entry'])) {
        if (!in_array($project['role'], ['admin', 'member'], true)) { $error = 'You do not have permission to delete'; }
        else {
            $parent_path = isset($_POST['parent_path']) ? trim($_POST['parent_path'], '/\\') : '';
            if (strpos($parent_path, '..') !== false) { $parent_path = ''; }
            $name = trim($_POST['name'] ?? '');
            $name = preg_replace('/[\\\\\/:*?"<>|]/', '', $name);
            $is_dir = isset($_POST['is_dir']) && $_POST['is_dir'] == '1';
            $baseDir = __DIR__ . '/../assets/storage/' . $project_id . '/';
            $targetDir = $baseDir . ($parent_path ? $parent_path . '/' : '');
            $path = $targetDir . $name;
            $redir = 'server.php?project_id=' . $project_id . '&view=storage' . ($parent_path ? ('&path=' . urlencode($parent_path)) : '');
            if (!file_exists($path)) { header('Location: ' . ($redir . '&err=delete_missing')); exit(); }
            $ok = false;
            if ($is_dir) {
                $it = new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS);
                $ri = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
                try {
                    foreach ($ri as $file) {
                        if ($file->isDir()) { @rmdir($file->getRealPath()); }
                        else { @unlink($file->getRealPath()); }
                    }
                    $ok = @rmdir($path);
                } catch (Exception $e) { $ok = false; }
            } else {
                $ok = @unlink($path);
            }
            if ($ok) { header('Location: ' . $redir); exit(); }
            header('Location: ' . ($redir . '&err=delete_failed')); exit();
        }
    }

    if (isset($_POST['update_avatar'])) {
        $error = 'Team avatar feature is disabled in the current schema';
        header('Location: server.php?project_id=' . $project_id . '&view=edit');
        exit();
    }
}

