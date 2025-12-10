<?php

$path = isset($_GET['path']) ? trim($_GET['path'], "/\\") : '';
if (strpos($path, '..') !== false) { $path = ''; }
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$baseDir = __DIR__ . '/../../assets/storage/' . $project_id . '/';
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
    <div class="info-section" style="background:#2f3136; border-radius:8px; padding:20px;">
        <?php 
            $storage_err = isset($_GET['err']) ? $_GET['err'] : null; 
            if ($storage_err === 'folder_exists'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">nama folder sudah ada, silahkan buat nama folder yang berbeda</div>
        <?php elseif ($storage_err === 'folder_create_failed'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">Failed to create folder. Please try again.</div>
        <?php elseif ($storage_err === 'rename_invalid'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">Invalid name. Please try again.</div>
        <?php elseif ($storage_err === 'rename_missing'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">Item not found.</div>
        <?php elseif ($storage_err === 'rename_exists'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">nama folder sudah ada, silahkan ganti nama folder</div>
        <?php elseif ($storage_err === 'rename_failed'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">Failed to rename item.</div>
        <?php elseif ($storage_err === 'delete_missing'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">Item not found.</div>
        <?php elseif ($storage_err === 'delete_failed'): ?>
            <div class="alert error" style="padding:12px; background:#f04747; color:#fff; border-radius:4px; margin-bottom:16px;">Failed to delete item.</div>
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
                    <button type="button" id="storageNewBtn" style="background:#fff; color:#111; border:none; border-radius:12px; padding:8px 14px; cursor:pointer; display:flex; align-items:center; gap:6px; font-weight:600;">
                        <span style="font-weight:bold;">+</span> New
                    </button>
                    <div id="storageNewMenu" style="display:none; position:absolute; right:0; margin-top:6px; background:#2f3136; border:1px solid #202225; border-radius:8px; min-width:160px; z-index:10; box-shadow:0 4px 12px rgba(0,0,0,0.3);">
                        <button type="button" id="actionNewFolder" style="display:block; width:100%; text-align:left; padding:8px 10px; background:none; border:none; color:#dcddde; cursor:pointer; transition:background 0.2s;" onmouseover="this.style.background='#36393f'" onmouseout="this.style.background='transparent'">New Folder</button>
                        <button type="button" id="actionUploadFile" style="display:block; width:100%; text-align:left; padding:8px 10px; background:none; border:none; color:#dcddde; cursor:pointer; transition:background 0.2s;" onmouseover="this.style.background='#36393f'" onmouseout="this.style.background='transparent'">Upload File</button>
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
                    <div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-bottom:1px solid #202225; color:#dcddde; background:#2f3136; border-radius:4px; margin-bottom:4px;">
                        <a href="server.php?project_id=<?php echo $project_id; ?>&view=storage&path=<?php echo urlencode($path ? ($path . '/' . $it['name']) : $it['name']); ?>" style="text-decoration:none; color:inherit; display:flex; align-items:center; gap:10px; flex:1;">
                            <span style="font-size:18px; width:24px; text-align:center;">📁</span>
                            <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo htmlspecialchars($it['name']); ?></span>
                        </a>
                        <?php if ($project['role'] === 'admin' || $project['role'] === 'member'): ?>
                        <div class="channel-actions" style="position:relative;">
                            <button type="button" class="channel-menu-btn" data-channel-menu="storage_<?php echo htmlspecialchars($it['name']); ?>" style="background:transparent; border:none; color:#dcddde; cursor:pointer; padding:4px 8px; border-radius:4px; font-size:18px; line-height:1;">⋯</button>
                            <div class="channel-menu" data-menu-for="storage_<?php echo htmlspecialchars($it['name']); ?>" style="display:none; position:absolute; right:0; top:100%; margin-top:4px; background:#2f3136; border:1px solid #202225; border-radius:6px; min-width:120px; z-index:50; box-shadow:0 4px 12px rgba(0,0,0,0.3);">
                                <button type="button" class="storage-rename" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="1" data-parent="<?php echo htmlspecialchars($path); ?>" style="display:block; width:100%; text-align:left; padding:6px 10px; background:transparent; border:none; color:#dcddde; cursor:pointer; font-size:13px; transition:background 0.2s;" onmouseover="this.style.background='#36393f'" onmouseout="this.style.background='transparent'">Rename</button>
                                <button type="button" class="storage-delete" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="1" data-parent="<?php echo htmlspecialchars($path); ?>" style="display:block; width:100%; text-align:left; padding:6px 10px; background:transparent; border:none; color:#dcddde; cursor:pointer; font-size:13px; transition:background 0.2s;" onmouseover="this.style.background='#36393f'" onmouseout="this.style.background='transparent'">Delete</button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-bottom:1px solid #202225; color:#dcddde; background:#2f3136; border-radius:4px; margin-bottom:4px;">
                        <a href="assets/storage/<?php echo $project_id; ?>/<?php echo $path ? htmlspecialchars($path) . '/' : ''; ?><?php echo htmlspecialchars($it['name']); ?>" target="_blank" style="text-decoration:none; color:inherit; display:flex; align-items:center; gap:10px; flex:1;">
                            <span style="font-size:18px; width:24px; text-align:center;">📄</span>
                            <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo htmlspecialchars($it['name']); ?></span>
                        </a>
                        <?php if ($project['role'] === 'admin' || $project['role'] === 'member'): ?>
                        <div class="channel-actions" style="position:relative;">
                            <button type="button" class="channel-menu-btn" data-channel-menu="storage_<?php echo htmlspecialchars($it['name']); ?>" style="background:transparent; border:none; color:#dcddde; cursor:pointer; padding:4px 8px; border-radius:4px; font-size:18px; line-height:1;">⋯</button>
                            <div class="channel-menu" data-menu-for="storage_<?php echo htmlspecialchars($it['name']); ?>" style="display:none; position:absolute; right:0; top:100%; margin-top:4px; background:#2f3136; border:1px solid #202225; border-radius:6px; min-width:120px; z-index:50; box-shadow:0 4px 12px rgba(0,0,0,0.3);">
                                <button type="button" class="storage-rename" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="0" data-parent="<?php echo htmlspecialchars($path); ?>" style="display:block; width:100%; text-align:left; padding:6px 10px; background:transparent; border:none; color:#dcddde; cursor:pointer; font-size:13px; transition:background 0.2s;" onmouseover="this.style.background='#36393f'" onmouseout="this.style.background='transparent'">Rename</button>
                                <button type="button" class="storage-delete" data-name="<?php echo htmlspecialchars($it['name']); ?>" data-isdir="0" data-parent="<?php echo htmlspecialchars($path); ?>" style="display:block; width:100%; text-align:left; padding:6px 10px; background:transparent; border:none; color:#dcddde; cursor:pointer; font-size:13px; transition:background 0.2s;" onmouseover="this.style.background='#36393f'" onmouseout="this.style.background='transparent'">Delete</button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>


