<?php
require_once '../includes/header.php';

// Yêu cầu đăng nhập
if (!is_logged_in()) {
    set_message('error', 'Vui lòng đăng nhập để gửi tin nhắn');
    redirect(SITE_URL . '/auth/login.php');
}

$current_user_id = $_SESSION['user_id'];

// Lấy user_id của người nhận (người bán) từ query string
$receiver_id = (int)($_GET['user_id'] ?? 0);
$post_id = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;

if ($receiver_id <= 0) {
    set_message('error', 'Người dùng không hợp lệ');
    redirect(SITE_URL);
}

$receiver = get_user_by_id($conn, $receiver_id);
if (!$receiver) {
    set_message('error', 'Người dùng không tồn tại');
    redirect(SITE_URL);
}

// Xử lý gửi tin nhắn
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $message_text = trim($_POST['message'] ?? '');
    $post_id_post = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;

    if ($message_text === '') {
        set_message('error', 'Tin nhắn không được để trống');
        redirect(SITE_URL . '/mesager/inbox.php?user_id=' . $receiver_id . ($post_id ? '&post_id=' . $post_id : ''));
    }

    // Ghi vào CSDL
    if ($post_id_post > 0) {
        $sql = "INSERT INTO messages (sender_id, receiver_id, post_id, message) VALUES (?, ?, ?, ?)";
        $stmt = prepare_execute($conn, $sql, 'iiis', [$current_user_id, $receiver_id, $post_id_post, $message_text]);
    } else {
        $sql = "INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)";
        $stmt = prepare_execute($conn, $sql, 'iis', [$current_user_id, $receiver_id, $message_text]);
    }

    if ($stmt) {
        // Tạo thông báo cho người nhận
        $short = mb_substr($message_text, 0, 120);
        $link = SITE_URL . '/mesager/inbox.php?user_id=' . $current_user_id;
        create_notification($conn, $receiver_id, 'message', 'Tin nhắn mới', $short, $link);

        set_message('success', 'Tin nhắn đã được gửi');
    } else {
        set_message('error', 'Không thể gửi tin nhắn, thử lại sau');
    }

    // Redirect để tránh repost
    redirect(SITE_URL . '/mesager/inbox.php?user_id=' . $receiver_id . ($post_id ? '&post_id=' . $post_id : ''));
}

// Đánh dấu tin nhắn từ người nhận tới current user là đã đọc
$mark_read_sql = "UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?";
prepare_execute($conn, $mark_read_sql, 'ii', [$receiver_id, $current_user_id]);

// Lấy cuộc trò chuyện giữa 2 user
$sql = "SELECT m.*, s.username as sender_name, s.avatar as sender_avatar
        FROM messages m
        JOIN users s ON m.sender_id = s.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC";
$stmt = prepare_execute($conn, $sql, 'iiii', [$current_user_id, $receiver_id, $receiver_id, $current_user_id]);
$messages = [];
if ($stmt) {
    $res = $stmt->get_result();
    $messages = $res->fetch_all(MYSQLI_ASSOC);
}

$page_title = 'Tin nhắn với ' . ($receiver['full_name'] ? $receiver['full_name'] : $receiver['username']);
?>

<div class="container">
    <div class="messages-page">
        <div class="messages-header">
            <a href="<?php echo SITE_URL; ?>/" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Trở về</a>
            <div class="recipient">
                <?php $avatar = (!empty($receiver['avatar']) && $receiver['avatar'] !== 'default-avatar.png') ? UPLOAD_URL . 'avatars/' . $receiver['avatar'] : SITE_URL . '/assets/images/default-avatar.svg'; ?>
                <img src="<?php echo $avatar; ?>" alt="Avatar" onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
                <div>
                    <h3><?php echo htmlspecialchars($receiver['full_name'] ?: $receiver['username']); ?></h3>
                    <p><?php echo htmlspecialchars($receiver['email']); ?></p>
                </div>
            </div>
        </div>

        <div class="messages-list">
            <?php if (empty($messages)): ?>
                <div class="empty-state">
                    <p>Chưa có tin nhắn nào. Hãy bắt đầu cuộc trò chuyện!</p>
                </div>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                    <?php $is_sent = $m['sender_id'] == $current_user_id; ?>
                    <div class="message <?php echo $is_sent ? 'sent' : 'received'; ?>">
                        <div class="message-meta">
                            <img src="<?php echo (!empty($m['sender_avatar']) && $m['sender_avatar'] !== 'default-avatar.png') ? UPLOAD_URL . 'avatars/' . $m['sender_avatar'] : SITE_URL . '/assets/images/default-avatar.svg'; ?>" alt="Avatar" onerror="this.src='<?php echo SITE_URL; ?>/assets/images/default-avatar.svg'">
                            <div class="meta-info">
                                <strong><?php echo htmlspecialchars($m['sender_name']); ?></strong>
                                <span class="time\"><?php echo time_ago($m['created_at']); ?></span>
                            </div>
                        </div>
                        <div class="message-body">
                            <?php echo nl2br(htmlspecialchars($m['message'])); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="message-compose">
            <form action="<?php echo SITE_URL; ?>/mesager/inbox.php?user_id=<?php echo $receiver_id; ?><?php echo $post_id ? '&post_id=' . $post_id : ''; ?>" method="POST">
                <?php if ($post_id): ?>
                    <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
                <?php endif; ?>
                <textarea name="message" rows="4" placeholder="Nhập tin nhắn..." required></textarea>
                <button type="submit" name="send_message" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Gửi</button>
            </form>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';
?>
