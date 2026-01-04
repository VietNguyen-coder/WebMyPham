<?php
session_start();
require_once __DIR__ . '/db_connect.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok'=>false,'error'=>'Method Not Allowed']);
  exit;
}

if (!isset($_SESSION['user_id'])) {
  http_response_code(401);
  echo json_encode(['ok'=>false,'error'=>'Bạn chưa đăng nhập!']);
  exit;
}

$userId = (int)$_SESSION['user_id'];
$productId = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
if ($quantity < 1) $quantity = 1;

if ($productId === '') {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Thiếu product_id!']);
  exit;
}

try {
  // Ensure carts table exists
  $pdo->exec('CREATE TABLE IF NOT EXISTS carts (
    user_id INT NOT NULL,
    product_id VARCHAR(64) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, product_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

  $stmt = $pdo->prepare('SELECT product_id, price, name, brand, image FROM products WHERE product_id = :pid');
  $stmt->execute([':pid' => $productId]);
  $prod = $stmt->fetch();
  if (!$prod) {
    http_response_code(404);
    echo json_encode(['ok'=>false,'error'=>'Sản phẩm không tồn tại!']);
    exit;
  }

  $sql = 'INSERT INTO carts (user_id, product_id, quantity) VALUES (:uid, :pid, :q)
          ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)';
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':uid' => $userId, ':pid' => $productId, ':q' => $quantity]);

  echo json_encode(['ok'=>true,'item'=>[
    'product_id'=>$productId,
    'quantity'=>$quantity,
    'name'=>$prod['name'],
    'brand'=>$prod['brand'],
    'price'=>$prod['price'],
    'image'=>$prod['image']
  ]]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Lỗi giỏ hàng: '.$e->getMessage()]);
}
