<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

// LẤY ID ĐƠN HÀNG
$order_id = $_GET['id'] ?? 0;
if (!$order_id || !is_numeric($order_id)) {
    flash('error', 'Đơn hàng không hợp lệ');
    header('Location: orders.php');
    exit;
}

// LẤY THÔNG TIN ĐƠN HÀNG
$order = $pdo->prepare("
    SELECT o.*, od.full_name, od.email, od.phone, od.address, od.status, od.notes
    FROM orders o
    JOIN order_details od ON o.order_id = od.order_id
    WHERE o.order_id = ?
");
$order->execute([$order_id]);
$order = $order->fetch();

if (!$order) {
    flash('error', 'Không tìm thấy đơn hàng');
    header('Location: orders.php');
    exit;
}

// LẤY CHI TIẾT SẢN PHẨM
$items = $pdo->prepare("
    SELECT oi.product_id, oi.quantity, oi.price, p.name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.product_id
    WHERE oi.order_id = ?
");
$items->execute([$order_id]);
$items = $items->fetchAll();

// CẬP NHẬT TRẠNG THÁI
if ($_POST && verify_csrf($_POST['csrf'] ?? '')) {
    $status = $_POST['status'] ?? '';
    $valid_status = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
    
    if (in_array($status, $valid_status)) {
        $stmt = $pdo->prepare("UPDATE order_details SET status = ? WHERE order_id = ?");
        $stmt->execute([$status, $order_id]);
        $order['status'] = $status;
        flash('success', 'Cập nhật trạng thái thành công!');
    } else {
        flash('error', 'Trạng thái không hợp lệ');
    }
    header("Location: order_view.php?id=$order_id");
    exit;
}

$csrf = generate_csrf();
include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Chi tiết đơn hàng #<?= $order_id ?></h2>
        <a href="orders.php" class="btn btn-secondary">Quay lại</a>
    </div>

    <?php display_flash(); ?>

    <div class="row g-4">
        <!-- Thông tin khách hàng -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Thông tin khách hàng</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr><td><strong>Họ tên:</strong></td><td><?= h($order['full_name']) ?></td></tr>
                        <tr><td><strong>Email:</strong></td><td><?= h($order['email']) ?></td></tr>
                        <tr><td><strong>SĐT:</strong></td><td><?= h($order['phone']) ?></td></tr>
                        <tr><td><strong>Địa chỉ:</strong></td><td><?= h($order['address']) ?></td></tr>
                        <tr><td><strong>Ghi chú:</strong></td><td><?= h($order['notes'] ?: 'Không có') ?></td></tr>
                        <tr><td><strong>Ngày đặt:</strong></td><td><?= dt_vn($order['created_at']) ?></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Trạng thái & Tổng tiền -->
        <div class="col-lg-3">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Trạng thái đơn</h5>
                </div>
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                        <div class="mb-3">
                            <select name="status" class="form-select form-select-lg" onchange="this.form.submit()">
                                <option value="pending" <?= $order['status']=='pending'?'selected':'' ?>>Pending</option>
                                <option value="processing" <?= $order['status']=='processing'?'selected':'' ?>>Processing</option>
                                <option value="shipped" <?= $order['status']=='shipped'?'selected':'' ?>>Shipped</option>
                                <option value="completed" <?= $order['status']=='completed'?'selected':'' ?>>Completed</option>
                                <option value="cancelled" <?= $order['status']=='cancelled'?'selected':'' ?>>Cancelled</option>
                            </select>
                        </div>
                    </form>
                    <div class="text-center">
                        <h4 class="text-success"><?= money_vn($order['total']) ?></h4>
                        <small class="text-muted">Tổng thanh toán</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Danh sách sản phẩm -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Sản phẩm (<?= count($items) ?>)</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th class="text-center">SL</th>
                                    <th class="text-end">Giá</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td class="small"><?= h($item['name']) ?></td>
                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                    <td class="text-end"><?= money_vn($item['price'] * $item['quantity']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bảng chi tiết sản phẩm (mở rộng) -->
    <div class="card mt-4">
        <div class="card-header bg-light">
            <h5>Chi tiết sản phẩm</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Mã SP</th>
                            <th>Tên sản phẩm</th>
                            <th class="text-center">Số lượng</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $subtotal = 0;
                        foreach ($items as $item): 
                            $line_total = $item['price'] * $item['quantity'];
                            $subtotal += $line_total;
                        ?>
                        <tr>
                            <td><code><?= h($item['product_id']) ?></code></td>
                            <td><?= h($item['name']) ?></td>
                            <td class="text-center"><span class="badge bg-secondary"><?= $item['quantity'] ?></span></td>
                            <td class="text-end"><?= money_vn($item['price']) ?></td>
                            <td class="text-end fw-bold"><?= money_vn($line_total) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="table-success">
                            <td colspan="4" class="text-end fw-bold">TỔNG CỘNG:</td>
                            <td class="text-end fw-bold fs-5"><?= money_vn($order['total']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>