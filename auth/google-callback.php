<?php
require_once '../includes/header.php';

// Google OAuth2 callback handler
if (!defined('GOOGLE_CLIENT_ID') || GOOGLE_CLIENT_ID === 'YOUR_GOOGLE_CLIENT_ID') {
    set_message('error', 'Google OAuth chưa cấu hình. Vui lòng cấu hình GOOGLE_CLIENT_ID/SECRET trong config.');
    redirect(SITE_URL . '/auth/login.php');
}

if (!isset($_GET['code'])) {
    set_message('error', 'Không nhận được mã xác thực từ Google');
    redirect(SITE_URL . '/auth/login.php');
}

$code = $_GET['code'];

// Exchange code for access token
$token_url = 'https://oauth2.googleapis.com/token';
$post_fields = http_build_query([
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code'
]);

$ch = curl_init($token_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
$response = curl_exec($ch);
curl_close($ch);

if (!$response) {
    set_message('error', 'Lỗi khi trao đổi mã với Google');
    redirect(SITE_URL . '/auth/login.php');
}

$token_data = json_decode($response, true);
if (isset($token_data['error'])) {
    set_message('error', 'Google OAuth lỗi: ' . htmlspecialchars($token_data['error_description'] ?? $token_data['error']));
    redirect(SITE_URL . '/auth/login.php');
}

$access_token = $token_data['access_token'] ?? null;
if (!$access_token) {
    set_message('error', 'Không lấy được access_token từ Google');
    redirect(SITE_URL . '/auth/login.php');
}

// Get user info
$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
$userinfo_resp = curl_exec($ch);
curl_close($ch);

if (!$userinfo_resp) {
    set_message('error', 'Không lấy được thông tin người dùng từ Google');
    redirect(SITE_URL . '/auth/login.php');
}

$userinfo = json_decode($userinfo_resp, true);
$email = $userinfo['email'] ?? null;
$name = $userinfo['name'] ?? '';
$picture = $userinfo['picture'] ?? '';
$email_verified = $userinfo['email_verified'] ?? false;

if (!$email) {
    set_message('error', 'Google không cung cấp email.');
    redirect(SITE_URL . '/auth/login.php');
}

// Find or create user
$stmt = prepare_execute($conn, 'SELECT * FROM users WHERE email = ?', 's', [$email]);
if ($stmt && $stmt->get_result()->num_rows > 0) {
    $user = $stmt->get_result()->fetch_assoc();
} else {
    // create username from email local part
    $base = preg_replace('/[^a-z0-9]/', '', strtolower(explode('@', $email)[0]));
    $username = $base ?: 'user';
    $i = 1;
    while (true) {
        $check = prepare_execute($conn, 'SELECT id FROM users WHERE username = ?', 's', [$username]);
        if ($check && $check->get_result()->num_rows === 0) break;
        $username = $base . $i;
        $i++;
    }

    // Create a random password (user can reset later)
    $random_pass = bin2hex(random_bytes(8));
    $password_hash = password_hash($random_pass, PASSWORD_DEFAULT);

    // Download avatar if available
    $avatar_filename = 'default-avatar.png';
    if (!empty($picture)) {
        $img = @file_get_contents($picture);
        if ($img !== false) {
            $path_info = pathinfo(parse_url($picture, PHP_URL_PATH));
            $ext = isset($path_info['extension']) ? $path_info['extension'] : 'jpg';
            $ext = strtolower($ext);
            if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) $ext = 'jpg';
            $avatar_filename = 'google_' . $username . '_' . time() . '.' . $ext;
            $dest = UPLOAD_PATH . 'avatars/' . $avatar_filename;
            // ensure directory exists
            if (!is_dir(UPLOAD_PATH . 'avatars/')) mkdir(UPLOAD_PATH . 'avatars/', 0755, true);
            file_put_contents($dest, $img);
        }
    }

    $verification_token = null;
    $insert = prepare_execute($conn, "INSERT INTO users (username, email, password, full_name, avatar, is_verified, verification_token) VALUES (?, ?, ?, ?, ?, ?, ?)", 'sssssis', [$username, $email, $password_hash, $name, $avatar_filename, $email_verified ? 1 : 0, $verification_token]);

    if ($insert) {
        $user_id = $conn->insert_id;
        $stmt = prepare_execute($conn, 'SELECT * FROM users WHERE id = ?', 'i', [$user_id]);
        if ($stmt) $user = $stmt->get_result()->fetch_assoc();
    } else {
        set_message('error', 'Không thể tạo người dùng mới.');
        redirect(SITE_URL . '/auth/login.php');
    }
}

// Log the user in
if ($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    // Update last_login
    prepare_execute($conn, 'UPDATE users SET last_login = NOW() WHERE id = ?', 'i', [$user['id']]);

    set_message('success', 'Đăng nhập bằng Google thành công!');
    redirect(SITE_URL);
}

set_message('error', 'Đăng nhập bằng Google thất bại.');
redirect(SITE_URL . '/auth/login.php');

?>
