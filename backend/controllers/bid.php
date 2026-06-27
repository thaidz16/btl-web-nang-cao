<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require '../config/db_connect.php'; 

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // 401 Unauthorized
    echo json_encode(['error' => 'Bạn phải đăng nhập để tham gia đấu giá!']);
    exit;
}


$user_id = $_SESSION['user_id']; 

$input = json_decode(file_get_contents('php://input'), true);


if (!isset($input['auction_id']) || !isset($input['bid_amount'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Dữ liệu không hợp lệ!']);
    exit;
}

$auction_id = (int) $input['auction_id'];
$bid_amount = (float) $input['bid_amount'];

if ($bid_amount <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Tiền đặt giá phải lớn hơn 0.']);
    exit;
}

try {
    $pdo->beginTransaction();

    //  ép các request khác phải xếp hàng
    $stmt = $pdo->prepare("SELECT current_price, end_time FROM auctions WHERE id = ? FOR UPDATE");
    $stmt->execute([$auction_id]);
    $auction = $stmt->fetch();

    if (!$auction) {
        throw new Exception("Phiên đấu giá không tồn tại.");
    }

    if (strtotime($auction['end_time']) < time()) {
        throw new Exception("Phiên đấu giá đã kết thúc.");
    }

    if ($bid_amount <= $auction['current_price']) {
        throw new Exception("Giá đặt phải cao hơn mức giá hiện tại là: " . number_format((float)$auction['current_price']) . " VNĐ");
    }

    // Cập nhật giá mới
    $updateStmt = $pdo->prepare("UPDATE auctions SET current_price = ? WHERE id = ?");
    $updateStmt->execute([$bid_amount, $auction_id]);

    // Ghi lịch sử đặt giá
    $insertStmt = $pdo->prepare("INSERT INTO bids (auction_id, user_id, bid_amount) VALUES (?, ?, ?)");
    $insertStmt->execute([$auction_id, $user_id, $bid_amount]);

    $pdo->commit();

    http_response_code(200);
    echo json_encode(['success' => 'Gõ búa thành công! Bạn đang dẫn đầu.']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
?>