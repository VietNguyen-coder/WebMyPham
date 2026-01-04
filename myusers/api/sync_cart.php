<?php
// api/sync_cart.php
session_start();
require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Chưa đăng nhập']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Dữ liệu không hợp lệ']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Xóa giỏ cũ
    $del = $pdo->prepare('DELETE FROM carts WHERE user_id = :uid');
    $del->execute([':uid' => $userId]);

    // Thêm từng sản phẩm mới
    $stmt = $pdo->prepare('
        INSERT INTO carts (user_id, product_id, quantity) 
        VALUES (:uid, :pid, :q)
        ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)
    ');

    foreach ($input as $item) {
        $pid = trim($item['product_id'] ?? $item['id'] ?? '');
        $qty = max(1, (int)($item['quantity'] ?? 1));
        if ($pid === '') continue;

        $stmt->execute([':uid' => $userId, ':pid' => $pid, ':q' => $qty]);
    }

    $pdo->commit();
    echo json_encode(['ok' => true, 'synced' => count($input)]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Lỗi đồng bộ: ' . $e->getMessage()]);
}