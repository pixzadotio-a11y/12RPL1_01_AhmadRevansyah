<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();


$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

try {
    $stmt = $pdo->prepare("SELECT u.*, CASE WHEN u.is_admin = 1 THEN 'admin' ELSE 'member' END AS role_name FROM users u WHERE u.id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit();
    }


    $user['is_admin'] = !empty($user['is_admin']) ? 1 : 0;


    if ($user['is_admin']) {

        $stmt = $pdo->query("SELECT p.* FROM projects p ORDER BY p.name");
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {

        $stmt = $pdo->prepare(
            "SELECT DISTINCT p.*
             FROM projects p
             LEFT JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
             WHERE p.created_by = ? OR pm.user_id IS NOT NULL
             ORDER BY p.name"
        );
        $stmt->execute([$user_id, $user_id]);
        $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

$view = isset($_GET['view']) ? $_GET['view'] : 'members';

$chat_link = 'server.php';
if (!empty($projects)) {
    $firstPid = $projects[0]['id'];
    $chat_link = 'server.php?project_id=' . $firstPid . '&view=members';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Project Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="dashboard-body">
    <div class="app-container">
        <!-- Server Sidebar -->
        <div class="server-sidebar">
            <div class="server-list">
                <div class="server-item active" data-tooltip="Home">
                    <a href="dashboard.php" class="server-link" style="color: inherit; text-decoration: none; display: flex; align-items: center; justify-content: center; width: 100%; height: 100%;">
                        🏠
                    </a>
                </div>
                
                <?php if (!empty($projects)): ?>
                    <?php foreach($projects as $project): ?>
                    <div class="server-item <?php echo ($user['is_admin'] && empty($project['role'])) ? 'admin-view' : ''; ?>" 
                         data-tooltip="<?php echo htmlspecialchars($project['name']); ?><?php echo ($user['is_admin'] && empty($project['role'])) ? ' (Admin View)' : ''; ?>">
                        <a href="server.php?project_id=<?php echo $project['id']; ?>&view=members" 
                           class="server-link"
                           style="color: inherit; text-decoration: none; display: flex; align-items: center; justify-content: center; width: 100%; height: 100%;">
                            <?php echo strtoupper(substr($project['name'], 0, 2)); ?>
                            <?php if ($user['is_admin'] && empty($project['role'])): ?>
                                <span style="font-size: 8px; position: absolute; bottom: 2px; right: 2px;">👁️</span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <?php if ($user['is_admin']): ?>
                <div class="server-item add-server" data-tooltip="Create Project" id="addTeamBtn">
                    <span>+</span>
                </div>
                <?php endif; ?>
            </div>

            <!-- Profile & Logout Navigation removed as requested -->
        </div>

        <!-- Channels Sidebar -->
        <div class="channels-sidebar">
            <div class="sidebar-header">
                <h3>Project Management</h3>
                <?php if ($user['is_admin']): ?>
                    <span style="color:
                <?php endif; ?>
            </div>
            
            <div class="channels-list">
                <div class="category">
                    <h4>INFORMATION</h4>
                    <ul>
                        <li class="channel <?php echo ($view==='members') ? 'active' : ''; ?>">
                            <a href="dashboard.php?view=members" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                                <span>👥 Members</span>
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="category">
                    <h4>TEXT CHANNELS</h4>
                    <ul>
                        <li class="channel">
                            <a href="<?php echo $chat_link; ?>" style="color: inherit; text-decoration: none; display: flex; width: 100%;">
                                <span># General</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <?php if ($view === 'members'): ?>
                <div class="content-header">
                    <h2>Project Management</h2>
                    <div class="header-user-panel">
                        <a class="user-info" href="profile.php" style="cursor: pointer; text-decoration: none;">
                            <div class="avatar">
                                <?php 
                                if (!empty($user['avatar']) && $user['avatar'] !== 'default.png') {
                                    echo '<img src="assets/images/avatars/' . htmlspecialchars($user['avatar']) . '" alt="Avatar" style="width: 100%; height: 100%; border-radius: 50%;">';
                                } else {
                                    echo strtoupper(substr($user['username'], 0, 1));
                                }
                                ?>
                            </div>
                            <div class="user-details">
                                <span class="username"><?php echo htmlspecialchars($user['username']); ?></span>
                                <span class="status"><?php echo $user['is_admin'] ? 'Admin' : 'Online'; ?></span>
                            </div>
                        </a>
                        <a href="logout.php" class="logout-btn" title="Logout">Logout</a>
                    </div>
                </div>

                <!-- Members Content -->
                <div class="members-page-content">
                    <div class="page-header">
                        <h3>Team Members</h3>
                        <p>All registered members in the system</p>
                    </div>
                    
                    <div class="members-table-container">
                                <!-- Action column removed: no direct private chat from dashboard -->
                            <input type="text" id="memberSearch" placeholder="Search username..." style="width: 100%; padding: 10px; background:
                        </div>
                        <table class="members-table">
                            <thead>
                                <tr>
                                    <th>Profile</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Joined Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                try {
                                    $stmt = $pdo->prepare("SELECT u.*, CASE WHEN u.is_admin = 1 THEN 'admin' ELSE 'member' END AS role_name FROM users u ORDER BY CASE WHEN u.is_admin = 1 THEN 0 ELSE 1 END, u.created_at DESC");
                                    $stmt->execute();
                                    $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach($all_users as $member):
                                ?>
                                <tr>
                                    <td>
                                        <div class="member-avatar">
                                            <?php 
                                            if (!empty($member['avatar']) && $member['avatar'] !== 'default.png') {
                                                echo '<img src="assets/images/avatars/' . htmlspecialchars($member['avatar']) . '" alt="Avatar">';
                                            } else {
                                                echo strtoupper(substr($member['username'], 0, 1));
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td class="username-cell">
                                        <strong><?php echo htmlspecialchars($member['username']); ?></strong>
                                        <?php if ($member['id'] == $user_id): ?><span class="you-badge">You</span><?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($member['email']); ?></td>
                                    <td>
                                        <?php if (isset($member['role_name']) && $member['role_name'] === 'admin'): ?>
                                            <span class="role-badge role-admin" title="Global role cannot be changed here">Admin</span>
                                        <?php elseif (isset($member['role_name']) && $member['role_name'] === 'member'): ?>
                                            <span class="role-badge role-member" title="Global role cannot be changed here">Member</span>
                                        <?php else: ?>
                                            <span class="role-badge role-member" title="Global role cannot be changed here">Member</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($member['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php } catch(PDOException $e) { ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color:
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="members-page-content" style="display:flex; align-items:center; justify-content:center;">
                    <div style="color:#72767d;">Select a section from the left to begin.</div>
                </div>
            <?php endif; ?>
        </div>

    <?php if ($user['is_admin']): ?>
    <!-- Create Project Modal -->
    <div id="projectModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Create New Project</h3>
            <form id="projectForm">
                <div class="form-group">
                    <label for="projectName">Project Name *</label>
                    <input type="text" id="projectName" name="projectName" required placeholder="Enter project name">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelProjectBtn">Cancel</button>
                    <button type="submit" class="btn-primary">Create Project</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <style>
        
        .user-navigation {
            margin-top: auto;
            padding: 12px 0;
            border-top: 1px solid
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .nav-item {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background:
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            margin: 0 auto;
            position: relative;
        }

        .nav-item:hover {
            background:
            border-radius: 16px;
        }

        .nav-item.active {
            background:
            border-radius: 16px;
        }

        
        .server-item.admin-view {
            border: 2px solid
        }

        .server-item.admin-view .server-link {
            opacity: 0.8;
        }

        .server-item.admin-view:hover {
            border-color:
        }

        .members-page-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        
        .header-nav .header-tab {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            background:
            color:
            cursor: pointer;
            font-size: 12px;
            border: 1px solid
            text-decoration: none;
        }
        .header-nav .header-tab:hover { background:
        .header-nav .header-tab.active { background:
        
        .members-table tr.selected { background:

        .page-header {
            margin-bottom: 30px;
            text-align: center;
        }

        .page-header h3 {
            color:
            font-size: 24px;
            margin-bottom: 8px;
        }

        .page-header p {
            color:
            font-size: 14px;
        }

        .members-table-container {
            background:
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .members-table {
            width: 100%;
            border-collapse: collapse;
        }

        .members-table th {
            background:
            color:
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid
        }

        .members-table td {
            padding: 15px;
            border-bottom: 1px solid
            color:
        }

        .members-table tr:last-child td {
            border-bottom: none;
        }

        .members-table tr:hover {
            background:
        }

        .member-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background:
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            color:
        }

        .member-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .username-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .you-badge {
            background:
            color:
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 10px;
            font-weight: 600;
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .role-admin {
            background:
            color:
        }

        .role-member {
            background:
            color:
        }

        .role-badge-small {
            padding: 2px 6px;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 8px;
        }

        .admin-avatar {
            border: 2px solid
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
        }

        .modal-content {
            background-color:
            margin: 5% auto;
            padding: 24px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            position: relative;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            max-height: 80vh;
            overflow-y: auto;
        }

        .close {
            color:
            float: right;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            line-height: 1;
        }

        .close:hover {
            color:
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color:
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            background:
            border: 1px solid
            border-radius: 3px;
            color:
            font-size: 16px;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color:
            outline: none;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .members-selection {
            max-height: 200px;
            overflow-y: auto;
            background:
            border-radius: 4px;
            padding: 10px;
            border: 1px solid
        }

        .member-checkbox {
            margin-bottom: 8px;
            padding: 8px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }

        .member-checkbox:hover {
            background:
        }

        .member-checkbox:last-child {
            margin-bottom: 0;
        }

        .member-checkbox input[type="checkbox"] {
            display: none;
        }

        .member-checkbox label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            margin: 0;
            text-transform: none;
            font-weight: normal;
            font-size: 14px;
            color:
        }

        .member-checkbox input[type="checkbox"]:checked + label {
            color:
        }

        .member-checkbox input[type="checkbox"]:checked + label .member-avatar-small {
            background:
        }

        .member-avatar-small {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background:
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 12px;
            color:
            flex-shrink: 0;
        }

        .member-name {
            font-weight: 500;
            flex: 1;
        }

        .member-email {
            color:
            font-size: 12px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        .btn-primary {
            background:
            border: none;
            border-radius: 3px;
            color:
            padding: 12px 24px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .btn-primary:hover {
            background:
        }

        .btn-secondary {
            background:
            border: none;
            border-radius: 3px;
            color:
            padding: 12px 24px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .btn-secondary:hover {
            background:
        }

        .members-page-content::-webkit-scrollbar,
        .members-selection::-webkit-scrollbar {
            width: 8px;
        }

        .members-page-content::-webkit-scrollbar-track,
        .members-selection::-webkit-scrollbar-track {
            background:
        }

        .members-page-content::-webkit-scrollbar-thumb,
        .members-selection::-webkit-scrollbar-thumb {
            background:
            border-radius: 4px;
        }

        .members-page-content::-webkit-scrollbar-thumb:hover,
        .members-selection::-webkit-scrollbar-thumb:hover {
            background:
        }

        @media (max-width: 768px) {
            .members-page-content {
                padding: 10px;
            }
            
            .members-table {
                font-size: 14px;
            }
            
            .members-table th,
            .members-table td {
                padding: 10px;
            }

            .modal-content {
                margin: 10% auto;
                padding: 20px;
            }
        }

        @media (max-width: 480px) {
            .members-table-container {
                overflow-x: auto;
            }
            
            .members-table {
                min-width: 500px;
            }

            .form-actions {
                flex-direction: column;
            }
            
            .btn-primary, .btn-secondary {
                width: 100%;
            }
        }
    </style>

    <script src="assets/js/script.js"></script>
    <script>

        (function() {
            const input = document.getElementById('memberSearch');
            if (!input) return;
            input.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                document.querySelectorAll('.members-table tbody tr').forEach(row => {
                    const usernameCell = row.querySelector('.username-cell');
                    const text = usernameCell ? usernameCell.textContent.toLowerCase() : '';
                    row.style.display = text.includes(filter) ? '' : 'none';
                });
            });
        })();


        (function() {
            document.querySelectorAll('.members-table tbody tr').forEach(row => {
                row.addEventListener('click', function(e) {

                    if (e.target.closest('a, button, select, input')) return;
                    this.classList.toggle('selected');
                });
            });
        })();


    </script>
</body>
</html>

