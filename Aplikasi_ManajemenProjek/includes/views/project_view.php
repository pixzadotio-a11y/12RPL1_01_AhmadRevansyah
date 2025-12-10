<?php

$tasks = [];
$tasksFile = __DIR__ . '/../../assets/storage/' . $project_id . '/project_tasks.json';
if (file_exists($tasksFile)) {
    $rawTasks = @file_get_contents($tasksFile);
    $decodedTasks = json_decode($rawTasks, true);
    if (is_array($decodedTasks) && isset($decodedTasks['tasks']) && is_array($decodedTasks['tasks'])) {
        $tasks = $decodedTasks['tasks'];
    }
}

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
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:12px;">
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
                        style="width:28px; height:28px; border-radius:50%; padding:0; display:flex; align-items:center; justify-content:center; font-size:18px; line-height:1; background:#7289da; border:none; color:#fff; cursor:pointer;">
                    +
                </button>
            </div>
            <input type="hidden" name="task_description" value="">
        </form>
        <?php endif; ?>
    </div>

    <div class="info-section" style="background:#2f3136; border-radius:8px; padding:20px;">
        <h3 style="color:#dcddde; margin-bottom:16px;">Project Tasks</h3>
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

                            $status = isset($task['status']) ? $task['status'] : '';
                            if ($status === 'progress') {
                                $bgColor = '#3b3a1a'; 
                            } elseif ($status === 'done') {
                                $bgColor = '#1f3b2b'; 
                            } else {
                                $bgColor = '#2f3136'; 
                            }

                            $deadlineBadge = '';
                            if (!empty($task['deadline'])) {
                                $today = new DateTime(date('Y-m-d'));
                                $dl = DateTime::createFromFormat('Y-m-d', $task['deadline']);
                                if ($dl) {
                                    $diffDays = (int)$today->diff($dl)->format('%r%a');
                                    if ($diffDays < 0) {
                                        $badgeColor = '#f04747'; 
                                    } elseif ($diffDays <= 3) {
                                        $badgeColor = '#fbbf24'; 
                                    } else {
                                        $badgeColor = '#43b581'; 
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
                                            style="padding:4px 10px; font-size:12px; background:#4f545c; border:none; border-radius:3px; color:#fff; cursor:pointer;"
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


