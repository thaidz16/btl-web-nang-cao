<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require '../config/db_connect.php';

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['email']) || empty($input['password'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Email và mật khẩu là bắt buộc.']);
    exit;
}
$email = trim($input['email']);
$password = $input['password'];

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['error' => 'Mật khẩu phải từ 6 ký tự trở lên.']);
    exit;
}
# Bước cốt lõi : băm password bằng Bcrypt của PHP
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
    $stmt->execute([$email, $hashed_password]);
    $new_user_id = $pdo->lastInsertId();
    http_response_code(201);
    echo json_encode(['success' => 'Đăng ký thành công!', 'user_id' => $new_user_id]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') { // Mã lỗi 
        http_response_code(409);
        echo json_encode(['error' => 'Email đã được sử dụng.']);
    } else {
        error_log($e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Lỗi máy chủ. Thử lại sau!']);
    }
}
?>