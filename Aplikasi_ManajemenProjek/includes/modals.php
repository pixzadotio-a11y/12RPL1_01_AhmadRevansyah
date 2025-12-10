
<div id="projectTaskModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:1000; align-items:center; justify-content:center;">
    <div style="background:#2f3136; border:1px solid
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <h3 id="ptTitleDisplay" style="margin:0;">Task</h3>
            <button id="ptCloseBtn" class="btn-secondary" type="button">Close</button>
        </div>
        <form id="projectTaskViewForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="update_project_task" value="1">
            <input type="hidden" name="task_id" id="ptTaskIdInput" value="">
            <div class="form-group">
                <label for="ptTitleInput">Title</label>
                <input type="text" id="ptTitleInput" name="task_title" style="width:100%; padding:8px; background:#40444b; border:1px solid
            </div>
            <div class="form-group">
                <label for="ptDescriptionInput">Description</label>
                <textarea id="ptDescriptionInput" name="task_description" style="width:100%; min-height:80px; background:#40444b; border:1px solid
            </div>
            <div class="form-group">
                <label for="ptDeadlineInput">Deadline</label>
                <input type="date" id="ptDeadlineInput" name="task_deadline" style="width:100%; padding:8px; background:#40444b; border:1px solid
            </div>
            <div class="form-group">
                <label for="ptStatusInput">Status</label>
                <select id="ptStatusInput" name="task_status" style="width:100%; padding:8px; background:#40444b; border:1px solid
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


<div id="teamModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3>Create New Project</h3>
        <form id="teamForm">
            <div class="form-group">
                <label for="teamName">Project Name *</label>
                <input type="text" id="teamName" name="teamName" required placeholder="Enter project name">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" id="cancelTeamBtn">Cancel</button>
                <button type="submit" class="btn-primary">Create Project</button>
            </div>
        </form>
    </div>
</div>


<div id="membersModal" class="members-modal">
    <div class="members-modal-content">
        <span class="close" id="closeMembersBtn">&times;</span>
        <h3>Project Members - <?php echo htmlspecialchars($project['name']); ?></h3>
        <div class="members-info">
            <p style="color:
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
                        <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid
                        <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid
                        <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid
                        <th style="padding:8px; text-align:left; color:#b9bbbe; border-bottom:1px solid
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_users)): ?>
                        <?php foreach($all_users as $u): ?>
                        <tr data-user-id="<?php echo $u['id']; ?>">
                            <td style="padding:8px; border-bottom:1px solid
                                <?php $isMember = in_array((int)$u['id'], $existingMemberIds, true); ?>
                                <input type="checkbox" value="<?php echo $u['id']; ?>" <?php echo $isMember ? 'checked' : ''; ?>>
                            </td>
                            <td style="padding:8px; border-bottom:1px solid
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
                            <td style="padding:8px; border-bottom:1px solid
                            <td style="padding:8px; border-bottom:1px solid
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



