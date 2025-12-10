<?php

if (!isset($error)) { $error = ''; }
if (!isset($success)) { $success = ''; }

$user_id = $_SESSION['user_id'];
$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : 0;
if ($project_id === 0) { header('Location: dashboard.php'); exit(); }

try {

    $stmt = $pdo->prepare("SELECT u.id, u.username, u.avatar, u.is_admin FROM users u WHERE u.id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) { session_destroy(); header('Location: login.php'); exit(); }
    $user['is_admin'] = !empty($user['is_admin']) ? 1 : 0;


    $stmt = $pdo->prepare("SELECT p.* FROM projects p WHERE p.id = ? LIMIT 1");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$project) { header('Location: dashboard.php'); exit(); }


    $stmt = $pdo->prepare("SELECT role FROM project_members WHERE project_id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$project_id, $user_id]);
    $pmRole = $stmt->fetchColumn();

    $isCreator = isset($project['created_by']) && ((int)$project['created_by'] === (int)$user_id);

    if ($user['is_admin']) {

        $project['role'] = 'admin';
    } elseif ($isCreator) {

        $project['role'] = 'admin';
    } elseif ($pmRole) {

        $project['role'] = $pmRole;
    } else {

        header('Location: dashboard.php?error=no_access');
        exit();
    }


    $is_viewer = false;


    if ($user['is_admin']) {

        $stmt = $pdo->query("SELECT p.* FROM projects p ORDER BY p.name");
        $user_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {

        $stmt = $pdo->prepare(
            "SELECT DISTINCT p.*
             FROM projects p
             LEFT JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
             WHERE p.created_by = ? OR pm.user_id IS NOT NULL
             ORDER BY p.name"
        );
        $stmt->execute([$user_id, $user_id]);
        $user_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($user_projects as &$up) { $up['role'] = $project['role']; }
    unset($up);


    // Get project members - include creator as admin if not already in project_members
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.username, u.email, u.avatar, 
               COALESCE(pm.role, CASE WHEN p.created_by = u.id THEN 'admin' ELSE 'member' END) as role,
               COALESCE(MIN(pm.joined_at), p.created_at) AS joined_at
        FROM users u
        LEFT JOIN project_members pm ON pm.user_id = u.id AND pm.project_id = ?
        LEFT JOIN projects p ON p.id = ?
        WHERE (pm.project_id = ? OR p.created_by = u.id)
        GROUP BY u.id, u.username, u.email, u.avatar, pm.role, p.created_by, p.created_at
        ORDER BY CASE COALESCE(pm.role, CASE WHEN p.created_by = u.id THEN 'admin' ELSE 'member' END) WHEN 'owner' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END, u.username
    ");
    $stmt->execute([$project_id, $project_id, $project_id]);
    $project_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Remove duplicates by user ID
    $unique_members = [];
    foreach ($project_members as $member) {
        if (!isset($unique_members[$member['id']])) {
            $unique_members[$member['id']] = $member;
        }
    }
    $project_members = array_values($unique_members);


    if ($project['role'] === 'admin' && !empty($project_members)) {
        foreach ($project_members as &$pm) {
            if ((int)$pm['id'] === (int)$user_id) {
                $pm['role'] = 'admin';
            }
        }
        unset($pm);
    }


    $channels = [];
    try {
        $stmt = $pdo->prepare("SELECT * FROM channels WHERE project_id = ? ORDER BY created_at ASC, id ASC");
        $stmt->execute([$project_id]);
        $channels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $channels = [];
    }


    $approval_channel = null;
    $approval_channel_id = 0;
    if (!empty($channels)) {
        foreach ($channels as $ch) {
            if (isset($ch['name']) && strtolower(trim($ch['name'])) === 'approval') {
                $approval_channel = $ch;
                $approval_channel_id = (int)$ch['id'];
                break;
            }
        }
    }


    if ($approval_channel_id === 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO channels (project_id, name, type, created_by) VALUES (?, 'approval', 'text', ?)");
            $stmt->execute([$project_id, $user_id]);
            $newId = (int)$pdo->lastInsertId();
            $approval_channel_id = $newId;
            $approval_channel = [
                'id' => $newId,
                'project_id' => $project_id,
                'name' => 'approval',
                'type' => 'text',
                'created_by' => $user_id,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $channels[] = $approval_channel;
        } catch (PDOException $e) {
            $approval_channel = null;
            $approval_channel_id = 0;
        }
    }


    $current_channel_id = isset($_GET['channel_id']) ? (int)$_GET['channel_id'] : 0;
    $current_channel = null;
    if ($current_channel_id && !empty($channels)) {
        foreach ($channels as $ch) {
            if ((int)$ch['id'] === $current_channel_id) {
                $current_channel = $ch;
                break;
            }
        }
    }

    if (!$current_channel && !empty($channels)) {
        $current_channel = $channels[0];
        $current_channel_id = (int)$current_channel['id'];
    }


    $messages = [];
    if ($current_channel && isset($current_channel['type']) && $current_channel['type'] === 'text') {
        try {
            $stmt = $pdo->prepare("SELECT m.*, u.username, u.avatar FROM messages m JOIN users u ON m.user_id = u.id WHERE m.channel_id = ? ORDER BY m.created_at ASC LIMIT 500");
            $stmt->execute([$current_channel_id]);
            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $messages = [];
        }
    }


    $approval_messages = [];
    if ($approval_channel_id > 0) {
        try {
            $stmt = $pdo->prepare("SELECT m.*, u.username, u.avatar FROM messages m JOIN users u ON m.user_id = u.id WHERE m.channel_id = ? ORDER BY m.created_at ASC LIMIT 500");
            $stmt->execute([$approval_channel_id]);
            $approval_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $approval_messages = [];
        }
    }


    $schedules = [];
    try {
        $stmt = $pdo->prepare("SELECT s.*, u.username FROM schedules s LEFT JOIN users u ON s.created_by = u.id WHERE s.project_id = ? ORDER BY s.start_date ASC LIMIT 200");
        $stmt->execute([$project_id]);
        $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { $schedules = []; }




    $mode = 'info';


    require_once __DIR__ . '/state_machine.php';
    $fsm = new StateMachine('init');

    $fsm->add('init', 'view_dashboard', 'info_dashboard');
    $fsm->add('init', 'view_members', 'info_members');
    $fsm->add('init', 'view_schedule', 'info_schedule');
    $fsm->add('init', 'view_edit', 'info_edit');
    $fsm->add('init', 'view_storage', 'info_storage');

    $fsm->add('init', 'has_channel_chat', 'chat');
    $fsm->add('init', 'has_channel_kanban', 'kanban');
    $fsm->add('init', 'no_channel', 'welcome');


    $view_param = isset($_GET['view']) ? strtolower(trim($_GET['view'])) : '';
    if ($view_param === 'dashboard' || $view_param === '') { $fsm->dispatch('view_dashboard'); }
    elseif ($view_param === 'members') { $fsm->dispatch('view_members'); }
    elseif ($view_param === 'schedule') { $fsm->dispatch('view_schedule'); }
    elseif ($view_param === 'edit') { $fsm->dispatch('view_edit'); }
    elseif ($view_param === 'storage') { $fsm->dispatch('view_storage'); }
    else { $fsm->dispatch('view_dashboard'); }

    $app_state = $fsm->state();


    if ($current_channel && isset($current_channel['type']) && $current_channel['type'] === 'text') {
        $app_state = 'chat';
    }

} catch (PDOException $e) {
    error_log('Server Bootstrap Error: ' . $e->getMessage());
    header('Location: dashboard.php?error=server_error');
    exit();
}

