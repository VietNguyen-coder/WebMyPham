<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

$id = $_GET['id'] ?? null;
$product = $id ? $pdo->query("SELECT * FROM products WHERE id = " . (int)$id)->fetch() : null;

if ($_POST && verify_csrf($_POST['csrf'] ?? '')) {
    $data = [
        $_POST['product_id'] ?? bin2hex(random_bytes(8)),
        $_POST['name'],
        $_POST['price'],
        $_POST['brand'] ?? null,
        $_POST['category'] ?? null
    ];

    if ($id) {
        $sql = "UPDATE products SET product_id=?, name=?, price=?, brand=?, category=? WHERE id=?";
        $data[] = $id;
    } else {
        $sql = "INSERT INTO products (product_id, name, price, brand, category) VALUES (?, ?, ?, ?, ?)";
    }
    $stmt = $pdo->prepare($sql);
    if ($stmt->execute($data)) {
        flash('success', $id ? 'Cập nhật thành công' : 'Thêm thành công');
        header('Location: products.php'); exit;
    }
}

$csrf = generate_csrf();
include 'includes/header.php';
?>
<div class="container mt-4">
    <h2><?= $id ? 'Sửa' : 'Thêm' ?> Sản phẩm</h2>
    <form method="post" class="card p-4">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <div class="row g-3">
            <div class="col-md-6"><input name="name" class="form-control" placeholder="Tên sản phẩm" required value="<?= h($product['name'] ?? '') ?>"></div>
            <div class="col-md-6"><input name="price" type="number" step="0.01" class="form-control" placeholder="Giá" required value="<?= $product['price'] ?? '' ?>"></div>
            <div class="col-md-6"><input name="brand" class="form-control" placeholder="Thương hiệu" value="<?= h($product['brand'] ?? '') ?>"></div>
            <div class="col-md-6"><input name="category" class="form-control" placeholder="Danh mục" value="<?= h($product['category'] ?? '') ?>"></div>
            <div class="col-12">
                <button class="btn btn-primary"><?= $id ? 'Cập nhật' : 'Thêm' ?></button>
                <a href="products.php" class="btn btn-secondary">Hủy</a>
            </div>
        </div>
    </form>
</div>
<?php include 'includes/footer.php'; ?>