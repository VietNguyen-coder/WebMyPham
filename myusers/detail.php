<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/db_connect.php'; // $pdo (PDO)

// ============ Helpers ============
function web_base(): string {
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return $dir === '' ? '/' : $dir . '/';
}
function build_img_src(string $path): string {
    if ($path === '') return $path;
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) return $path;
    if (str_starts_with($path, '/')) return $path;
    return web_base() . ltrim($path, '/');
}
function first_existing(array $relPaths): string {
    foreach ($relPaths as $rel) {
        if (!$rel) continue;
        $full = __DIR__ . '/' . ltrim($rel, '/');
        if (is_file($full)) return ltrim($rel,'/');
    }
    return '';
}

// ============ Lấy tham số ============
$pidParam = trim($_GET['pid'] ?? ($_GET['product_id'] ?? ''));
$idParam  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ============ Truy vấn sản phẩm ============
$product = null;
try {
    if ($pidParam !== '') {
        $st = $pdo->prepare("SELECT * FROM products WHERE product_id = ? LIMIT 1");
        $st->execute([$pidParam]);
        $product = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    } elseif ($idParam > 0) {
        $st = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
        $st->execute([$idParam]);
        $product = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Throwable $e) {
    $product = null;
}

// ============ Chuẩn hoá dữ liệu ============
$pid        = (string)($product['product_id'] ?? $pidParam);
$name       = (string)($product['name'] ?? 'Sản phẩm');
$brand      = (string)($product['brand'] ?? 'YesStyle');
$category   = (string)($product['category'] ?? 'beauty');
$subcategory= (string)($product['subcategory'] ?? 'all');
$desc       = (string)($product['description'] ?? '');

$price      = (float)($product['price'] ?? 0.0);
// Giá fallback nếu DB chưa có/đang = 0
if ($price <= 0) {
    $fallback = [
        // bạn có thể chỉnh map này cho khớp dữ liệu của bạn
        'weekly1' => 21.90, 'weekly3' => 14.90, 'weekly4' => 17.90,
        'rg1' => 169.00, 'rg3' => 29.90,
    ];
    if (isset($fallback[$pid])) $price = (float)$fallback[$pid];
    if ($price <= 0) $price = 12.90; // mặc định cuối
}

// ============ Chọn ảnh hiển thị ============
$image = '';
// 1) ảnh từ DB nếu có và tồn tại
if (!empty($product['image'])) {
    $imgRel = ltrim((string)$product['image'], '/');
    if (is_file(__DIR__ . '/' . $imgRel)) $image = $imgRel;
}
// 2) dò theo pid/category nếu chưa có
if ($image === '') {
    $cands = [
        $pid ? "images/anh/{$pid}.jpg" : null,
        $pid ? "images/anh/{$pid}.png" : null,
        $pid && $category ? "images/anh/{$category}/{$pid}.jpg" : null,
        $pid && $category ? "images/anh/{$category}/{$pid}.png" : null,
        $category && $subcategory ? "images/anh/{$category}/{$subcategory}.jpg" : null,
        $category ? "images/anh/{$category}/all.jpg" : null,
    ];
    $image = first_existing($cands);
}
// 3) fallback JPG bất kỳ
if ($image === '') {
    $image = first_existing([
        'images/anh/beauty/all.jpg',
        'images/anh/all.jpg',
    ]);
}
// 4) placeholder SVG nếu vẫn rỗng
if ($image === '') {
    $image = 'data:image/svg+xml;base64,' . base64_encode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600">
            <rect width="100%" height="100%" fill="#f3f4f6"/>
            <text x="50%" y="50%" font-family="Arial" font-size="36" fill="#9ca3af" text-anchor="middle" dy=".3em">Không có ảnh</text>
        </svg>'
    );
}

$isLoggedIn = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($name) ?> - YesStyle</title>
  <link rel="stylesheet" href="CSS/style.css">
  <style>
    .product-detail{max-width:1200px;margin:0 auto;padding:20px;display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:20px}
    .product-image{width:100%;height:500px;object-fit:cover;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,.08)}
    .product-info h1{font-size:2rem;margin-bottom:6px;color:#111827}
    .product-brand{font-size:1rem;color:#6b7280;margin-bottom:12px}
    .product-price{font-size:1.8rem;font-weight:900;color:#ef4444;margin:10px 0 16px}
    .product-description{font-size:1rem;line-height:1.6;color:#374151;margin-bottom:16px;white-space:pre-line}
    .product-actions{display:flex;gap:12px;margin-bottom:16px}
    .btn-primary{background:#ef4444;color:#fff;padding:12px 18px;border:none;border-radius:10px;font-weight:800;cursor:pointer}
    .btn-secondary{background:#fff;color:#111827;padding:12px 18px;border:1px solid var(--line);border-radius:10px;text-decoration:none}
    .product-specs{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px}
    .spec-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px dashed var(--line)}
    .spec-row:last-child{border-bottom:none}
    @media (max-width:768px){.product-detail{grid-template-columns:1fr}.product-image{height:320px}}
    .note{margin-bottom:10px;color:#6b7280}
  </style>
</head>
<body>
<?php include 'header.html'; ?>

<main class="product-detail">
  <div class="product-image-container">
    <img
      src="<?= htmlspecialchars(build_img_src($image)) ?>"
      alt="<?= htmlspecialchars($name) ?>"
      class="product-image"
      onerror="this.src='data:image/svg+xml;base64,<?= base64_encode('<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; width=&quot;800&quot; height=&quot;600&quot;><rect width=&quot;100%&quot; height=&quot;100%&quot; fill=&quot;#f3f4f6&quot;/><text x=&quot;50%&quot; y=&quot;50%&quot; font-family=&quot;Arial&quot; font-size=&quot;36&quot; fill=&quot;#9ca3af&quot; text-anchor=&quot;middle&quot; dy=&quot;.3em&quot;>Không có ảnh</text></svg>') ?>';"
    >
  </div>

  <div class="product-info">
    <h1><?= htmlspecialchars($name) ?></h1>
    <p class="product-brand"><?= htmlspecialchars($brand) ?></p>
    <p class="product-price">$<?= number_format($price, 2) ?></p>

    <div class="product-description"><?= nl2br(htmlspecialchars($desc ?: '')) ?></div>

    <div class="product-actions">
      <?php if ($pid): ?>
        <button class="btn-primary" onclick="addToCart('<?= htmlspecialchars($pid) ?>', '<?= htmlspecialchars($name) ?>', <?= json_encode($price) ?>, '<?= htmlspecialchars($category) ?>', '<?= htmlspecialchars($image) ?>')">
          Thêm vào giỏ hàng
        </button>
      <?php endif; ?>
      <a href="cart.php" class="btn-secondary">Xem giỏ hàng</a>
    </div>

    <div class="product-specs">
      <div class="spec-row"><span>Mã sản phẩm:</span><span><?= htmlspecialchars($pid ?: '-') ?></span></div>
      <div class="spec-row"><span>Thương hiệu:</span><span><?= htmlspecialchars($brand ?: '-') ?></span></div>
      <div class="spec-row"><span>Danh mục:</span><span><?= htmlspecialchars($category ?: '-') ?></span></div>
      <div class="spec-row"><span>Phân loại:</span><span><?= htmlspecialchars($subcategory ?: '-') ?></span></div>
      <div class="spec-row"><span>Giá:</span><span>$<?= number_format($price, 2) ?></span></div>
    </div>
  </div>
</main>

<script>
// Lưu cả "image" xuống localStorage để giỏ/checkout có ảnh ngay cả khi API không trả image
function addToCart(pid, name, price, category, imageRelOrData) {
  <?php if ($isLoggedIn): ?>
  fetch('api/cart.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({ action: 'add', product_id: pid, quantity: 1 })
  }).catch(()=>{});

  try{
    const key = 'yessstyle_cart';
    const raw = localStorage.getItem(key);
    const list = raw ? JSON.parse(raw) : [];
    const idx = list.findIndex(x => String(x.product_id||x.id)===String(pid));
    if (idx>=0) { list[idx].quantity = (Number(list[idx].quantity)||0)+1; }
    else {
      list.push({
        product_id: pid, id: pid, name, brand: '<?= htmlspecialchars($brand) ?>',
        price: Number(price)||0, category, image: imageRelOrData, quantity: 1
      });
    }
    localStorage.setItem(key, JSON.stringify(list));
    alert('Đã thêm vào giỏ!');
  }catch(e){ alert('Đã thêm vào giỏ!'); }
  <?php else: ?>
  window.location.href = 'login.php';
  <?php endif; ?>
}
</script>
</body>
</html>
