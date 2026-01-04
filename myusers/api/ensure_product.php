<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../db_connect.php';

// Accept JSON only
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Invalid JSON']); exit; }

$id    = trim((string)($data['product_id'] ?? $data['id'] ?? ''));
$name  = trim((string)($data['name'] ?? ''));
$brand = trim((string)($data['brand'] ?? ''));
$price = (float)($data['price'] ?? 0);
$image = trim((string)($data['image'] ?? ''));
$cat   = trim((string)($data['category'] ?? ''));
$sub   = trim((string)($data['subcategory'] ?? $data['sub'] ?? ''));

if ($id === '' || $name === '' || $price <= 0) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'Missing id/name/price']); exit; }

try {
  $pdo->exec('CREATE TABLE IF NOT EXISTS products (
    product_id VARCHAR(64) NOT NULL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    brand VARCHAR(128) NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(500) NULL,
    category VARCHAR(64) NULL,
    subcategory VARCHAR(64) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_category (category),
    INDEX idx_subcategory (subcategory),
    INDEX idx_category_subcategory (category, subcategory)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

  // Upsert
  $stmt = $pdo->prepare('INSERT INTO products (product_id, name, brand, price, image, category, subcategory)
                         VALUES (:id, :name, :brand, :price, :image, :cat, :sub)
                         ON DUPLICATE KEY UPDATE name=VALUES(name), brand=VALUES(brand), price=VALUES(price), image=VALUES(image), category=VALUES(category), subcategory=VALUES(subcategory)');
  $stmt->execute([
    ':id'=>$id, ':name'=>$name, ':brand'=>($brand!==''?$brand:null), ':price'=>$price,
    ':image'=>($image!==''?$image:null), ':cat'=>($cat!==''?$cat:null), ':sub'=>($sub!==''?$sub:null)
  ]);

  echo json_encode(['ok'=>true, 'id'=>$id]);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
?>


