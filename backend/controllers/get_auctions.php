<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require '../config/db_connect.php';

try {
    $sql = "
        SELECT 
            auctions.id AS auction_id,
            assets.name AS asset_name,
            assets.description,
            auctions.start_price,
            auctions.current_price,
            auctions.end_time
        FROM auctions
        INNER JOIN assets ON auctions.asset_id = assets.id
        WHERE auctions.end_time > NOW() -- Chỉ lấy những phiên chưa hết hạn
        ORDER BY auctions.end_time ASC -- Sắp xếp những phiên sắp kết thúc lên đầu
    ";

    $stmt = $pdo->query($sql);
    
    // fetchAll() tống vào một mảng
    $auctionsList = $stmt->fetchAll();

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $auctionsList
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Lỗi truy xuất dữ liệu từ CSDL!']);
}
?>