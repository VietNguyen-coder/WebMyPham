<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

if ($_POST && verify_csrf($_POST['csrf'] ?? '')) {
    $product_id = bin2hex(random_bytes(8));
    $stmt = $pdo->prepare("INSERT INTO products (product_id, name, price, brand, category) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$product_id, $_POST['name'], $_POST['price'], $_POST['brand'], $_POST['category']]);
    flash('success', 'Thêm sản phẩm thành công');
}

$items = $pdo->query("SELECT * FROM products ORDER BY id DESC")->fetchAll();
$csrf = generate_csrf();
include 'includes/header.php';
?>
<div class="container mt-4">
    <h2>Quản lý Sản phẩm</h2>
    <?php display_flash(); ?>
    <form method="post" class="card p-3 mb-3">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div class="row g-2">
            <div class="col"><input name="name" class="form-control" placeholder="Tên" required></div>
            <div class="col-md-2"><input name="price" type="number" class="form-control" placeholder="Giá" required></div>
            <div class="col"><input name="brand" class="form-control" placeholder="Thương hiệu"></div>
            <div class="col"><input name="category" class="form-control" placeholder="Danh mục"></div>
            <div class="col-md-1"><button class="btn btn-primary w-100">Thêm</button></div>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Mã</th><th>Tên</th><th>Giá</th><th>Thương hiệu</th><th>Danh mục</th></tr></thead>
            <tbody>
                <?php foreach ($items as $i): ?>
                <tr><td><?= $i['id'] ?></td><td><?= h($i['product_id']) ?></td><td><?= h($i['name']) ?></td><td><?= money_vn($i['price']) ?></td><td><?= h($i['brand']) ?></td><td><?= h($i['category']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>