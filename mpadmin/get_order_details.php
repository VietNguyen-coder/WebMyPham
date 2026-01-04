<?php
session_start();
include 'includes/config.php';
include 'includes/functions.php';

redirect_if_not_admin();

$order_id = intval($_GET['id']);

// Get order details
$sql = "SELECT o.*, u.username, u.email, u.phone, u.address 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo "<p>Không tìm thấy đơn hàng.</p>";
    exit;
}

// Get order items
$items_sql = "SELECT oi.*, p.name as product_name, p.price 
              FROM order_items oi 
              LEFT JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_sql);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items = $items_stmt->get_result();
?>

<div class="order-details">
    <div class="order-info">
        <h3>Thông tin đơn hàng</h3>
        <table class="info-table">
            <tr>
                <td><strong>ID đơn hàng:</strong></td>
                <td>#<?php echo $order['id']; ?></td>
            </tr>
            <tr>
                <td><strong>Khách hàng:</strong></td>
                <td><?php echo htmlspecialchars($order['username']); ?></td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td><?php echo htmlspecialchars($order['email']); ?></td>
            </tr>
            <tr>
                <td><strong>Số điện thoại:</strong></td>
                <td><?php echo htmlspecialchars($order['phone']); ?></td>
            </tr>
            <tr>
                <td><strong>Địa chỉ:</strong></td>
                <td><?php echo htmlspecialchars($order['address']); ?></td>
            </tr>
            <tr>
                <td><strong>Trạng thái:</strong></td>
                <td>
                    <span class="status-badge status-<?php echo $order['status']; ?>">
                        <?php 
                        $status_labels = [
                            'pending' => 'Chờ xử lý',
                            'processing' => 'Đang xử lý',
                            'shipped' => 'Đã giao',
                            'delivered' => 'Đã nhận',
                            'cancelled' => 'Đã hủy'
                        ];
                        echo $status_labels[$order['status']] ?? $order['status'];
                        ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td><strong>Ngày tạo:</strong></td>
                <td><?php echo format_date($order['created_at']); ?></td>
            </tr>
            <tr>
                <td><strong>Tổng tiền:</strong></td>
                <td class="total-amount"><?php echo format_currency($order['total_amount']); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="order-items">
        <h3>Chi tiết sản phẩm</h3>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Số lượng</th>
                    <th>Giá</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $items->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td><?php echo format_currency($item['price']); ?></td>
                    <td><?php echo format_currency($item['price'] * $item['quantity']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
