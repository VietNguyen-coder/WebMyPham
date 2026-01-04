<?php
/**
 * api/products.php
 * - Trả về danh sách sản phẩm theo category & sub (subcategory)
 * - Nếu DB không có -> fallback quét ảnh trong images/anh/<category>/<sub>/*
 */
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/../db_connect.php';

$rawCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
$rawSub      = isset($_GET['sub']) ? trim($_GET['sub']) : 'all';
$debug       = isset($_GET['debug']);

// Sanitizer đơn giản cho category & sub (slug/thư mục)
$category = $rawCategory !== '' ? preg_replace('~[^a-z0-9_\-]~i', '', strtolower($rawCategory)) : '';
$sub      = $rawSub !== '' ? preg_replace('~[^a-z0-9_\-]~i', '', strtolower($rawSub)) : 'all';

// Giới hạn trả về
$LIMIT = 40;

/**
 * Chuẩn hoá hàng từ DB về schema frontend
 */
function mapRow($r) {
  // Cột trong DB có thể khác nhau, cố gắng bắt các tên thường gặp:
  $pid   = $r['product_id'] ?? $r['id'] ?? $r['sku'] ?? null;
  $name  = $r['name'] ?? $r['title'] ?? ($pid ?: 'Unknown');
  $brand = $r['brand'] ?? 'YesStyle';
  $price = isset($r['price']) ? (float)$r['price'] : 25.00;
  $img   = $r['image'] ?? $r['img'] ?? $r['thumbnail'] ?? '';

  // Ảnh mặc định nếu trống
  if (!$img) {
    $img = 'images/anh/' . (($r['category'] ?? 'beauty')) . '/' . (($r['subcategory'] ?? 'all')) . '/' . (($pid ?: 'item')) . '.jpg';
  }

  return [
    'product_id' => (string)$pid,
    'name'       => (string)$name,
    'brand'      => (string)$brand,
    'price'      => (float)$price,
    'image'      => (string)$img,
    'category'   => (string)($r['category'] ?? ''),
    'sub'        => (string)($r['subcategory'] ?? $r['sub'] ?? ''),
  ];
}

/**
 * Fallback: quét thư mục ảnh -> mảng sản phẩm ảo (tối đa 40)
 */
function fallbackFromImages($category, $sub, $limit = 40) {
  $out = [];

  // Thư mục chính cần quét
  $rootDir  = realpath(__DIR__ . '/..'); // tới thư mục dự án
  $dir1     = $rootDir . "/images/anh/$category/$sub";
  $urlBase1 = "images/anh/$category/$sub";

  $files = [];
  if (is_dir($dir1)) {
    $files = glob($dir1 . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
  }

  // Nếu sub rỗng -> thử 'all'
  if (empty($files) && $sub !== 'all') {
    $dir2     = $rootDir . "/images/anh/$category/all";
    $urlBase1 = "images/anh/$category/all";
    if (is_dir($dir2)) {
      $files = glob($dir2 . '/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
    }
  }

  if (empty($files)) return $out;

  // Sắp xếp tự nhiên để new1,new2,...new10 đúng thứ tự
  sort($files, SORT_NATURAL);

  $i = 0;
  foreach ($files as $path) {
    if ($i >= $limit) break;
    $fn  = pathinfo($path, PATHINFO_FILENAME);   // ví dụ: new12
    $ext = pathinfo($path, PATHINFO_EXTENSION);  // jpg/png/webp

    $out[] = [
      'product_id' => (string)$fn,
      'name'       => ucfirst($fn),
      'brand'      => 'YesStyle',
      'price'      => 25.00,
      'image'      => $urlBase1 . '/' . $fn . '.' . $ext,
      'category'   => $category,
      'sub'        => $sub,
    ];
    $i++;
  }
  return $out;
}

try {
  // Bảo vệ nếu PDO không tồn tại
  if (!isset($pdo) || !($pdo instanceof PDO)) {
    throw new RuntimeException('PDO connection missing');
  }

  // (Tuỳ chọn) đảm bảo bảng tồn tại – KHÔNG xoá nếu đã có
  $pdo->exec("
    CREATE TABLE IF NOT EXISTS products (
      id INT AUTO_INCREMENT PRIMARY KEY,
      product_id VARCHAR(64) NOT NULL UNIQUE,
      name VARCHAR(255) NOT NULL,
      brand VARCHAR(120) DEFAULT 'YesStyle',
      price DECIMAL(10,2) NOT NULL DEFAULT 0,
      image VARCHAR(500) DEFAULT NULL,
      category VARCHAR(64) DEFAULT NULL,
      subcategory VARCHAR(64) DEFAULT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_cat_sub (category, subcategory)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
  ");

  // Xây SQL
  $sql = "SELECT product_id, name, brand, price, image, category, subcategory FROM products";
  $where = [];
  $params = [];

  if ($category !== '') { $where[] = 'category = :category'; $params[':category'] = $category; }
  if ($sub !== '' && $sub !== 'all') { $where[] = 'subcategory = :sub'; $params[':sub'] = $sub; }
  if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
  $sql .= ' ORDER BY created_at DESC, product_id ASC LIMIT ' . (int)$LIMIT;

  // Query DB
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll();

  if ($rows && count($rows) > 0) {
    $data = array_map('mapRow', $rows);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
  }

  // Fallback: lấy từ thư mục ảnh
  if ($category !== '') {
    $fallback = fallbackFromImages($category, $sub, $LIMIT);
    echo json_encode($fallback, JSON_UNESCAPED_UNICODE);
    exit;
  }

  // Không có category -> trả mảng rỗng
  echo json_encode([], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  http_response_code(500);
  $payload = ['ok' => false, 'error' => $e->getMessage()];
  if ($debug) {
    $payload['category'] = $category;
    $payload['sub'] = $sub;
  }
  echo json_encode($payload, JSON_UNESCAPED_UNICODE);
}
