<?php

try {
    logActivity($pdo, $user_id, 'view_dashboard', "Viewed activity dashboard for project: {$project['name']}", $project_id, 'server.php?view=dashboard');
} catch (Exception $e) {}

$activities = [];
$activity_limit = 100;
try {
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
    if ($tableCheck->rowCount() > 0) {
        $stmt = $pdo->prepare("SELECT al.*, u.username, u.avatar, p.name as project_name FROM activity_logs al LEFT JOIN users u ON al.user_id = u.id LEFT JOIN projects p ON al.project_id = p.id WHERE al.project_id = ? OR al.project_id IS NULL ORDER BY al.created_at DESC LIMIT ?");
        $stmt->execute([$project_id, $activity_limit]);
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    $activities = [];
}

$stats = ['total' => 0, 'today' => 0, 'by_type' => []];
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
} catch (PDOException $e) {}
?>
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
                <p style="font-size:11px; margin-top:12px; color:#faa61a;">⚠️ Please run the migration first!</p>
                <a href="migrate_activity_logs_web.php" style="display:inline-block; margin-top:12px; padding:10px 20px; background:#7289da; color:#fff; text-decoration:none; border-radius:4px; font-size:14px; font-weight:600;">Run Migration Now →</a>
                <p style="font-size:11px; margin-top:8px; color:#72767d;">Or manually run: <code style="background:#2f3136; padding:4px 8px; border-radius:4px;">databse/activity_logs_migration.sql</code></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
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
                                <div style="color:#b9bbbe; font-size:13px; margin-bottom:4px;"><?php echo htmlspecialchars($activity['action_description']); ?></div>
                                <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                    <span style="background:#36393f; color:#7289da; padding:2px 8px; border-radius:4px; font-size:11px; font-weight:600;"><?php echo htmlspecialchars($activity['action_type']); ?></span>
                                    <?php if (!empty($activity['project_name'])): ?>
                                    <span style="color:#72767d; font-size:11px;">in <?php echo htmlspecialchars($activity['project_name']); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($activity['page_url'])): ?>
                                    <span style="color:#72767d; font-size:11px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:200px;" title="<?php echo htmlspecialchars($activity['page_url']); ?>"><?php echo htmlspecialchars(basename($activity['page_url'])); ?></span>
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


