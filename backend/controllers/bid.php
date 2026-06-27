<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require '../config/db_connect.php';
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['user_id']) || !isset($input['auction_id']) || !isset($input['bid_amount'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Thiếu thông tin cần thiết.']);
    exit;
}
$user_id = (int) $input['user_id'];
$auction_id = (int) $input['auction_id'];
$bid_amount = (float) $input['bid_amount'];

if ($bid_amount <= 0 ) {
    http_response_code(400);
    echo json_encode(['error' => 'Tiền đặt giá phải lớn hơn 0 nhé.']);
    exit;
}

try {
    $pdo->beginTransaction();
    #Quan trọng nhất (phải để các bên mà đụng vào là ở hàng chờ)
    $stmt = $pdo->prepare("SELECT current_price, end_time FROM auctions WHERE id = ? FOR UPDATE");
    $stmt->execute([$auction_id]);
    $auction = $stmt->fetch();

    if (!$auction) {
        throw new Exception("Sản phẩm không tồn tại!");
    }
    if (strtotime($auction['end_time']) < time()) {
        throw new Exception("Phiên đấu giá đã kết thúc!");
    }
    if ($bid_amount <= $auction['current_price']) {
        throw new Exception("Giá đặt phải cao hơn giá hiện tại là " . $auction['current_price']);
    }
    $updateStmt = $pdo->prepare("UPDATE auctions SET current_price = ? WHERE id = ?");
    $updateStmt->execute([$bid_amount, $auction_id]);
    $insertStmt = $pdo->prepare("INSERT INTO bids (user_id, auction_id, bid_amount) VALUES (?, ?, ?)");
    $insertStmt->execute([$user_id, $auction_id, $bid_amount]);
    $pdo->commit();
    http_response_code(200);
    echo json_encode(['success' => 'Đặt giá thành công!', 'new_price' => $bid_amount]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
