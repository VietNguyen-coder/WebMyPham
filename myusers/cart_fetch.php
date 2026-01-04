<?php
session_start();
require_once __DIR__ . '/db_connect.php';
header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['user_id'])) {
  // Not logged in → return empty (frontend will fallback to localStorage)
  echo json_encode([]);
  exit;
}

$userId = (int)$_SESSION['user_id'];

try {
  // Ensure carts table exists
  $pdo->exec('CREATE TABLE IF NOT EXISTS carts (
    user_id INT NOT NULL,
    product_id VARCHAR(64) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, product_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

  $sql = 'SELECT c.product_id, c.quantity, p.name, p.brand, p.price, p.image
          FROM carts c
          JOIN products p ON p.product_id = c.product_id
          WHERE c.user_id = :uid';
  $stmt = $pdo->prepare($sql);
  $stmt->execute([':uid' => $userId]);
  $rows = $stmt->fetchAll();
  echo json_encode($rows, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['error'=>$e->getMessage()]);
}
