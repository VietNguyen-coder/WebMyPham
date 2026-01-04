<!-- orders.php -->
<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

$orders = $pdo->query("
    SELECT o.*, od.full_name, od.status 
    FROM orders o 
    JOIN order_details od ON o.order_id = od.order_id 
    ORDER BY o.created_at DESC
")->fetchAll();

include 'includes/header.php';
?>
<div class="container mt-4">
    <h2>Quản lý Đơn hàng</h2>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Khách</th><th>Tổng</th><th>Trạng thái</th><th>Ngày</th><th>Hành động</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td>#<?= $o['order_id'] ?></td>
                    <td><?= h($o['full_name']) ?></td>
                    <td><?= money_vn($o['total']) ?></td>
                    <td><span class="badge bg-<?= $o['status']=='pending'?'warning':($o['status']=='completed'?'success':'secondary') ?>"><?= h($o['status']) ?></span></td>
                    <td><?= dt_vn($o['created_at']) ?></td>
                    <td><a href="order_view.php?id=<?= $o['order_id'] ?>" class="btn btn-sm btn-info">Xem</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>