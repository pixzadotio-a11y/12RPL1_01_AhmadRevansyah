<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Initialize feedback variables to avoid undefined warnings
$error = '';
$success = '';

redirectIfNotLoggedIn();

// Enable output buffering untuk performance
ob_start();

$user_id = $_SESSION['user_id'];
$project_id = isset($_GET['project_id']) ? intval($_GET['project_id']) : 0;
$view = isset($_GET['view']) ? $_GET['view'] : 'members';

// Validasi project_id
if ($project_id === 0) {
    header("Location: dashboard.php");
    exit();
}

// Pastikan URL selalu memiliki parameter view agar tidak kembali ke dashboard
if (!isset($_GET['view'])) {
    header("Location: server.php?project_id=" . $project_id . "&view=" . urlencode($view));
    exit();
}

require_once __DIR__ . '/includes/server_bootstrap.php';

require_once __DIR__ . '/includes/server_handle_post.php';

// Clear output buffer
ob_end_flush();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['name']); ?> - Project Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/server.css">
</head>
<body class="dashboard-body">
    <div class="server-container">
        <!-- Server Sidebar - TANPA User Navigation -->
        <div class="server-sidebar">
            <div class="server-list">
                <a class="server-item active" data-tooltip="Home" href="dashboard.php" data-href="dashboard.php" style="text-decoration: none;">
                    🏠
                </a>
                
                <?php 
                // Use projects list prepared in server_bootstrap.php ($user_projects)
                if (!empty($user_projects)):
                    foreach($user_projects as $user_project): 
                ?>
                <a class="server-item <?php echo $user_project['id'] == $project_id ? 'active' : ''; ?>" 
                   data-tooltip="<?php echo htmlspecialchars($user_project['name']); ?>"
                   href="server.php?project_id=<?php echo $user_project['id']; ?>&view=members"
                   data-href="server.php?project_id=<?php echo $user_project['id']; ?>&view=members"
                   style="text-decoration: none;">
                    <?php echo strtoupper(substr($user_project['name'], 0, 2)); ?>
                </a>
                <?php 
                    endforeach;
                else: 
                ?>
                <div style="color: #72767d; text-align: center; padding: 10px; font-size: 12px;">
                    No projects available
                </div>
                <?php endif; ?>
                
                <?php if ($user['is_admin']): ?>
                <div class="server-item add-server" data-tooltip="Create Project" id="addTeamBtn">
                    <span>+</span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main Content dengan Header User Panel -->
        <div class="server-main-content">
            <div class="channel-header">
                <h2>
                    <?php if ($current_channel): ?>
                        <?php if ($current_channel['type'] === 'text'): ?>
                            # <?php echo htmlspecialchars($current_channel['name']); ?>
                        <?php elseif ($current_channel['type'] === 'schedule'): ?>
                            📅 <?php echo htmlspecialchars($current_channel['name']); ?>
                        <?php elseif ($current_channel['type'] === 'project'): ?>
                            # <?php echo htmlspecialchars($current_channel['name']); ?>
                        <?php endif; ?>
                    <?php else: ?>
                        Welcome to <?php echo htmlspecialchars($project['name']); ?>
                    <?php endif; ?>
                </h2>
                <!-- Information controls moved to sidebar -->
                <div class="header-user-panel">
                    <a class="user-info" href="profile.php" style="cursor: pointer; text-decoration: none;">
                        <div class="avatar">
                            <?php 
                            if (!empty($user['avatar']) && $user['avatar'] !== 'default.png') {
                                echo '<img src="assets/images/avatars/' . htmlspecialchars($user['avatar']) . '" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">';
                            } else {
                                echo strtoupper(substr($user['username'], 0, 1));
                            }
                            ?>
                        </div>
                        <div class="user-details">
                            <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                            <span class="status"><?php echo ucfirst($project['role']); ?></span>
                        </div>
                    </a>
                    <a href="logout.php" class="logout-btn" title="Logout">Logout</a>
                </div>
            </div>

            <?php require_once __DIR__ . '/includes/views/view_router.php'; ?>
                <?php
                // Log viewing dashboard
                try {
                    logActivity($pdo, $user_id, 'view_dashboard', "Viewed activity dashboard for project: {$project['name']}", $project_id, 'server.php?view=dashboard');
                } catch (Exception $e) {
                    // Ignore logging errors
                }
                
                // Load activity logs
                $activities = [];
                $activity_limit = 100;
                try {
                    // Check if activity_logs table exists
                    $tableCheck = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
                    if ($tableCheck->rowCount() > 0) {
                        $stmt = $pdo->prepare("
                            SELECT al.*, u.username, u.avatar, p.name as project_name
                            FROM activity_logs al
                            LEFT JOIN users u ON al.user_id = u.id
                            LEFT JOIN projects p ON al.project_id = p.id
                            WHERE al.project_id = ? OR al.project_id IS NULL
                            ORDER BY al.created_at DESC
                            LIMIT ?
                        ");
                        $stmt->execute([$project_id, $activity_limit]);
                        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    }
                } catch (PDOException $e) {
                    // Table might not exist yet, that's okay
                    $activities = [];
                }
                
                // Get activity statistics
                $stats = [
                    'total' => 0,
                    'today' => 0,
                    'by_type' => []
                ];
                try {
                    $tableCheck = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
                    if ($tableCheck->rowCount() > 0) {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE project_id = ?");
                        $stmt->execute([$project_id]);
                        $stats['total'] = $stmt->fetchColumn();
                        
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE project_id = ? AND DATE(created_at) = CURDATE()");
                        $stmt->execute([$project_id]);
                        $stats['today'] = $stmt->fetchColumn();
                        
                        $stmt = $pdo->prepare("SELECT action_type, COUNT(*) as count FROM activity_logs WHERE project_id = ? GROUP BY action_type ORDER BY count DESC LIMIT 10");
                        $stmt->execute([$project_id]);
                        $stats['by_type'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    }
                } catch (PDOException $e) {
                    // Ignore
                }
                ?>
                <?php if ($view === 'dashboard'): ?>
                <div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
                    <div class="info-section">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                            <h3>📊 Activity Dashboard</h3>
                            <div style="display:flex; gap:12px; font-size:12px; color:#b9bbbe;">
                                <span>Total: <strong style="color:#7289da;"><?php echo $stats['total']; ?></strong></span>
                                <span>Today: <strong style="color:#43b581;"><?php echo $stats['today']; ?></strong></span>
                            </div>
                        </div>
                        
                        <?php if (empty($activities)): ?>
                            <div style="text-align:center; padding:40px; color:#72767d;">
                                <p style="font-size:16px; margin-bottom:8px;">No activities recorded yet</p>
                                <p style="font-size:12px;">Activities from all pages will appear here</p>
                                <?php
                                $tableCheck = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
                                if ($tableCheck->rowCount() === 0):
                                ?>
                                <p style="font-size:11px; margin-top:12px; color:#faa61a;">
                                    ⚠️ Please run the migration first!
                                </p>
                                <a href="migrate_activity_logs_web.php" style="display:inline-block; margin-top:12px; padding:10px 20px; background:#7289da; color:#fff; text-decoration:none; border-radius:4px; font-size:14px; font-weight:600;">
                                    Run Migration Now →
                                </a>
                                <p style="font-size:11px; margin-top:8px; color:#72767d;">
                                    Or manually run: <code style="background:#2f3136; padding:4px 8px; border-radius:4px;">databse/activity_logs_migration.sql</code>
                                </p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <!-- Activity Statistics -->
                            <?php if (!empty($stats['by_type'])): ?>
                            <div style="background:#2f3136; border-radius:8px; padding:16px; margin-bottom:20px;">
                                <h4 style="color:#dcddde; font-size:14px; margin-bottom:12px;">Activity by Type</h4>
                                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                                    <?php foreach($stats['by_type'] as $type_stat): ?>
                                    <div style="background:#36393f; padding:8px 12px; border-radius:6px; display:flex; align-items:center; gap:8px;">
                                        <span style="color:#b9bbbe; font-size:12px;"><?php echo htmlspecialchars($type_stat['action_type']); ?></span>
                                        <span style="color:#7289da; font-weight:600; font-size:12px;"><?php echo $type_stat['count']; ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Activity Feed -->
                            <div style="background:#2f3136; border-radius:8px; overflow:hidden;">
                                <div style="padding:12px; background:#36393f; border-bottom:1px solid #202225;">
                                    <h4 style="color:#dcddde; font-size:14px; margin:0;">Recent Activities</h4>
                                </div>
                                <div style="max-height:600px; overflow-y:auto;">
                                    <?php foreach($activities as $activity): ?>
                                    <div style="padding:16px; border-bottom:1px solid #202225; transition:background 0.2s;" onmouseover="this.style.background='#36393f'" onmouseout="this.style.background='transparent'">
                                        <div style="display:flex; gap:12px; align-items:flex-start;">
                                            <div style="width:32px; height:32px; border-radius:50%; background:#7289da; display:flex; align-items:center; justify-content:center; font-weight:600; font-size:12px; color:#fff; flex-shrink:0;">
                                                <?php 
                                                if (!empty($activity['avatar']) && $activity['avatar'] !== 'default.png') {
                                                    echo '<img src="assets/images/avatars/' . htmlspecialchars($activity['avatar']) . '" alt="Avatar" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">';
                                                } else {
                                                    echo strtoupper(substr($activity['username'] ?? 'U', 0, 1));
                                                }
                                                ?>
                                            </div>
                                            <div style="flex:1; min-width:0;">
                                                <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
                                                    <strong style="color:#dcddde; font-size:14px;"><?php echo htmlspecialchars($activity['username'] ?? 'Unknown User'); ?></strong>
                                                    <span style="color:#72767d; font-size:11px;">
                                                        <?php 
                                                        $time = strtotime($activity['created_at']);
                                                        $now = time();
                                                        $diff = $now - $time;
                                                        if ($diff < 60) echo 'just now';
                                                        elseif ($diff < 3600) echo floor($diff/60) . 'm ago';
                                                        elseif ($diff < 86400) echo floor($diff/3600) . 'h ago';
                                                        elseif ($diff < 604800) echo floor($diff/86400) . 'd ago';
                                                        else echo date('M j, Y', $time);
                                                        ?>
                                                    </span>
                                                </div>
                                                <div style="color:#b9bbbe; font-size:13px; margin-bottom:4px;">
                                                    <?php echo htmlspecialchars($activity['action_description']); ?>
                                                </div>
                                                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                                    <span style="background:#36393f; color:#7289da; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600;">
                                                        <?php echo htmlspecialchars($activity['action_type']); ?>
                                                    </span>
                                                    <?php if (!empty($activity['project_name'])): ?>
                                                    <span style="color:#72767d; font-size:11px;">
                                                        in <?php echo htmlspecialchars($activity['project_name']); ?>
                                                    </span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($activity['page_url'])): ?>
                                                    <span style="color:#72767d; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:200px;" title="<?php echo htmlspecialchars($activity['page_url']); ?>">
                                                        <?php echo htmlspecialchars(basename($activity['page_url'])); ?>
                                                    </span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($view === 'members'): ?>
                <div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
                    <div class="info-section">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                            <h3>Project Members</h3>
                            <?php if ($project['role'] === 'admin'): ?>
                            <button type="button" class="btn-primary" id="viewMembersBtn" style="padding:6px 10px; font-size:12px;">Pilih Members</button>
                            <?php endif; ?>
                        </div>
                        <div class="members-table-container" style="background:#2f3136; border-radius:8px; overflow:hidden;">
                            <table class="members-table" style="width:100%; border-collapse:collapse;">
                                <thead>
                                    <tr>
                                        <th style="padding:12px; background:#36393f; color:#b9bbbe; border-bottom:1px solid #40444b; text-align:left;">Profile</th>
                                        <th style="padding:12px; background:#36393f; color:#b9bbbe; border-bottom:1px solid #40444b; text-align:left;">Username</th>
                                        <th style="padding:12px; background:#36393f; color:#b9bbbe; border-bottom:1px solid #40444b; text-align:left;">Email</th>
                                        <th style="padding:12px; background:#36393f; color:#b9bbbe; border-bottom:1px solid #40444b; text-align:left;">Server Role</th>
                                        <th style="padding:12px; background:#36393f; color:#b9bbbe; border-bottom:1px solid #40444b; text-align:left;">Joined</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($project_members as $member): ?>
                                    <tr>
                                        <td style="padding:12px; border-bottom:1px solid #40444b;">
                                            <div class="member-avatar" style="width:32px; height:32px; border-radius:50%; background:#7289da; display:flex; align-items:center; justify-content:center; font-weight:600; font-size:14px; color:#fff;">
                                                <?php 
                                                if (!empty($member['avatar']) && $member['avatar'] !== 'default.png') {
                                                    echo '<img src="assets/images/avatars/' . htmlspecialchars($member['avatar']) . '" alt="Avatar" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">';
                                                } else {
                                                    echo strtoupper(substr($member['username'], 0, 1));
                                                }
                                                ?>
                                            </div>
                                        </td>
                                        <td class="username-cell" style="padding:12px; border-bottom:1px solid #40444b;">
                                            <strong><?php echo htmlspecialchars($member['username']); ?></strong>
                                            <?php if ($member['id'] == $user_id): ?>
                                                <span class="you-badge" style="background:#7289da; color:#fff; font-size:10px; padding:2px 6px; border-radius:10px; font-weight:600; margin-left:6px;">You</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding:12px; border-bottom:1px solid #40444b;"><?php echo htmlspecialchars($member['email']); ?></td>
                                        <td style="padding:12px; border-bottom:1px solid #40444b;">
                                            <?php if ($project['role'] === 'admin' && $member['id'] != $user_id): ?>
                                                <select class="role-select" 
                                                        data-user-id="<?php echo $member['id']; ?>" 
                                                        data-current-role="<?php echo htmlspecialchars($member['role']); ?>">
                                                    <option value="member" <?php echo $member['role'] === 'member' ? 'selected' : ''; ?>>Member</option>
                                                    <option value="admin" <?php echo $member['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                </select>
                                            <?php else: ?>
                                                <span class="role-badge role-<?php echo $member['role']; ?>">
                                                    <?php echo ucfirst($member['role']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding:12px; border-bottom:1px solid #40444b;"><?php echo !empty($member['joined_at']) ? date('M j, Y', strtotime($member['joined_at'])) : '-'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php elseif ($view === 'approval'): ?>
                <div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
                    <div class="info-section">
                        <h3>Approval</h3>
                        <p style="color:#b9bbbe; margin-bottom:16px;">Ruang chat antara user dan admin khusus untuk proposal dan keputusan approval.</p>

                        <?php if (!empty($approval_channel_id)): ?>
                            <!-- Form Proposal Khusus Member/Admin -->
                            <div style="margin-bottom:16px; padding:12px; border-radius:8px; background:#2f3136; border:1px solid #202225;">
                                <h4 style="margin:0 0 8px; font-size:14px; color:#dcddde;">Kirim Proposal</h4>
                                <p style="margin:0 0 8px; font-size:12px; color:#72767d;">Isi form berikut untuk mengajukan proposal. Pesan akan otomatis ditandai sebagai <strong>[PROPOSAL]</strong> di riwayat chat.</p>
                                <form method="POST" action="server.php?project_id=<?php echo $project_id; ?>&view=approval" style="display:flex; flex-direction:column; gap:8px;">
                                    <input type="hidden" name="send_message" value="1">
                                    <input type="hidden" name="channel_id" value="<?php echo $approval_channel_id; ?>">
                                    <textarea name="message_content" id="proposalMessageInput" rows="3" placeholder="Tuliskan proposal atau permintaan persetujuan Anda..." style="width:100%; resize:vertical; background:#40444b; border:1px solid #202225; border-radius:6px; color:#dcddde; padding:8px; font-size:14px;"></textarea>
                                    <button type="submit" class="btn-primary" onclick="(function(){var t=document.getElementById('proposalMessageInput'); if(!t) return; var v=t.value||''; if(v.trim().length===0) return; if(v.indexOf('[PROPOSAL]')!==0){t.value='[PROPOSAL] '+v;}})();" style="align-self:flex-end; padding:8px 14px; font-size:13px;">Kirim Proposal</button>
                                </form>
                            </div>

                            <?php
                            // Group approval messages into threads: [PROPOSAL] as parent
                            // Komentar bisa diarahkan ke proposal tertentu dengan penanda REF:::<proposal_message_id>:::
                            $approvalThreads = [];
                            $proposalOrder = [];
                            $commentModalPayload = [];

                            if (!empty($approval_messages)) {
                                // Pass 1: kumpulkan semua proposal
                                foreach ($approval_messages as $am) {
                                    $c = isset($am['content']) ? (string)$am['content'] : '';
                                    if (strpos($c, '[PROPOSAL]') === 0) {
                                        $mid = isset($am['id']) ? (int)$am['id'] : 0;
                                        if ($mid > 0) {
                                            $approvalThreads[$mid] = [
                                                'proposal' => $am,
                                                'comments' => [],
                                                'status'   => 'pending',
                                            ];
                                            $proposalOrder[] = $mid;
                                        }
                                    }
                                }

                                // Pass 2: distribusikan komentar/status ke proposal
                                $lastProposalId = null;
                                foreach ($approval_messages as $am) {
                                    $c = isset($am['content']) ? (string)$am['content'] : '';

                                    // Skip proposal, sudah diproses di pass 1
                                    if (strpos($c, '[PROPOSAL]') === 0) {
                                        $lastProposalId = isset($am['id']) ? (int)$am['id'] : $lastProposalId;
                                        continue;
                                    }

                                    // Cari REF:::<id>:::
                                    $targetId = null;
                                    if (preg_match('/REF:::(\d+):::/', $c, $m)) {
                                        $targetId = (int)$m[1];
                                    } elseif ($lastProposalId !== null) {
                                        // fallback: pakai proposal terakhir di urutan pesan
                                        $targetId = $lastProposalId;
                                    }

                                    if ($targetId !== null && isset($approvalThreads[$targetId])) {
                                        $approvalThreads[$targetId]['comments'][] = $am;
                                        if (strpos($c, '[APPROVED]') === 0) {
                                            $approvalThreads[$targetId]['status'] = 'approved';
                                        } elseif (strpos($c, '[REJECTED]') === 0) {
                                            $approvalThreads[$targetId]['status'] = 'rejected';
                                        }
                                    }
                                }
                            }

                            if (!empty($approvalThreads)) {
                                foreach ($proposalOrder as $pid) {
                                    if (!isset($approvalThreads[$pid]['proposal'])) {
                                        continue;
                                    }

                                    $proposalEntry = $approvalThreads[$pid]['proposal'];
                                    $proposalTime = (!empty($proposalEntry['created_at']) && strtotime($proposalEntry['created_at']))
                                        ? date('M j, Y g:i A', strtotime($proposalEntry['created_at']))
                                        : '';

                                    $commentsPayload = [];
                                    if (!empty($approvalThreads[$pid]['comments'])) {
                                        foreach ($approvalThreads[$pid]['comments'] as $cm) {
                                            $rawComment = isset($cm['content']) ? (string)$cm['content'] : '';
                                            if (strpos($rawComment, '[APPROVED]') === 0 || strpos($rawComment, '[REJECTED]') === 0) {
                                                continue;
                                            }
                                            $displayComment = preg_replace('/REF:::\\d+:::/', '', $rawComment);
                                            $commentTime = (!empty($cm['created_at']) && strtotime($cm['created_at']))
                                                ? date('M j, Y g:i A', strtotime($cm['created_at']))
                                                : '';
                                            $commentsPayload[] = [
                                                'username' => $cm['username'] ?? 'Unknown',
                                                'avatar'   => $cm['avatar'] ?? '',
                                                'time'     => $commentTime,
                                                'content'  => trim($displayComment),
                                            ];
                                        }
                                    }

                                    $commentModalPayload[$pid] = [
                                        'proposal' => [
                                            'username' => $proposalEntry['username'] ?? 'Unknown',
                                            'avatar'   => $proposalEntry['avatar'] ?? '',
                                            'time'     => $proposalTime,
                                            'content'  => $proposalEntry['content'] ?? '',
                                        ],
                                        'comments' => $commentsPayload,
                                    ];
                                }
                            }
                            ?>

                            <!-- Riwayat Approval (threaded) -->
                            <div class="messages-container" style="max-height:50vh; overflow-y:auto; padding:12px; background:#202225; border-radius:8px; border:1px solid #202225; margin-bottom:12px;">
                                <?php if (!empty($approvalThreads)): ?>
                                    <?php foreach ($proposalOrder as $pid): ?>
                                        <?php $thread = $approvalThreads[$pid]; ?>
                                        <?php
                                            $proposal = $thread['proposal'];
                                            $status   = $thread['status'];
                                            $comments = $thread['comments'];

                                            $cardBg   = '#2f3136';
                                            $cardBorder = '#202225';
                                            if ($status === 'approved') {
                                                $cardBg = '#1f3b2b';
                                                $cardBorder = '#43b581';
                                            } elseif ($status === 'rejected') {
                                                $cardBg = '#3b1f1f';
                                                $cardBorder = '#f04747';
                                            }
                                        ?>
                                        <div style="margin-bottom:10px; padding:10px; border-radius:8px; background:<?php echo $cardBg; ?>; border:1px solid <?php echo $cardBorder; ?>; position:relative;">
                                            <!-- Proposal utama + ellipsis menu -->
                                            <div style="display:flex; gap:10px; align-items:flex-start; margin-bottom:6px; justify-content:space-between;">
                                                <div style="display:flex; gap:10px; align-items:flex-start;">
                                                    <div class="avatar" style="width:28px;height:28px;">
                                                        <?php if (!empty($proposal['avatar']) && $proposal['avatar'] !== 'default.png') { echo '<img src="assets/images/avatars/' . htmlspecialchars($proposal['avatar']) . '" alt="Avatar" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">'; } else { echo strtoupper(substr($proposal['username'],0,1)); } ?>
                                                    </div>
                                                    <div style="color:#dcddde; max-width:85%;">
                                                        <div style="font-size:12px; opacity:0.8; margin-bottom:4px; font-weight:600;">
                                                            <?php echo htmlspecialchars($proposal['username']); ?> • <?php echo date('M j, Y g:i A', strtotime($proposal['created_at'])); ?>
                                                        </div>
                                                        <div style="font-weight:500;">
                                                            <?php echo nl2br(htmlspecialchars($proposal['content'])); ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <?php $canCommentProposal = in_array($project['role'], ['admin','member'], true); ?>
                                                <?php if ($canCommentProposal): ?>
                                                <div class="approval-card-menu" style="position:relative;">
                                                    <button type="button" class="btn-secondary" style="padding:2px 6px; font-size:14px; line-height:1; background:#40444b;" data-approval-menu-toggle data-proposal-id="<?php echo (int)$proposal['id']; ?>">⋯</button>
                                                    <div class="approval-card-menu-dropdown" style="display:none; position:absolute; right:0; top:24px; background:#2f3136; border:1px solid #202225; border-radius:6px; min-width:140px; z-index:50;">
                                                        <?php if ($project['role'] === 'admin'): ?>
                                                        <button type="button" data-approval-action="approve" data-proposal-id="<?php echo (int)$proposal['id']; ?>" style="width:100%; text-align:left; padding:6px 10px; background:transparent; border:none; color:#dcddde; font-size:12px; cursor:pointer;">Approve</button>
                                                        <button type="button" data-approval-action="reject" data-proposal-id="<?php echo (int)$proposal['id']; ?>" style="width:100%; text-align:left; padding:6px 10px; background:transparent; border:none; color:#dcddde; font-size:12px; cursor:pointer;">Reject</button>
                                                        <?php endif; ?>
                                                        <button type="button" data-approval-action="comment" data-proposal-id="<?php echo (int)$proposal['id']; ?>" style="width:100%; text-align:left; padding:6px 10px; background:transparent; border:none; color:#dcddde; font-size:12px; cursor:pointer;">Comment</button>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Komentar di bawah proposal (status APPROVED/REJECTED tidak ditampilkan sebagai chat) -->
                                            <?php if (!empty($comments)): ?>
                                                <div style="margin-left:38px; margin-top:4px; display:flex; flex-direction:column; gap:4px;">
                                                    <?php foreach ($comments as $cm): ?>
                                                        <?php
                                                            $rawContent = isset($cm['content']) ? (string)$cm['content'] : '';
                                                            // Sembunyikan bubble khusus status
                                                            if (strpos($rawContent, '[APPROVED]') === 0 || strpos($rawContent, '[REJECTED]') === 0) {
                                                                continue;
                                                            }
                                                            // Hilangkan penanda REF:::<id>::: dari teks yang ditampilkan
                                                            $displayContent = preg_replace('/REF:::\\d+:::/', '', $rawContent);
                                                        ?>
                                                        <div style="display:flex; gap:8px; align-items:flex-start;">
                                                            <div class="avatar" style="width:22px;height:22px; font-size:11px;">
                                                                <?php if (!empty($cm['avatar']) && $cm['avatar'] !== 'default.png') { echo '<img src="assets/images/avatars/' . htmlspecialchars($cm['avatar']) . '" alt="Avatar" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">'; } else { echo strtoupper(substr($cm['username'],0,1)); } ?>
                                                            </div>
                                                            <div style="background:rgba(0,0,0,0.25); border-radius:6px; padding:4px 8px; color:#dcddde; max-width:80%; font-size:12px;">
                                                                <div style="font-size:11px; opacity:0.8; margin-bottom:2px; font-weight:600;">
                                                                    <?php echo htmlspecialchars($cm['username']); ?> • <?php echo date('M j, Y g:i A', strtotime($cm['created_at'])); ?>
                                                                </div>
                                                                <div><?php echo nl2br(htmlspecialchars($displayContent)); ?></div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div style="color:#72767d; text-align:center; padding-top:10px;">Belum ada proposal atau respon.</div>
                                <?php endif; ?>
                            </div>

                            <?php if (in_array($project['role'], ['admin','member'], true)): ?>
                            <div id="approvalCommentModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.65); align-items:center; justify-content:center; z-index:1000;">
                                <div style="background:#2f3136; border-radius:10px; border:1px solid #202225; width:460px; max-width:92%; max-height:85vh; display:flex; flex-direction:column; box-shadow:0 12px 30px rgba(0,0,0,0.5);">
                                    <div style="display:flex; align-items:center; justify-content:space-between; padding:12px 16px; border-bottom:1px solid #202225;">
                                        <div style="font-weight:600; color:#dcddde;">Komentar Proposal</div>
                                        <button type="button" id="approvalCommentClose" class="btn-secondary" style="padding:2px 8px;">✕</button>
                                    </div>
                                    <div id="approvalCommentThread" style="padding:12px 16px; overflow-y:auto; flex:1;"></div>
                                    <form id="approvalCommentForm" method="POST" action="server.php?project_id=<?php echo $project_id; ?>&view=approval" style="padding:12px 16px; border-top:1px solid #202225; display:flex; flex-direction:column; gap:8px;">
                                        <input type="hidden" name="send_message" value="1">
                                        <input type="hidden" name="channel_id" value="<?php echo $approval_channel_id; ?>">
                                        <input type="hidden" name="message_content" id="approvalCommentHidden">
                                        <textarea id="approvalCommentTextarea" placeholder="Tulis komentar untuk proposal ini..." style="width:100%; min-height:80px; resize:vertical; background:#40444b; border:1px solid #202225; border-radius:6px; color:#dcddde; padding:10px;"></textarea>
                                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:4px;">
                                            <button type="button" class="btn-secondary" id="approvalCommentCancelBtn" style="padding:6px 14px;">Batal</button>
                                            <button type="submit" class="btn-primary" id="approvalCommentSubmitBtn" style="padding:6px 14px;">Kirim</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Form Chat Singkat (komentar umum) -->
                            <form id="approvalQuickForm" method="POST" style="display:flex; gap:8px; align-items:center;" action="server.php?project_id=<?php echo $project_id; ?>&view=approval">
                                <input type="hidden" name="send_message" value="1">
                                <input type="hidden" name="channel_id" value="<?php echo $approval_channel_id; ?>">
                                <input type="text" name="message_content" id="approvalMessageInput" placeholder="Tulis komentar umum approval..." style="flex:1; background:#40444b; border:1px solid #202225; border-radius:6px; color:#dcddde; padding:10px; min-width:0;">
                            </form>

                            <?php if (in_array($project['role'], ['admin','member'], true)): ?>
                            <script>
                            document.addEventListener('DOMContentLoaded', function() {
                                const projectId = <?php echo (int)$project_id; ?>;
                                const channelId = <?php echo (int)$approval_channel_id; ?>;
                                const approvalThreadsData = (<?php echo json_encode($commentModalPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>) || {};

                                const commentModal = document.getElementById('approvalCommentModal');
                                const commentThread = document.getElementById('approvalCommentThread');
                                const commentForm = document.getElementById('approvalCommentForm');
                                const commentTextarea = document.getElementById('approvalCommentTextarea');
                                const commentHiddenInput = document.getElementById('approvalCommentHidden');
                                const commentCloseBtn = document.getElementById('approvalCommentClose');
                                const commentCancelBtn = document.getElementById('approvalCommentCancelBtn');
                                const commentSubmitBtn = document.getElementById('approvalCommentSubmitBtn');
                                const commentSubmitBtnLabel = commentSubmitBtn ? commentSubmitBtn.textContent : '';
                                let activeProposalId = null;
                                let commentSubmitLocked = false;

                                function resetApprovalCommentState() {
                                    commentSubmitLocked = false;
                                    if (commentTextarea) {
                                        commentTextarea.value = '';
                                    }
                                    if (commentHiddenInput) {
                                        commentHiddenInput.value = '';
                                    }
                                    if (commentSubmitBtn) {
                                        commentSubmitBtn.disabled = false;
                                        commentSubmitBtn.textContent = commentSubmitBtnLabel;
                                    }
                                }

                                function closeAllApprovalMenus() {
                                    document.querySelectorAll('.approval-card-menu-dropdown').forEach(function(el) {
                                        el.style.display = 'none';
                                    });
                                }

                                function createMessageBlock(entry, isProposal) {
                                    const wrapper = document.createElement('div');
                                    wrapper.style.marginBottom = '10px';
                                    wrapper.style.display = 'flex';
                                    wrapper.style.flexDirection = 'column';
                                    wrapper.style.gap = '4px';

                                    if (isProposal) {
                                        const badge = document.createElement('div');
                                        badge.style.fontSize = '11px';
                                        badge.style.fontWeight = '600';
                                        badge.style.color = '#43b581';
                                        badge.textContent = '[PROPOSAL]';
                                        wrapper.appendChild(badge);
                                    }

                                    const meta = document.createElement('div');
                                    meta.style.fontSize = '12px';
                                    meta.style.color = '#b9bbbe';
                                    meta.style.fontWeight = isProposal ? '600' : '500';
                                    const username = entry && entry.username ? entry.username : 'Unknown';
                                    const time = entry && entry.time ? ' • ' + entry.time : '';
                                    meta.textContent = username + time;

                                    const body = document.createElement('div');
                                    body.style.background = isProposal ? '#3b4048' : '#292b2f';
                                    body.style.border = '1px solid #202225';
                                    body.style.borderRadius = '6px';
                                    body.style.padding = '8px 10px';
                                    body.style.color = '#dcddde';
                                    body.style.fontSize = '13px';
                                    body.style.whiteSpace = 'pre-wrap';
                                    body.textContent = (entry && entry.content) ? entry.content : '';

                                    wrapper.appendChild(meta);
                                    wrapper.appendChild(body);
                                    return wrapper;
                                }

                                function renderApprovalThread(thread) {
                                    if (!commentThread) {
                                        return;
                                    }
                                    commentThread.innerHTML = '';
                                    if (thread && thread.proposal) {
                                        commentThread.appendChild(createMessageBlock(thread.proposal, true));
                                    }

                                    if (thread && Array.isArray(thread.comments) && thread.comments.length > 0) {
                                        const divider = document.createElement('div');
                                        divider.style.height = '1px';
                                        divider.style.background = '#202225';
                                        divider.style.margin = '10px 0';
                                        commentThread.appendChild(divider);

                                        thread.comments.forEach(function(cm) {
                                            commentThread.appendChild(createMessageBlock(cm, false));
                                        });
                                    } else {
                                        const emptyState = document.createElement('div');
                                        emptyState.style.color = '#72767d';
                                        emptyState.style.fontSize = '12px';
                                        emptyState.textContent = 'Belum ada komentar. Jadilah yang pertama.';
                                        commentThread.appendChild(emptyState);
                                    }

                                    commentThread.scrollTop = commentThread.scrollHeight;
                                }

                                function openApprovalCommentModal(pid) {
                                    if (!commentModal) {
                                        return;
                                    }
                                    resetApprovalCommentState();
                                    activeProposalId = pid;
                                    const threadData = approvalThreadsData && approvalThreadsData[pid] ? approvalThreadsData[pid] : null;
                                    renderApprovalThread(threadData);
                                    commentModal.style.display = 'flex';
                                    if (commentTextarea) {
                                        setTimeout(function() {
                                            commentTextarea.focus();
                                        }, 80);
                                    }
                                }

                                function closeApprovalCommentModal() {
                                    if (!commentModal) {
                                        return;
                                    }
                                    commentModal.style.display = 'none';
                                    activeProposalId = null;
                                    resetApprovalCommentState();
                                }

                                document.querySelectorAll('[data-approval-menu-toggle]').forEach(function(btn) {
                                    btn.addEventListener('click', function(e) {
                                        e.stopPropagation();
                                        const dropdown = this.parentElement.querySelector('.approval-card-menu-dropdown');
                                        if (!dropdown) return;
                                        const isVisible = dropdown.style.display === 'block';
                                        closeAllApprovalMenus();
                                        dropdown.style.display = isVisible ? 'none' : 'block';
                                    });
                                });

                                document.addEventListener('click', function() {
                                    closeAllApprovalMenus();
                                });

                                if (commentCloseBtn) {
                                    commentCloseBtn.addEventListener('click', function(e) {
                                        e.stopPropagation();
                                        closeApprovalCommentModal();
                                    });
                                }

                                if (commentCancelBtn) {
                                    commentCancelBtn.addEventListener('click', function(e) {
                                        e.preventDefault();
                                        closeApprovalCommentModal();
                                    });
                                }

                                if (commentModal) {
                                    commentModal.addEventListener('click', function(e) {
                                        if (e.target === commentModal) {
                                            closeApprovalCommentModal();
                                        }
                                    });
                                }

                                if (commentForm) {
                                    commentForm.addEventListener('submit', function(e) {
                                        const message = commentTextarea ? commentTextarea.value.trim() : '';
                                        if (commentSubmitLocked) {
                                            e.preventDefault();
                                            return;
                                        }
                                        if (!message || !activeProposalId) {
                                            e.preventDefault();
                                            return;
                                        }
                                        commentSubmitLocked = true;
                                        if (commentHiddenInput) {
                                            commentHiddenInput.value = 'REF:::' + activeProposalId + ':::' + message;
                                        }
                                        if (commentSubmitBtn) {
                                            commentSubmitBtn.disabled = true;
                                            commentSubmitBtn.textContent = 'Mengirim...';
                                        }
                                    });
                                }

                                document.querySelectorAll('[data-approval-action]').forEach(function(btn) {
                                    btn.addEventListener('click', function(e) {
                                        e.stopPropagation();
                                        const action = this.getAttribute('data-approval-action');
                                        const pid = this.getAttribute('data-proposal-id');
                                        if (!action || !pid) return;

                                        if (action === 'comment') {
                                            closeAllApprovalMenus();
                                            openApprovalCommentModal(pid);
                                            return;
                                        }

                                        if (action !== 'approve' && action !== 'reject') {
                                            return;
                                        }

                                        const form = document.createElement('form');
                                        form.method = 'POST';
                                        form.action = 'server.php?project_id=' + projectId + '&view=approval';

                                        const inputSend = document.createElement('input');
                                        inputSend.type = 'hidden';
                                        inputSend.name = 'send_message';
                                        inputSend.value = '1';
                                        form.appendChild(inputSend);

                                        const inputChannel = document.createElement('input');
                                        inputChannel.type = 'hidden';
                                        inputChannel.name = 'channel_id';
                                        inputChannel.value = channelId;
                                        form.appendChild(inputChannel);

                                        const inputContent = document.createElement('input');
                                        inputContent.type = 'hidden';
                                        inputContent.name = 'message_content';
                                        if (action === 'approve') {
                                            inputContent.value = '[APPROVED] REF:::' + pid + ':::';
                                        } else if (action === 'reject') {
                                            inputContent.value = '[REJECTED] REF:::' + pid + ':::';
                                        }
                                        form.appendChild(inputContent);

                                        document.body.appendChild(form);
                                        form.submit();
                                    });
                                });
                            });
                            </script>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif ($view === 'schedule'): ?>
                <div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
                    <div class="info-section">
                        <h3>Schedule</h3>
                        <?php if ($project['role'] === 'admin'): ?>
                        <form class="schedule-form" id="scheduleForm">
                            <input type="text" name="title" placeholder="Title *" required>
                            <input type="date" name="date" required>
                            <input type="color" name="color" value="#5865f2" title="Color">
                            
                            <textarea name="description" placeholder="Description"></textarea>
                            <div class="schedule-actions" style="grid-column: 1 / -1;">
                                <button type="submit" class="btn-primary">Add</button>
                            </div>
                        </form>
                        <?php endif; ?>
                        <div class="calendar-controls">
                            <div id="calendarMonthLabel"></div>
                            <div style="display:flex;gap:8px;">
                                <button class="btn-secondary" id="prevMonthBtn">Prev</button>
                                <button class="btn-secondary" id="nextMonthBtn">Next</button>
                            </div>
                        </div>
                        <div class="calendar-grid" id="calendarGrid"></div>
                        <!-- Modal for pinned event details -->
                        <div class="modal-overlay" id="eventModal">
                            <div class="modal-box">
                                <div class="modal-header">
                                    <div class="modal-title" id="eventModalTitle">Event</div>
                                    <button class="modal-close" id="eventModalClose">Close</button>
                                </div>
                                <div class="modal-content">
                                    <div style="margin-bottom:6px;"><strong>Date:</strong> <span id="eventModalDate">-</span></div>
                                    <div><strong>Description:</strong></div>
                                    <div id="eventModalDesc" style="margin-top:4px; white-space:pre-wrap;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif ($view === 'edit'): ?>
                <div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
                    <?php if ($error): ?>
                        <div class="alert error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <div class="info-section">
                        <h3>Edit Project</h3>
                        
                        <h2 style="color: #fff; margin-top: 15px;"><?php echo htmlspecialchars($project['name']); ?></h2>

                        <!-- Project Name Edit -->
                        <div class="form-group">
                            <label for="editTeamName">Project Name</label>
                            <input type="text" id="editTeamName" value="<?php echo htmlspecialchars($project['name']); ?>">
                        </div>

                        <!-- Action Buttons -->
                        <div class="form-actions">
                            <button class="btn-secondary" id="saveEditBtn">Save Changes</button>
                            <?php if ($project['role'] === 'admin'): ?>
                                <button type="button" class="btn-primary" id="deleteTeamBtn" style="background:#f04747;">Delete Project</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                
            <?php elseif ($view === 'project'): ?>
                <?php
                    // Load simple project tasks from JSON
                    $tasks = [];
                    $tasksFile = __DIR__ . '/assets/storage/' . $project_id . '/project_tasks.json';
                    if (file_exists($tasksFile)) {
                        $rawTasks = @file_get_contents($tasksFile);
                        $decodedTasks = json_decode($rawTasks, true);
                        if (is_array($decodedTasks) && isset($decodedTasks['tasks']) && is_array($decodedTasks['tasks'])) {
                            $tasks = $decodedTasks['tasks'];
                        }
                    }

                    // Sort tasks by status: default/todo, then progress, then done
                    if (!empty($tasks)) {
                        $statusOrder = [
                            ''         => 0,
                            'todo'     => 0,
                            'progress' => 1,
                            'done'     => 2,
                        ];
                        usort($tasks, function($a, $b) use ($statusOrder) {
                            $sa = isset($a['status']) ? strtolower((string)$a['status']) : '';
                            $sb = isset($b['status']) ? strtolower((string)$b['status']) : '';
                            $oa = $statusOrder[$sa] ?? 0;
                            $ob = $statusOrder[$sb] ?? 0;
                            if ($oa === $ob) {
                                $ida = isset($a['id']) ? (int)$a['id'] : 0;
                                $idb = isset($b['id']) ? (int)$b['id'] : 0;
                                return $ida <=> $idb;
                            }
                            return $oa <=> $ob;
                        });
                    }
                ?>
                <div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
                    <div class="info-section" style="margin-bottom:16px;">
                        <h3>Add Project Task</h3>

                        <?php if (!empty($error) && isset($_GET['view']) && $_GET['view'] === 'project'): ?>
                            <div class="alert error" style="margin-bottom:12px;">
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (in_array($project['role'], ['admin','member'], true)): ?>
                        <form method="POST">
                            <input type="hidden" name="add_project_task" value="1">
                            <div style="display:flex; align-items:center; gap:8px; background:#40444b; border:1px solid #202225; border-radius:9999px; padding:6px 10px;">
                                <input type="text" id="taskTitle" name="task_title" required placeholder="Add a task..." 
                                       style="flex:1; background:transparent; border:none; color:#dcddde; font-size:14px; outline:none;">
                                <button type="submit" class="btn-primary" 
                                        style="width:28px; height:28px; border-radius:50%; padding:0; display:flex; align-items:center; justify-content:center; font-size:18px; line-height:1;">
                                    +
                                </button>
                            </div>
                            <input type="hidden" name="task_description" value="">
                        </form>
                        <?php endif; ?>
                    </div>

                    <div class="info-section">
                        <h3>Project Tasks</h3>
                        <div>
                            <?php if (empty($tasks)): ?>
                                <div style="color:#72767d; text-align:center; padding:20px 0;">No tasks yet.</div>
                            <?php else: ?>
                                <ul style="list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:10px;">
                                    <?php foreach ($tasks as $task): ?>
                                        <?php
                                            $isPriority = !empty($task['priority']);
                                            $border = $isPriority ? '2px solid #faa61a' : '1px solid #202225';
                                            $extraShadow = $isPriority ? ' box-shadow:0 0 0 1px rgba(250,166,26,0.4);' : '';

                                            // Status-based background color
                                            $status = isset($task['status']) ? $task['status'] : '';
                                            if ($status === 'progress') {
                                                $bgColor = '#3b3a1a'; // kuning tua
                                            } elseif ($status === 'done') {
                                                $bgColor = '#1f3b2b'; // hijau tua
                                            } else {
                                                $bgColor = '#2f3136'; // default
                                            }

                                            $deadlineBadge = '';
                                            if (!empty($task['deadline'])) {
                                                $today = new DateTime(date('Y-m-d'));
                                                $dl = DateTime::createFromFormat('Y-m-d', $task['deadline']);
                                                if ($dl) {
                                                    $diffDays = (int)$today->diff($dl)->format('%r%a');
                                                    if ($diffDays < 0) {
                                                        $badgeColor = '#f04747'; // merah: lewat
                                                    } elseif ($diffDays <= 3) {
                                                        $badgeColor = '#fbbf24'; // kuning: dekat (<=3 hari)
                                                    } else {
                                                        $badgeColor = '#43b581'; // hijau: masih jauh
                                                    }
                                                    $formatted = $dl->format('j F Y');
                                                    $deadlineBadge = '<span style="background:' . $badgeColor . '; color:#111; border-radius:9999px; padding:2px 8px; font-size:11px; font-weight:600; white-space:nowrap;">' . htmlspecialchars($formatted, ENT_QUOTES) . '</span>';
                                                }
                                            }
                                        ?>
                                        <li style="background:<?php echo $bgColor; ?>; border:<?php echo $border; ?>; border-radius:8px; padding:10px 12px;<?php echo $extraShadow; ?>">
                                            <div style="display:flex; align-items:flex-start; gap:8px; justify-content:space-between;">
                                                <div style="flex:1; display:flex; flex-direction:column; gap:4px;">
                                                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                                        <div style="color:#fff; font-weight:600; font-size:14px;">
                                                            <?php echo htmlspecialchars($task['title']); ?>
                                                        </div>
                                                        <?php if ($deadlineBadge): ?>
                                                            <div><?php echo $deadlineBadge; ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (!empty($task['description'])): ?>
                                                        <div style="color:#b9bbbe; font-size:13px; white-space:pre-wrap;">
                                                            <?php echo nl2br(htmlspecialchars($task['description'])); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="flex-shrink:0; display:flex; align-items:flex-start;">
                                                    <button type="button"
                                                            class="btn-secondary project-task-view"
                                                            style="padding:4px 10px; font-size:12px;"
                                                            data-task-title="<?php echo htmlspecialchars($task['title'], ENT_QUOTES); ?>"
                                                            data-task-description="<?php echo htmlspecialchars($task['description'] ?? '', ENT_QUOTES); ?>"
                                                            data-task-deadline="<?php echo !empty($task['deadline']) ? htmlspecialchars($task['deadline'], ENT_QUOTES) : ''; ?>"
                                                            data-task-priority="<?php echo !empty($task['priority']) ? '1' : '0'; ?>"
                                                            data-task-status="<?php echo htmlspecialchars($status, ENT_QUOTES); ?>"
                                                            data-task-file-url="<?php echo !empty($task['file_url']) ? htmlspecialchars($task['file_url'], ENT_QUOTES) : ''; ?>"
                                                            data-task-id="<?php echo isset($task['id']) ? (int)$task['id'] : 0; ?>">
                                                        View
                                                    </button>
                                                </div>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php elseif ($view === 'storage'): ?>
                <?php 
                    $path = isset($_GET['path']) ? trim($_GET['path'], "/\\") : '';
                    if (strpos($path, '..') !== false) { $path = ''; }
                    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
                    $baseDir = __DIR__ . '/assets/storage/' . $project_id . '/';
                    $currentDir = $baseDir . ($path ? $path . '/' : '');
                    if (!is_dir($currentDir)) { @mkdir($currentDir, 0777, true); }
                    $entries = [];
                    $dirs = [];
                    $files = [];
                    foreach (scandir($currentDir) as $name) {
                        if ($name === '.' || $name === '..') continue;
                        $full = $currentDir . $name;
                        $item = ['name'=>$name, 'is_dir'=>is_dir($full)];
                        if ($q !== '' && stripos($name, $q) === false) continue;
                        if ($item['is_dir']) { $dirs[] = $item; } else { $files[] = $item; }
                    }
                    usort($dirs, function($a,$b){ return strcasecmp($a['name'], $b['name']); });
                    usort($files, function($a,$b){ return strcasecmp($a['name'], $b['name']); });
                    $entries = array_merge($dirs, $files);
                    $breadcrumbs = [];
                    $acc = '';
                    if ($path) {
                        foreach (explode('/', $path) as $seg) {
                            $acc = $acc ? ($acc . '/' . $seg) : $seg;
                            $breadcrumbs[] = ['name'=>$seg, 'path'=>$acc];
                        }
                    }
                ?>
                <div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
                    <div class="info-section">
                        <?php 
                            $storage_err = isset($_GET['err']) ? $_GET['err'] : null; 
                            if ($storage_err === 'folder_exists'): ?>
                            <div class="alert error">nama folder sudah ada, silahkan buat nama folder yang berbeda</div>
                        <?php elseif ($storage_err === 'folder_create_failed'): ?>
                            <div class="alert error">Failed to create folder. Please try again.</div>
                        <?php elseif ($storage_err === 'rename_invalid'): ?>
                            <div class="alert error">Invalid name. Please try again.</div>
                        <?php elseif ($storage_err === 'rename_missing'): ?>
                            <div class="alert error">Item not found.</div>
                        <?php elseif ($storage_err === 'rename_exists'): ?>
                            <div class="alert error">nama folder sudah ada, silahkan ganti nama folder</div>
                        <?php elseif ($storage_err === 'rename_failed'): ?>
                            <div class="alert error">Failed to rename item.</div>
                        <?php elseif ($storage_err === 'delete_missing'): ?>
                            <div class="alert error">Item not found.</div>
                        <?php elseif ($storage_err === 'delete_failed'): ?>
                            <div class="alert error">Failed to delete item.</div>
                        <?php endif; ?>
                        <script>
                            setTimeout(function(){
                                document.querySelectorAll('.info-section .alert').forEach(function(el){ el.style.display = 'none'; });
                            }, 4000);
                        </script>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; gap:12px;">
                            <div style="display:flex; align-items:center; gap:8px; color:#b9bbbe;">
                                <a href="server.php?project_id=<?php echo $project_id; ?>&view=storage" style="color:#b9bbbe; text-decoration:none;">Storage</a>
                                <?php foreach($breadcrumbs as $bc): ?>
                                    <span>/</span>
                                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=storage&path=<?php echo urlencode($bc['path']); ?>" style="color:#b9bbbe; text-decoration:none;">&nbsp;<?php echo htmlspecialchars($bc['name']); ?></a>
                                <?php endforeach; ?>
                            </div>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <form method="GET" style="margin:0;">
                                    <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
                                    <input type="hidden" name="view" value="storage">
                                    <?php if ($path): ?>
                                    <input type="hidden" name="path" value="<?php echo htmlspecialchars($path); ?>">
                                    <?php endif; ?>
                                    <input type="text" name="q" placeholder="Search" value="<?php echo htmlspecialchars($q); ?>" style="background:#2f3136; border:1px solid #202225; border-radius:6px; color:#dcddde; padding:6px 10px; width:220px;">
                                </form>
                                <?php if ($project['role'] === 'admin' || $project['role'] === 'member'): ?>
                                <div id="storageNewWrap" style="position:relative;">
                                    <button type="button" id="storageNewBtn" style="background:#fff; color:#111; border:none; border-radius:12px; padding:8px 14px; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                        <span style="font-weight:bold;">+</span> New
                                    </button>
                                    <div id="storageNewMenu" style="display:none; position:absolute; right:0; margin-top:6px; background:#2f3136; border:1px solid #202225; border-radius:8px; min-width:160px; z-index:10;">
                                        <button type="button" id="actionNewFolder" style="display:block; width:100%; text-align:left; padding:8px 10px; background:none; border:none; color:#dcddde; cursor:pointer;">New Folder</button>
                                        <button type="button" id="actionUploadFile" style="display:block; width:100%; text-align:left; padding:8px 10px; background:none; border:none; color:#dcddde; cursor:pointer;">Upload File</button>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form id="createFolderForm" method="POST" style="display:none;">
                            <input type="hidden" name="create_storage_folder" value="1">
                            <input type="hidden" name="parent_path" value="<?php echo htmlspecialchars($path); ?>">
                            <input type="hidden" name="folder_name" id="folderNameInput">
                        </form>
                        <form id="uploadFileForm" method="POST" enctype="multipart/form-data" style="display:none;">
                            <input type="hidden" name="upload_storage_file" value="1">
                            <input type="hidden" name="parent_path" value="<?php echo htmlspecialchars($path); ?>">
                            <input type="file" name="storage_file" id="storageFileInput" accept="*/*">
                        </form>

                        <div id="newFolderModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
                            <div style="background:#2f3136; border:1px solid #202225; border-radius:8px; width:420px; max-width:90%; padding:16px; box-shadow:0 10px 30px rgba(0,0,0,0.3);">
                                <h3 style="margin:0 0 10px; color:#dcddde;">New folder</h3>
                                <div style="margin-bottom:12px;">
                                    <input id="newFolderNameInput" type="text" placeholder="Folder name" style="width:100%; background:#202225; border:1px solid #2a2c30; border-radius:6px; color:#dcddde; padding:8px 10px;">
                                    <div id="newFolderError" style="display:none; color:#ff6b6b; font-size:12px; margin-top:6px;">Folder name is required</div>
                                </div>
                                <div style="display:flex; justify-content:flex-end; gap:8px;">
                                    <button type="button" id="newFolderCancelBtn" style="background:#4f545c; color:#fff; border:none; border-radius:6px; padding:8px 12px; cursor:pointer;">Cancel</button>
                                    <button type="button" id="newFolderCreateBtn" style="background:#5865f2; color:#fff; border:none; border-radius:6px; padding:8px 12px; cursor:pointer;">Create</button>
                                </div>
                            </div>
                        </div>

                        <!-- Rename Entry Modal -->
                        <div id="renameEntryModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
                            <div style="background:#2f3136; border:1px solid #202225; border-radius:8px; width:420px; max-width:90%; padding:16px; box-shadow:0 10px 30px rgba(0,0,0,0.3);">
                                <h3 style="margin:0 0 10px; color:#dcddde;">Rename</h3>
                                <form id="renameEntryForm" method="POST">
                                    <input type="hidden" name="rename_storage_entry" value="1">
                                    <input type="hidden" name="parent_path" id="renameParentPath" value="<?php echo htmlspecialchars($path); ?>">
                                    <input type="hidden" name="old_name" id="renameOldName" value="">
                                    <input type="hidden" name="is_dir" id="renameIsDir" value="0">
                                    <div style="margin-bottom:12px;">
                                        <input id="renameNewName" name="new_name" type="text" placeholder="New name" style="width:100%; background:#202225; border:1px solid #2a2c30; border-radius:6px; color:#dcddde; padding:8px 10px;" required>
                                    </div>
                                    <div style="display:flex; justify-content:flex-end; gap:8px;">
                                        <button type="button" id="renameCancelBtn" style="background:#4f545c; color:#fff; border:none; border-radius:6px; padding:8px 12px; cursor:pointer;">Cancel</button>
                                        <button type="submit" class="btn-primary" style="background:#5865f2; color:#fff; border:none; border-radius:6px; padding:8px 12px; cursor:pointer;">Save</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div style="display:block;">
                            <?php if (empty($entries)): ?>
                                <div style="padding:20px 8px; text-align:center; color:#72767d;">No items</div>
                            <?php else: foreach($entries as $it): ?>
                                <?php if ($it['is_dir']): ?>
                                    <div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-bottom:1px solid #202225; color:#dcddde; background:#2f3136;">
                                        <a href="server.php?project_id=<?php echo $project_id; ?>&view=storage&path=<?php echo urlencode($path ? ($path . '/' . $it['name']) : $it['name']); ?>" style="text-decoration:none; color:inherit; display:flex; align-items:center; gap:10px; flex:1;">
                                            <span style="font-size:18px; width:24px; text-align:center;">📁</span>
                                            <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo htmlspecialchars($it['name']); ?></span>
                                        </a>
                                        <?php if ($project['role'] === 'admin' || $project['role'] === 'member'): ?>
                                        <div class="channel-actions">
                                            <button type="button" class="channel-menu-btn" data-channel-menu="storage_<?php echo htmlspecialchars($it['name']); ?>">⋯</button>
                                            <div class="channel-menu" data-menu-for="storage_<?php echo htmlspecialchars($it['name']); ?>">
                                                <button type="button" class="storage-rename" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="1" data-parent="<?php echo htmlspecialchars($path); ?>">Rename</button>
                                                <button type="button" class="storage-delete" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="1" data-parent="<?php echo htmlspecialchars($path); ?>">Delete</button>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-bottom:1px solid #202225; color:#dcddde; background:#2f3136;">
                                        <a href="assets/storage/<?php echo $project_id; ?>/<?php echo $path ? htmlspecialchars($path) . '/' : ''; ?><?php echo htmlspecialchars($it['name']); ?>" target="_blank" style="text-decoration:none; color:inherit; display:flex; align-items:center; gap:10px; flex:1;">
                                            <span style="font-size:18px; width:24px; text-align:center;">📄</span>
                                            <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo htmlspecialchars($it['name']); ?></span>
                                        </a>
                                        <?php if ($project['role'] === 'admin' || $project['role'] === 'member'): ?>
                                        <div class="channel-actions">
                                            <button type="button" class="channel-menu-btn" data-channel-menu="storage_<?php echo htmlspecialchars($it['name']); ?>">⋯</button>
                                            <div class="channel-menu" data-menu-for="storage_<?php echo htmlspecialchars($it['name']); ?>">
                                                <button type="button" class="storage-rename" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="0" data-parent="<?php echo htmlspecialchars($path); ?>">Rename</button>
                                                <button type="button" class="storage-delete" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="0" data-parent="<?php echo htmlspecialchars($path); ?>">Delete</button>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
            
            <?php if (isset($app_state) && $app_state === 'chat'): ?>
                <div class="messages-container" id="messagesContainer" style="flex:1; overflow-y:auto; padding:16px; display:flex; flex-direction:column; gap:10px;">
                    <?php if (!empty($messages)): ?>
                        <?php foreach ($messages as $m): ?>
                            <div style="display:flex; gap:10px; align-items:flex-start;">
                                <div class="avatar" style="width:28px;height:28px;">
                                    <?php if (!empty($m['avatar']) && $m['avatar'] !== 'default.png') { echo '<img src="assets/images/avatars/' . htmlspecialchars($m['avatar']) . '" alt="Avatar" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">'; } else { echo strtoupper(substr($m['username'],0,1)); } ?>
                                </div>
                                <div style="background:#2f3136; border:1px solid #202225; border-radius:8px; padding:8px 10px; color:#dcddde; max-width:70%;">
                                    <div style="font-size:12px; opacity:0.8; margin-bottom:4px; font-weight:600;">
                                        <?php echo htmlspecialchars($m['username']); ?> • <?php echo date('M j, Y g:i A', strtotime($m['created_at'])); ?>
                                    </div>
                                    <div>
                                        <?php 
                                            $raw = $m['content'];
                                            if (strpos($raw, 'FILE:::') === 0) {
                                                $parts = explode(':::', $raw, 3);
                                                $fileUrl = $parts[1] ?? '';
                                                $text = $parts[2] ?? '';
                                                if ($fileUrl) {
                                                    $path = parse_url($fileUrl, PHP_URL_PATH);
                                                    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                                                    $isImage = in_array($ext, ['png','jpg','jpeg','gif','webp'], true);
                                                    $isDoc   = in_array($ext, ['pdf','doc','docx','xls','xlsx'], true);

                                                    if ($isImage) {
                                                        echo '<div style="margin-bottom:6px;"><img src="' . htmlspecialchars($fileUrl) . '" alt="Image" style="max-width:320px; max-height:240px; border-radius:6px; display:block;"></div>';
                                                        if ($text) {
                                                            echo '<div>' . nl2br(htmlspecialchars($text)) . '</div>';
                                                        }
                                                    } elseif ($isDoc) {
                                                        $basename = basename($path);
                                                        $linkText = $basename ?: 'Document';
                                                        echo '<div style="display:flex; flex-direction:column; gap:4px;">';
                                                        echo '<div style="font-size:13px;">' . htmlspecialchars($linkText) . '</div>';
                                                        echo '<div style="display:flex; gap:8px; flex-wrap:wrap;">';
                                                        echo '<a href="' . htmlspecialchars($fileUrl) . '" download style="background:#4f545c; color:#fff; padding:4px 8px; border-radius:4px; font-size:12px; text-decoration:none;">Download</a>';
                                                        echo '</div>';
                                                        if ($text) {
                                                            echo '<div style="margin-top:4px;">' . nl2br(htmlspecialchars($text)) . '</div>';
                                                        }
                                                        echo '</div>';
                                                    } else {
                                                        $basename = basename($path);
                                                        $linkText = $basename ?: 'Attachment';
                                                        echo '<a href="' . htmlspecialchars($fileUrl) . '" target="_blank" style="color:#5865f2;">' . htmlspecialchars($linkText) . '</a>';
                                                        if ($text) { echo ' - ' . nl2br(htmlspecialchars($text)); }
                                                    }
                                                } else {
                                                    echo nl2br(htmlspecialchars($raw));
                                                }
                                            } else {
                                                echo nl2br(htmlspecialchars($raw));
                                            }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="color:#72767d; text-align:center; padding-top:10px;">No messages yet.</div>
                    <?php endif; ?>
                </div>
                <form id="chatForm" method="POST" enctype="multipart/form-data" style="padding:12px; border-top:1px solid #202225; display:flex; gap:8px; align-items:center; background:#2f3136;">
                    <input type="hidden" name="send_message" value="1">
                    <input type="hidden" name="channel_id" value="<?php echo $current_channel_id; ?>">
                    <input type="file" id="chatAttachment" name="attachment" style="display:none;">
                    <input type="text" name="message_content" placeholder="Message #<?php echo htmlspecialchars($current_channel['name']); ?>" style="flex:1; background:#40444b; border:1px solid #202225; border-radius:6px; color:#dcddde; padding:10px; min-width:0;">
                    <span id="selectedFileChip" style="display:none; background:#40444b; border:1px solid #202225; color:#dcddde; border-radius:9999px; padding:4px 8px; font-size:12px; align-items:center; gap:6px;">
                        <span id="selectedFileName"></span>
                        <button type="button" id="removeSelectedFile" aria-label="Remove attachment" title="Remove attachment" style="background:transparent; border:none; color:#dcddde; cursor:pointer;">✕</button>
                    </span>
                    <button type="button" id="attachBtn" title="Attach file" style="background:#40444b; border:1px solid #202225; color:#dcddde; padding:8px 10px; border-radius:6px; cursor:pointer;">📎</button>
                    <button type="submit" class="btn-primary" title="Send" aria-label="Send" style="width:32px; height:28px; padding:0; display:flex; align-items:center; justify-content:center; font-size:14px;">➤</button>
                </form>

            <?php elseif ($current_channel && $current_channel['type'] === 'schedule'): ?>
                <!-- Schedule View -->
                <div class="schedule-container">
                    <div class="schedule-grid">
                        <?php if (!empty($schedules)): ?>
                            <?php foreach($schedules as $schedule): ?>
                            <div class="schedule-item">
                                <div class="schedule-header">
                                    <h3 class="schedule-title"><?php echo htmlspecialchars($schedule['title']); ?></h3>
                                    <div class="schedule-date">
                                        <?php echo date('M j, Y g:i A', strtotime($schedule['start_time'])); ?>
                                        <?php if (!empty($schedule['end_time'])): ?>
                                            - <?php echo date('M j, Y g:i A', strtotime($schedule['end_time'])); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if (!empty($schedule['description'])): ?>
                                    <div class="schedule-description"><?php echo htmlspecialchars($schedule['description']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($schedule['username'])): ?>
                                    <div class="schedule-creator">Created by: <?php echo htmlspecialchars($schedule['username']); ?></div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; color: #72767d; padding: 40px;">
                                <h3>No schedules yet</h3>
                                <p>Create the first schedule for your team!</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
            <?php else: ?>
                <!-- Welcome Screen -->
                <div class="messages-container">
                    <div class="welcome-message">
                        <h3>Welcome to <?php echo htmlspecialchars($project['name']); ?>! 🎉</h3>
                        <p>Select a channel from the sidebar to get started.</p>
                    </div>
                </div>
            <?php endif; ?>
            <?php endif; // end show_info ?>
        </div>
    </div>

    <!-- Project Task View Modal -->
    <div id="projectTaskModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:1000; align-items:center; justify-content:center;">
        <div style="background:#2f3136; border:1px solid #202225; border-radius:10px; width:min(520px, 92vw); max-height:80vh; overflow:auto; padding:16px; color:#dcddde;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h3 id="ptTitleDisplay" style="margin:0;">Task</h3>
                <button id="ptCloseBtn" class="btn-secondary" type="button">Close</button>
            </div>
            <form id="projectTaskViewForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_project_task" value="1">
                <input type="hidden" name="task_id" id="ptTaskIdInput" value="">
                <div class="form-group">
                    <label for="ptTitleInput">Title</label>
                    <input type="text" id="ptTitleInput" name="task_title" style="width:100%; padding:8px; background:#40444b; border:1px solid #202225; border-radius:4px; color:#dcddde;" <?php echo $project['role'] === 'member' ? 'readonly' : ''; ?>>
                </div>
                <div class="form-group">
                    <label for="ptDescriptionInput">Description</label>
                    <textarea id="ptDescriptionInput" name="task_description" style="width:100%; min-height:80px; background:#40444b; border:1px solid #202225; border-radius:4px; color:#dcddde; padding:8px;" <?php echo $project['role'] === 'member' ? 'readonly' : ''; ?>></textarea>
                </div>
                <div class="form-group">
                    <label for="ptDeadlineInput">Deadline</label>
                    <input type="date" id="ptDeadlineInput" name="task_deadline" style="width:100%; padding:8px; background:#40444b; border:1px solid #202225; border-radius:4px; color:#dcddde;" <?php echo $project['role'] === 'member' ? 'readonly' : ''; ?>>
                </div>
                <div class="form-group">
                    <label for="ptStatusInput">Status</label>
                    <select id="ptStatusInput" name="task_status" style="width:100%; padding:8px; background:#40444b; border:1px solid #202225; border-radius:4px; color:#dcddde;">
                        <option value="">Default</option>
                        <option value="progress">In Progress</option>
                        <option value="done">Done</option>
                    </select>
                </div>
                <div class="form-group" style="display:flex; align-items:center; gap:6px;">
                    <label style="display:flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" id="ptPriorityInput" name="task_priority" value="1" style="margin:0;" <?php echo $project['role'] === 'member' ? 'disabled' : ''; ?>>
                        <span>Priority</span>
                    </label>
                </div>
                <div class="form-actions" style="justify-content:flex-end;">
                    <button type="submit" class="btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Channel Rename Modal -->
    <div id="channelRenameModal" class="modal">
        <div class="modal-content" style="max-width: 420px;">
            <span class="close" id="closeChannelRename">&times;</span>
            <h3>Rename Channel</h3>
            <form id="channelRenameForm" method="POST">
                <input type="hidden" name="rename_channel" value="1">
                <input type="hidden" name="channel_id" id="renameChannelId" value="">
                <div class="form-group">
                    <label for="renameChannelName">New Name</label>
                    <input type="text" id="renameChannelName" name="new_name" required placeholder="Enter new channel name">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelChannelRenameBtn">Cancel</button>
                    <button type="submit" class="btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Channel Modal - Chat -->
    <div id="channelChatModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Create Chat Channel</h3>
            <form method="POST" id="channelChatForm">
                <input type="hidden" name="create_channel_chat" value="1">
                <div class="form-group">
                    <label for="channelChatName">Channel Name</label>
                    <input type="text" id="channelChatName" name="channel_name" required placeholder="Enter channel name">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelChannelChatBtn">Cancel</button>
                    <button type="submit" class="btn-primary">Create Chat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Channel Modal - Project -->
    <div id="channelProjectModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Create Project Channel</h3>
            <form method="POST" id="channelProjectForm">
                <input type="hidden" name="create_channel_project" value="1">
                <div class="form-group">
                    <label for="channelProjectName">Channel Name</label>
                    <input type="text" id="channelProjectName" name="channel_name" required placeholder="Enter channel name">
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelChannelProjectBtn">Cancel</button>
                    <button type="submit" class="btn-primary">Create Project</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Members Management Modal -->
    <div id="membersModal" class="members-modal">
        <div class="members-modal-content">
            <span class="close" id="closeMembersBtn">&times;</span>
            <h3>Project Members - <?php echo htmlspecialchars($project['name']); ?></h3>
            
            <div class="members-info">
                <p style="color: #b9bbbe; margin-bottom: 20px;">
                    Total Members: <?php echo count($project_members); ?>
                </p>
            </div>
            
            <div class="members-list-modal">
                <?php
                $all_users = [];
                try {
                    $stmtAll = $pdo->prepare("SELECT id, username, email, avatar FROM users ORDER BY username");
                    $stmtAll->execute();
                    $all_users = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $all_users = [];
                }

                // Build a set of existing project member IDs for pre-checking checkboxes
                $existingMemberIds = [];
                if (!empty($project_members)) {
                    foreach ($project_members as $pm) {
                        if (isset($pm['id'])) {
                            $existingMemberIds[] = (int)$pm['id'];
                        }
                    }
                }
                ?>
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr>
                            <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid #202225; width:40px;">Select</th>
                            <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid #202225;">Profile</th>
                            <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid #202225;">Username</th>
                            <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid #202225;">Email</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($all_users)): ?>
                            <?php foreach($all_users as $u): ?>
                            <tr data-user-id="<?php echo $u['id']; ?>">
                                <td style="padding:8px; border-bottom:1px solid #202225;">
                                    <?php $isMember = in_array((int)$u['id'], $existingMemberIds, true); ?>
                                    <input type="checkbox" value="<?php echo $u['id']; ?>" <?php echo $isMember ? 'checked' : ''; ?>>
                                </td>
                                <td style="padding:8px; border-bottom:1px solid #202225;">
                                    <div class="avatar" style="width:24px; height:24px; border-radius:50%; background:#7289da; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:600; color:#fff;">
                                        <?php 
                                        if (!empty($u['avatar']) && $u['avatar'] !== 'default.png') {
                                            echo '<img src="assets/images/avatars/' . htmlspecialchars($u['avatar']) . '" alt="Avatar" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">';
                                        } else {
                                            echo strtoupper(substr($u['username'], 0, 1));
                                        }
                                        ?>
                                    </div>
                                </td>
                                <td style="padding:8px; border-bottom:1px solid #202225; color:#dcddde;">
                                    <?php echo htmlspecialchars($u['username']); ?>
                                </td>
                                <td style="padding:8px; border-bottom:1px solid #202225; color:#b9bbbe; font-size:12px;">
                                    <?php echo htmlspecialchars($u['email']); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="padding:10px; text-align:center; color:#72767d;">No users found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($project['role'] === 'admin'): ?>
            <div class="form-actions" style="margin-top:16px; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn-secondary" id="cancelMembersSelectBtn">Batal</button>
                <button type="button" class="btn-primary" id="saveSelectedMembersBtn">Simpan</button>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <?php require_once __DIR__ . '/includes/modals.php'; ?>
    <script>
        const PROJECT_ID = <?php echo $project_id; ?>;
        const USER_ID = <?php echo $user_id; ?>;
        const SCHEDULES_DATA = <?php echo json_encode($schedules ?? []); ?>;
        window.schedulesData = SCHEDULES_DATA;
    </script>
    <script src="assets/js/server_main.js"></script>
</body>
</html>