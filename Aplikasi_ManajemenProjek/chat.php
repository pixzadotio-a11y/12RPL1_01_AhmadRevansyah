<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

redirectIfNotLoggedIn();

$currentUserId = $_SESSION['user_id'];
$targetUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if ($targetUserId === 0 || $targetUserId === $currentUserId) {
    header('Location: dashboard.php');
    exit();
}


try {
    $stmt = $pdo->prepare("SELECT id, username, avatar FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$targetUserId]);
    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$targetUser) {
        header('Location: dashboard.php');
        exit();
    }
} catch (Exception $e) {
    header('Location: dashboard.php');
    exit();
}


$sendError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $content = trim($_POST['message']);

    $hasAttachment = isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK;

    if ($content !== '' || $hasAttachment) {
        $finalContent = $content;

        if ($hasAttachment) {
            $uploadDir = __DIR__ . '/assets/storage/private_chat_attachments/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }

            $orig = $_FILES['attachment']['name'] ?? '';
            $orig = preg_replace('/[\\\\\/:*?"<>|]/', '', $orig);
            if ($orig === '') {
                $orig = 'file_' . time();
            }
            $safeName = uniqid('pm_', true) . '_' . $orig;
            $targetPath = $uploadDir . $safeName;

            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath)) {
                $fileUrl = 'assets/storage/private_chat_attachments/' . $safeName;
                $finalContent = 'FILE:::' . $fileUrl . ':::' . $content;
            }
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO private_messages (sender_id, receiver_id, content, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$currentUserId, $targetUserId, $finalContent]);
            header("Location: chat.php?user_id=".$targetUserId);
            exit();
        } catch (Exception $e) {
            $sendError = "Private chat storage is not configured on this server.";
        }
    }
}


$messages = [];
try {
    $stmt = $pdo->prepare("
        SELECT pm.*, u.username AS sender_name, u.avatar AS sender_avatar
        FROM private_messages pm
        JOIN users u ON u.id = pm.sender_id
        WHERE (pm.sender_id = ? AND pm.receiver_id = ?)
           OR (pm.sender_id = ? AND pm.receiver_id = ?)
        ORDER BY pm.created_at ASC
        LIMIT 200
    ");
    $stmt->execute([$currentUserId, $targetUserId, $targetUserId, $currentUserId]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {

    $messages = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo htmlspecialchars($targetUser['username']); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background:#36393f; font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; }
        .chat-container { max-width: 800px; margin: 0 auto; height: 100vh; display:flex; flex-direction:column; }
        .chat-header { padding: 16px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid
        .user { display:flex; align-items:center; gap:10px; color:#fff; }
        .avatar { width:32px; height:32px; border-radius:50%; background:#7289da; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:600; }
        .avatar img { width:100%; height:100%; border-radius:50%; object-fit:cover; }
        .chat-body { flex:1; overflow-y:auto; padding: 16px; display:flex; flex-direction:column; gap:10px; }
        .msg { display:flex; gap:10px; align-items:flex-start; }
        .msg .bubble { background:#2f3136; padding:8px 10px; border-radius:8px; color:#dcddde; max-width:70%; border:1px solid
        .msg.me { flex-direction: row-reverse; }
        .msg.me .bubble { background:#5865f2; color:#fff; border-color:#5865f2; }
        .chat-input { padding: 12px; border-top:1px solid
        .chat-input input[type="text"] { flex:1; padding:10px; background:#40444b; border:1px solid
        .chat-input button { background:#7289da; border:none; border-radius:6px; color:#fff; padding:8px 14px; cursor:pointer; }
        .chat-input button.attach { background:#40444b; border:1px solid

        .hint { color:#72767d; font-size:12px; text-align:center; padding-top:4px; }
        a.back { color:#b9bbbe; text-decoration:none; font-size:14px; }
        a.back:hover { color:#fff; }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <div class="user">
                <div class="avatar">
                    <?php
                    if (!empty($targetUser['avatar']) && $targetUser['avatar'] !== 'default.png') {
                        echo '<img src="assets/images/avatars/' . htmlspecialchars($targetUser['avatar']) . '" alt="Avatar">';
                    } else {
                        echo strtoupper(substr($targetUser['username'], 0, 1));
                    }
                    ?>
                </div>
                <div>
                    <div style="color:#fff; font-weight:600;"><?php echo htmlspecialchars($targetUser['username']); ?></div>
                    <div style="color:#72767d; font-size:12px;">Private chat</div>
                </div>
            </div>
            <a class="back" href="dashboard.php">← Back</a>
        </div>
        <div class="chat-body" id="chatBody">
            <?php if (empty($messages)): ?>
                <div class="hint">No messages yet.</div>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                    <div class="msg <?php echo ($m['sender_id'] == $currentUserId) ? 'me' : ''; ?>">
                        <div class="avatar" style="width:28px;height:28px;">
                            <?php
                            if (!empty($m['sender_avatar']) && $m['sender_avatar'] !== 'default.png') {
                                echo '<img src="assets/images/avatars/' . htmlspecialchars($m['sender_avatar']) . '" alt="Avatar">';
                            } else {
                                echo strtoupper(substr($m['sender_name'], 0, 1));
                            }
                            ?>
                        </div>
                        <div class="bubble">
                            <div style="font-size:12px; opacity:0.8; margin-bottom:4px; font-weight:600;">
                                <?php echo htmlspecialchars($m['sender_name']); ?> • <?php echo date('M j, Y g:i A', strtotime($m['created_at'])); ?>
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
            <?php endif; ?>
        </div>
        <form class="chat-input" method="POST" enctype="multipart/form-data">
            <input type="file" id="chatAttachment" name="attachment" style="display:none;">
            <input type="text" name="message" placeholder="Message <?php echo htmlspecialchars($targetUser['username']); ?>...">
            <span id="selectedFileChip">
                <span id="selectedFileName"></span>
                <button type="button" id="removeSelectedFile" style="background:transparent; border:none; color:#dcddde; cursor:pointer;">✕</button>
            </span>
            <button type="button" class="attach" id="attachBtn" title="Attach file">📎</button>
            <button type="submit">Send</button>
        </form>
        <?php if ($sendError): ?>
            <div class="hint"><?php echo htmlspecialchars($sendError); ?></div>
        <?php endif; ?>
    </div>
    <script>
        const bodyEl = document.getElementById('chatBody');
        if (bodyEl) bodyEl.scrollTop = bodyEl.scrollHeight;

        const attachInput = document.getElementById('chatAttachment');
        const attachBtn = document.getElementById('attachBtn');
        const fileChip = document.getElementById('selectedFileChip');
        const fileNameSpan = document.getElementById('selectedFileName');
        const removeFileBtn = document.getElementById('removeSelectedFile');

        if (attachBtn && attachInput) {
            attachBtn.addEventListener('click', function(e) {
                e.preventDefault();
                attachInput.click();
            });
        }

        if (attachInput) {
            attachInput.addEventListener('change', function() {
                if (attachInput.files && attachInput.files[0]) {
                    fileNameSpan.textContent = attachInput.files[0].name;
                    fileChip.style.display = 'inline-flex';
                } else {
                    fileChip.style.display = 'none';
                }
            });
        }

        if (removeFileBtn && attachInput) {
            removeFileBtn.addEventListener('click', function(e) {
                e.preventDefault();
                attachInput.value = '';
                fileChip.style.display = 'none';
            });
        }
    </script>
</body>
</html>


