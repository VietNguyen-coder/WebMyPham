<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

// Thống kê
$revenue_by_month = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total) AS revenue
    FROM orders GROUP BY month ORDER BY month DESC LIMIT 6
")->fetchAll();

$status_count = $pdo->query("
    SELECT od.status, COUNT(*) AS count FROM order_details od GROUP BY od.status
")->fetchAll();

include 'includes/header.php';
?>
<div class="container-fluid mt-4">
    <h2>Dashboard</h2>
    <?php display_flash(); ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card bg-primary text-white"><div class="card-body"><h5>Đơn hàng</h5><h3><?= $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn() ?></h3></div></div></div>
        <div class="col-md-3"><div class="card bg-success text-white"><div class="card-body"><h5>Doanh thu</h5><h3><?= money_vn($pdo->query("SELECT SUM(total) FROM orders")->fetchColumn() ?: 0) ?></h3></div></div></div>
        <div class="col-md-3"><div class="card bg-info text-white"><div class="card-body"><h5>Sản phẩm</h5><h3><?= $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() ?></h3></div></div></div>
        <div class="col-md-3"><div class="card bg-warning text-white"><div class="card-body"><h5>Khách hàng</h5><h3><?= $pdo->query("SELECT COUNT(DISTINCT user_id) FROM orders")->fetchColumn() ?></h3></div></div></div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">Doanh thu 6 tháng gần nhất</div>
                <div class="card-body">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">Trạng thái đơn hàng</div>
                <div class="card-body">
                    <?php foreach ($status_count as $s): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span><?= ucfirst(h($s['status'])) ?></span>
                            <strong><?= $s['count'] ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: [<?= implode(',', array_map(fn($r) => "'{$r['month']}'", array_reverse($revenue_by_month))) ?>],
            datasets: [{
                label: 'Doanh thu (₫)',
                data: [<?= implode(',', array_map(fn($r) => $r['revenue'] ?: 0, array_reverse($revenue_by_month))) ?>],
                borderColor: '#0d6efd',
                tension: 0.4
            }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });
</script>
<?php include 'includes/footer.php'; ?>