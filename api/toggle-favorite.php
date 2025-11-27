<?php
session_start();
require_once '../config/database.php';
require_once '../config/config.php';

header('Content-Type: application/json');

// Kiểm tra đăng nhập
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập']);
    exit;
}

// Lấy data
$data = json_decode(file_get_contents('php://input'), true);
$post_id = (int)($data['post_id'] ?? 0);

if ($post_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID không hợp lệ']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Kiểm tra đã favorite chưa
$check_sql = "SELECT id FROM favorites WHERE user_id = ? AND post_id = ?";
$check_stmt = prepare_execute($conn, $check_sql, 'ii', [$user_id, $post_id]);

if (!$check_stmt) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống']);
    exit;
}

$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
    // Đã favorite -> Xóa
    $delete_sql = "DELETE FROM favorites WHERE user_id = ? AND post_id = ?";
    $delete_stmt = prepare_execute($conn, $delete_sql, 'ii', [$user_id, $post_id]);
    
    if ($delete_stmt) {
        echo json_encode([
            'success' => true,
            'action' => 'removed',
            'message' => 'Đã xóa khỏi yêu thích'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Không thể xóa']);
    }
} else {
    // Chưa favorite -> Thêm
    $insert_sql = "INSERT INTO favorites (user_id, post_id) VALUES (?, ?)";
    $insert_stmt = prepare_execute($conn, $insert_sql, 'ii', [$user_id, $post_id]);
    
    if ($insert_stmt) {
        echo json_encode([
            'success' => true,
            'action' => 'added',
            'message' => 'Đã thêm vào yêu thích'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Không thể thêm']);
    }
}
?>
