<?php

?>
<div class="information-container" style="max-height: calc(100vh - 120px); overflow-y: auto;">
    <?php if ($error): ?>
        <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert success" style="padding:12px; background:#43b581; color:#fff; border-radius:4px; margin-bottom:16px;"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <div class="info-section" style="background:#2f3136; border-radius:8px; padding:20px;">
        <h3 style="color:#dcddde; margin-bottom:20px;">Edit Project</h3>
        
        <h2 style="color: #fff; margin-top: 15px; margin-bottom:20px;"><?php echo htmlspecialchars($project['name']); ?></h2>

        <!-- Project Name Edit -->
        <div class="form-group" style="margin-bottom:20px;">
            <label for="editTeamName" style="display:block; margin-bottom:8px; color:#b9bbbe; font-size:12px; font-weight:600; text-transform:uppercase;">Project Name</label>
            <input type="text" id="editTeamName" value="<?php echo htmlspecialchars($project['name']); ?>" style="width:100%; padding:12px; background:#40444b; border:1px solid #202225; border-radius:3px; color:#dcddde; font-size:16px;">
        </div>

        <!-- Action Buttons -->
        <div class="form-actions" style="display:flex; gap:10px; justify-content:flex-end; margin-top:30px;">
            <button class="btn-secondary" id="saveEditBtn" style="background:#4f545c; border:none; border-radius:3px; color:#fff; padding:12px 24px; font-size:14px; cursor:pointer;">Save Changes</button>
            <?php if ($project['role'] === 'admin'): ?>
                <button type="button" class="btn-primary" id="deleteTeamBtn" style="background:#f04747; border:none; border-radius:3px; color:#fff; padding:12px 24px; font-size:14px; cursor:pointer;">Delete Project</button>
            <?php endif; ?>
        </div>
    </div>
</div>


