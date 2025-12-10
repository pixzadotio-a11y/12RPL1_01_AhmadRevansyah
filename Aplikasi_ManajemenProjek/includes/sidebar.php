
<div class="channels-sidebar">
    <div class="server-header">
        <h3><?php echo htmlspecialchars($project['name']); ?></h3>
        <div class="role"><?php echo ucfirst($project['role']); ?></div>
    </div>
    <div class="channels-list">
        <div class="category">
            <h4>INFORMATION</h4>
            <ul class="info-list">
                <li class="channel <?php echo (isset($_GET['view']) && $_GET['view']==='dashboard') ? 'active' : ''; ?>">
                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=dashboard" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                        <span>📊 Dashboard</span>
                    </a>
                </li>
                <li class="channel <?php echo (isset($_GET['view']) && $_GET['view']==='members') ? 'active' : ''; ?>">
                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=members" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                        <span>👥 Members</span>
                    </a>
                </li>
                <li class="channel <?php echo (isset($_GET['view']) && $_GET['view']==='schedule') ? 'active' : ''; ?>">
                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=schedule" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                        <span>📅 Schedule</span>
                    </a>
                </li>
                <li class="channel <?php echo (isset($_GET['view']) && $_GET['view']==='edit') ? 'active' : ''; ?>">
                    <?php if ($project['role'] === 'admin'): ?>
                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=edit" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                        <span>✏️ Edit</span>
                    </a>
                    <?php else: ?>
                    <div style="opacity:0.6; display:flex; width:100%; cursor:not-allowed;" title="Locked for members">
                        <span>🔒 Edit</span>
                    </div>
                    <?php endif; ?>
                </li>
                <li class="channel <?php echo (isset($_GET['view']) && $_GET['view']==='storage') ? 'active' : ''; ?>">
                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=storage" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                        <span>🗂️ Storage</span>
                    </a>
                </li>
                <li class="channel <?php echo (isset($_GET['view']) && $_GET['view']==='project') ? 'active' : ''; ?>">
                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=project" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                        <span>📁 Project</span>
                    </a>
                </li>
                <li class="channel <?php echo (isset($_GET['view']) && $_GET['view']==='approval') ? 'active' : ''; ?>">
                    <a href="server.php?project_id=<?php echo $project_id; ?>&view=approval" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                        <span>✅ Approval</span>
                    </a>
                </li>
            </ul>
        </div>
        <div class="category">
            <h4>TEXT CHANNELS</h4>
            <ul>
                <?php foreach($channels as $channel): ?>
                    <?php if ($channel['type'] === 'text' && strtolower(trim($channel['name'])) !== 'approval'): ?>
                    <li class="channel <?php echo $channel['id'] == $current_channel_id ? 'active' : ''; ?>" data-channel="<?php echo $channel['id']; ?>" data-mode="chat">
                        <div class="channel-left">
                            <span>#</span>
                            <?php echo htmlspecialchars($channel['name']); ?>
                        </div>
                        <?php if ($project['role'] === 'admin'): ?>
                        <div class="channel-actions">
                            <button type="button" class="channel-menu-btn" data-channel-menu="<?php echo $channel['id']; ?>">⋯</button>
                            <div class="channel-menu" data-menu-for="<?php echo $channel['id']; ?>">
                                <button type="button" class="channel-rename" data-action-channel="<?php echo $channel['id']; ?>">Rename</button>
                                <button type="button" class="channel-delete" data-action-channel="<?php echo $channel['id']; ?>">Delete</button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php if ($project['role'] === 'admin'): ?>
            <div class="add-channel" id="addChannelBtn">
                <span>+</span>
                Create Chat
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>



