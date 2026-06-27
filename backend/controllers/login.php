<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require '../config/db_connect.php';
session_start();

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['email']) || empty($input['password'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Vui lòng nhập đầy đủ thông tin!']);
    exit;
} 
$email = trim($input['email']);
$password = $input['password'];

try {
    $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Kiểm tra tồn tại và Xác thực mật khẩu
    if ($user && password_verify($password, $user['password_hash'])) {
        
        $_SESSION['user_id'] = $user['id'];
        
        http_response_code(200);
        echo json_encode([
            'success' => 'Đăng nhập thành công!', 
            'session_id' => session_id() 
        ]);
    } else {
        http_response_code(401); 
        echo json_encode(['error' => 'Tài khoản hoặc mật khẩu không chính xác!']);
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Lỗi hệ thống.']);
}
?>