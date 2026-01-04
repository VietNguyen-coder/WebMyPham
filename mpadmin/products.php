<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

// XÓA
if (isset($_GET['delete'])) {
    if (delete_record('products', $_GET['delete'])) {
        flash('success', 'Xóa sản phẩm thành công');
    } else {
        flash('error', 'Xóa thất bại');
    }
    header('Location: products.php'); exit;
}

// TÌM KIẾM & PHÂN TRANG
$search = trim($_GET['s'] ?? '');
$page = $_GET['page'] ?? 1;
$where = $search ? "WHERE name LIKE :search OR product_id LIKE :search" : "";
$params = $search ? [":search" => "%$search%"] : [];

$total = $pdo->prepare("SELECT COUNT(*) FROM products $where")->execute($params) ? $pdo->query("SELECT COUNT(*) FROM products $where")->fetchColumn() : 0;
$products = $pdo->prepare("SELECT * FROM products $where ORDER BY id DESC LIMIT 10 OFFSET " . (($page-1)*10));
$products->execute($params);
$products = $products->fetchAll();

include 'includes/header.php';
?>
<div class="container mt-4">
    <h2>Quản lý Sản phẩm</h2>
    <?php display_flash(); ?>

    <div class="card mb-3 p-3">
        <form class="row g-2">
            <div class="col-md-4">
                <input type="text" name="s" class="form-control" placeholder="Tìm tên / mã SP" value="<?= h($search) ?>">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100">Tìm</button>
            </div>
            <div class="col-md-6 text-end">
                <a href="product_form.php" class="btn btn-success">+ Thêm sản phẩm</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr><th>ID</th><th>Mã</th><th>Tên</th><th>Giá</th><th>Thương hiệu</th><th>Danh mục</th><th>Hành động</th></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><?= h($p['product_id']) ?></td>
                    <td><?= h($p['name']) ?></td>
                    <td><?= money_vn($p['price']) ?></td>
                    <td><?= h($p['brand'] ?? '-') ?></td>
                    <td><?= h($p['category'] ?? '-') ?></td>
                    <td>
                        <a href="product_form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Sửa</a>
                        <a href="?delete=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xóa?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if ($total > 10): ?>
    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= ceil($total/10); $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&s=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>