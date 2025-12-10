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
                                <select class="role-select" data-user-id="<?php echo $member['id']; ?>" data-current-role="<?php echo htmlspecialchars($member['role']); ?>">
                                    <option value="member" <?php echo $member['role'] === 'member' ? 'selected' : ''; ?>>Member</option>
                                    <option value="admin" <?php echo $member['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            <?php else: ?>
                                <span class="role-badge role-<?php echo $member['role']; ?>"><?php echo ucfirst($member['role']); ?></span>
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

