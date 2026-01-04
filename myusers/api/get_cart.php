<?php
// api/get_cart.php
session_start();
require_once __DIR__ . '/../db_connect.php';

header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['user_id'])) {
  echo json_encode([]);
  exit;
}

$userId = (int)$_SESSION['user_id'];

try {
  $pdo->exec('CREATE TABLE IF NOT EXISTS carts (...)'); // như trên
  $stmt = $pdo->prepare('SELECT c.product_id, c.quantity, p.name, p.brand, p.price, p.image
                         FROM carts c JOIN products p ON p.product_id = c.product_id
                         WHERE c.user_id = :uid');
  $stmt->execute([':uid' => $userId]);
  echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['error' => $e->getMessage()]);
}