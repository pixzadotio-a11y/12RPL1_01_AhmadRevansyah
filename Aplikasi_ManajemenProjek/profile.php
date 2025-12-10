<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';


try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit();
    }
} catch(PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['avatar_upload'])) {

    } else {

        $username = isset($_POST['username']) ? sanitize($_POST['username']) : '';
        $current_password = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        

        if (empty($username)) {
            $error = 'Username is required!';
        } else {
            try {

                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                $stmt->execute([$username, $user_id]);
                
                if ($stmt->rowCount() > 0) {
                    $error = 'Username already exists!';
                } else {

                    $password_update = '';
                    if (!empty($new_password)) {
                        if (empty($current_password)) {
                            $error = 'Current password is required to change password!';
                        } elseif (!verifyPassword($current_password, $user['password'])) {
                            $error = 'Current password is incorrect!';
                        } elseif ($new_password !== $confirm_password) {
                            $error = 'New passwords do not match!';
                        } elseif (strlen($new_password) < 6) {
                            $error = 'New password must be at least 6 characters!';
                        } else {
                            $password_update = ", password = '" . hashPassword($new_password) . "'";
                        }
                    }
                    
                    if (empty($error)) {

                        $stmt = $pdo->prepare("UPDATE users SET username = ? $password_update WHERE id = ?");
                        if ($password_update) {
                            $stmt->execute([$username, $user_id]);
                        } else {
                            $stmt->execute([$username, $user_id]);
                        }
                        
                        $_SESSION['username'] = $username;
                        $success = 'Profile updated successfully!';
                        

                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->execute([$user_id]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    }
                }
            } catch(PDOException $e) {
                $error = 'Update failed: ' . $e->getMessage();
            }
        }
    }
}


if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $file_type = $_FILES['avatar']['type'];
    
    if (in_array($file_type, $allowed_types)) {
        $upload_dir = 'assets/images/avatars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        try {

            $pattern = $upload_dir . 'avatar_' . $user_id . '_*.*';
            $old_avatars = glob($pattern);
            
            foreach ($old_avatars as $old_avatar) {
                if (file_exists($old_avatar) && is_file($old_avatar)) {
                    if (!unlink($old_avatar)) {
                        error_log("Failed to delete old avatar: " . $old_avatar);
                    }
                }
            }
            

            if (!empty($user['avatar']) && $user['avatar'] !== 'default.png') {
                $old_avatar_path = $upload_dir . $user['avatar'];
                if (file_exists($old_avatar_path) && is_file($old_avatar_path)) {
                    if (!unlink($old_avatar_path)) {
                        error_log("Failed to delete old avatar: " . $old_avatar_path);
                    }
                }
            }
            
            $file_extension = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $user_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $file_path)) {

                $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                $stmt->execute([$filename, $user_id]);
                $success = 'Profile picture updated successfully!';
                

                $user['avatar'] = $filename;
            } else {
                $error = 'Failed to upload profile picture!';
            }
        } catch (Exception $e) {
            $error = 'Error updating profile picture: ' . $e->getMessage();
        }
    } else {
        $error = 'Only JPG, PNG, and GIF images are allowed!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Project Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        
        body.profile-body {
            background:
            color:
            margin: 0;
            padding: 0;
            height: 100vh;
            overflow: hidden;
        }

        .app-container {
            display: flex;
            height: 100vh;
        }

        .server-sidebar {
            width: 72px;
            background:
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 12px 0;
            overflow-y: auto;
            flex-shrink: 0;
            height: 100vh;
        }

        .channels-sidebar {
            width: 240px;
            background:
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            height: 100vh;
        }

        .main-content {
            flex: 1;
            background:
            display: flex;
            flex-direction: column;
            min-width: 0;
            height: 100vh;
            overflow-y: auto;
        }

        .content-header {
            padding: 12px 16px;
            border-bottom: 1px solid
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 0 rgba(0, 0, 0, 0.2);
            flex-shrink: 0;
            background:
        }

        .content-header h2 {
            color:
            font-size: 16px;
            font-weight: 600;
        }

        
        .header-user-panel {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .header-user-panel .user-info {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(114, 137, 218, 0.1);
            padding: 6px 12px;
            border-radius: 20px;
            transition: background-color 0.2s;
        }

        .header-user-panel .user-info:hover {
            background: rgba(114, 137, 218, 0.2);
        }

        .header-user-panel .avatar {
            width: 28px;
            height: 28px;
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

        .header-user-panel .user-details {
            display: flex;
            flex-direction: column;
        }

        .header-user-panel .username {
            font-size: 14px;
            font-weight: 600;
            color:
            white-space: nowrap;
        }

        .header-user-panel .status {
            font-size: 11px;
            color:
        }

        .header-user-panel .logout-btn {
            color:
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 4px;
            transition: all 0.2s;
            background: rgba(114, 137, 218, 0.1);
            border: 1px solid rgba(114, 137, 218, 0.2);
        }

        .header-user-panel .logout-btn:hover {
            color:
            background: rgba(114, 137, 218, 0.3);
            border-color: rgba(114, 137, 218, 0.4);
        }

        
        .profile-scroll-container {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
        }

        .profile-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .profile-avatar {
            position: relative;
            display: inline-block;
            margin-bottom: 20px;
            cursor: pointer;
        }
        
        .profile-avatar img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid
        }
        
        .profile-avatar .change-text {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.7);
            color:
            padding: 5px;
            text-align: center;
            font-size: 12px;
            border-radius: 0 0 50% 50%;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .profile-avatar:hover .change-text {
            opacity: 1;
        }
        
        .profile-form {
            background:
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            margin-bottom: 40px;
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
        
        .form-group input {
            width: 100%;
            padding: 12px;
            background:
            border: 1px solid
            border-radius: 3px;
            color:
            font-size: 16px;
        }
        
        .form-group input:focus {
            border-color:
            outline: none;
        }
        
        .form-group input[readonly] {
            background:
            color:
            cursor: not-allowed;
        }
        
        .password-toggle {
            background: none;
            border: none;
            color:
            cursor: pointer;
            font-size: 12px;
            margin-left: 10px;
        }
        
        .password-toggle:hover {
            text-decoration: underline;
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
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-secondary:hover {
            background:
        }

        
        .channels-list .channel {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 6px;
            cursor: pointer;
            color:
            transition: background 0.2s, color 0.2s;
        }
        .channels-list .channel:hover {
            background:
            color:
        }
        .channels-list .channel.active {
            background:
            color:
        }
        
        .avatar-upload {
            display: none;
        }

        
        .alert {
            padding: 12px;
            border-radius: 3px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }

        .alert.error {
            background:
            color:
        }

        .alert.success {
            background:
            color:
        }

        
        .main-content::-webkit-scrollbar {
            width: 8px;
        }

        .main-content::-webkit-scrollbar-track {
            background:
        }

        .main-content::-webkit-scrollbar-thumb {
            background:
            border-radius: 4px;
        }

        .main-content::-webkit-scrollbar-thumb:hover {
            background:
        }

        .profile-scroll-container::-webkit-scrollbar {
            width: 6px;
        }

        .profile-scroll-container::-webkit-scrollbar-track {
            background:
        }

        .profile-scroll-container::-webkit-scrollbar-thumb {
            background:
            border-radius: 3px;
        }

        
        @media (max-height: 700px) {
            .profile-container {
                padding: 10px 20px;
            }
            
            .profile-form {
                padding: 20px;
            }
            
            .profile-avatar img {
                width: 100px;
                height: 100px;
            }
        }

        @media (max-width: 768px) {
            .profile-container {
                padding: 10px;
            }
            
            .profile-form {
                padding: 15px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn-secondary, .btn-primary {
                width: 100%;
            }

            .header-user-panel .user-details {
                display: none;
            }
            
            .header-user-panel .user-info {
                padding: 6px;
            }
        }
    </style>
</head>
<body class="profile-body">
    <div class="app-container">
        <!-- Server Sidebar -->
        <div class="server-sidebar">
            <div class="server-list">
                <div class="server-item" data-tooltip="Home">
                    <a href="dashboard.php" style="color: inherit; text-decoration: none;">🏠</a>
                </div>
                <div class="server-item active" data-tooltip="Profile">
                    <span>👤</span>
                </div>
            </div>
        </div>

        <!-- Channels Sidebar -->
        <div class="channels-sidebar">
            <div class="sidebar-header">
                <h3>Profile Settings</h3>
            </div>
            
            <div class="channels-list">
                <div class="category">
                    <h4>SETTINGS</h4>
                    <ul>
                        <li class="channel active">
                            <span>⚙️</span>
                            Account Settings
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="content-header">
                <h2>Profile Settings</h2>
                <div class="header-user-panel">
                    <div class="user-info">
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
                            <span class="status">Online</span>
                        </div>
                    </div>
                    <a href="dashboard.php" class="logout-btn">Back to Dashboard</a>
                </div>
            </div>
            
            <!-- CONTAINER YANG BISA SCROLL -->
            <div class="profile-scroll-container">
                <div class="profile-container">
                    <?php if ($error): ?>
                        <div class="alert error"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <div class="profile-header">
                        <form id="avatarForm" action="" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="avatar_upload" value="1">
                            <input type="file" name="avatar" id="avatarUpload" class="avatar-upload" accept="image/*">
                            <label for="avatarUpload" class="profile-avatar">
                                <?php if (!empty($user['avatar']) && $user['avatar'] !== 'default.png'): ?>
                                    <img src="assets/images/avatars/<?php echo htmlspecialchars($user['avatar']); ?>" alt="Profile Picture">
                                <?php else: ?>
                                    <div style="width: 120px; height: 120px; border-radius: 50%; background:
                                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="change-text">Change Photo</div>
                            </label>
                        </form>
                        <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                        <p>Manage your account settings</p>
                    </div>
                    
                    <form method="POST" action="" class="profile-form">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                            <small style="color:
                        </div>
                        
                        <div class="form-group">
                            <label for="current_password">
                                Current Password 
                                <small style="color:
                            </label>
                            <input type="password" id="current_password" name="current_password">
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">
                                New Password
                                <button type="button" class="password-toggle" onclick="togglePassword('new_password')">Show</button>
                            </label>
                            <input type="password" id="new_password" name="new_password">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">
                                Confirm New Password
                                <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">Show</button>
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password">
                        </div>
                        
                        <div class="form-actions">
                            <a href="dashboard.php" class="btn-secondary">Cancel</a>
                            <button type="submit" class="btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>

        document.getElementById('avatarUpload').addEventListener('change', function() {
            if (this.files && this.files[0]) {
                document.getElementById('avatarForm').submit();
            }
        });
        

        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const button = input.parentElement.querySelector('.password-toggle');
            
            if (input.type === 'password') {
                input.type = 'text';
                button.textContent = 'Hide';
            } else {
                input.type = 'password';
                button.textContent = 'Show';
            }
        }
        

        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);
    </script>
</body>
</html>

