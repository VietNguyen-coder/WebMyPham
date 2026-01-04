<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$order_id = (int)($_GET['id'] ?? 0);
if ($order_id <= 0) {
  flash('error','Thiếu mã đơn.');
  redirect('orders.php');
}

$csrf = generate_csrf();
$errors = [];

/* ====== Cập nhật trạng thái (chỉ cập nhật order_details) ====== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
  if (!verify_csrf($_POST['csrf'] ?? '')) {
    $errors[] = 'CSRF không hợp lệ.';
  } else {
    $new_status = trim($_POST['status'] ?? '');
    try {
      $stmt = $pdo->prepare("UPDATE order_details SET status=? WHERE order_id=?");
      $stmt->execute([$new_status, $order_id]);

      flash('success','Đã cập nhật trạng thái đơn.');
      redirect('order_view.php?id='.$order_id);
    } catch (Throwable $e) {
      $errors[] = 'Lỗi cập nhật: '.$e->getMessage();
    }
  }
}

/* ====== Lấy thông tin đơn hàng ====== */
/* KHÔNG dùng o.status / o.payment_method vì không có cột */
$sqlOrder = "
SELECT 
  o.order_id,
  COALESCE(o.total, 0) AS grand_total,
  o.created_at,
  o.user_id,

  u.username  AS user_name,
  u.email     AS user_email,

  od.full_name AS detail_full_name,
  od.address   AS detail_address,
  od.phone     AS detail_phone,
  od.status    AS detail_status
FROM orders o
LEFT JOIN users u ON u.id = o.user_id
LEFT JOIN (
  SELECT order_id,
         MAX(full_name) AS full_name,
         MAX(address)   AS address,
         MAX(phone)     AS phone,
         MAX(status)    AS status
  FROM order_details
  GROUP BY order_id
) od ON od.order_id = o.order_id
WHERE o.order_id = ?
LIMIT 1
";
$stmt = $pdo->prepare($sqlOrder);
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
  flash('error','Không tìm thấy đơn hàng.');
  redirect('orders.php');
}

/* ====== Lấy danh sách sản phẩm (nếu có order_items) ====== */
$items = [];
try {
  $sqlItems = "
    SELECT 
      i.id,
      i.product_id,
      i.quantity,
      COALESCE(i.price, i.unit_price, 0) AS unit_price,
      p.name AS product_name
    FROM order_items i
    LEFT JOIN products p ON p.id = i.product_id OR p.product_id = i.product_id
    WHERE i.order_id = ?
    ORDER BY i.id ASC
  ";
  $stmt = $pdo->prepare($sqlItems);
  $stmt->execute([$order_id]);
  $items = $stmt->fetchAll();
} catch (Throwable $e) {
  /* Không có bảng order_items -> bỏ qua */
}

/* Nếu tổng = 0 và có items thì tính lại */
if ((float)$order['grand_total'] == 0 && $items) {
  $sum = 0;
  foreach ($items as $it) {
    $sum += ((float)$it['unit_price']) * ((int)$it['quantity']);
  }
  $order['grand_total'] = $sum;
}

include 'includes/header.php';
?>
<div class="container mt-4">
  <h2>Chi tiết Đơn hàng #<?= h($order['order_id']) ?></h2>
  <?php display_flash(); ?>
  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <?php foreach ($errors as $er): ?><div><?= h($er) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header">Thông tin đơn</div>
        <div class="card-body">
          <div class="mb-1"><b>Mã đơn:</b> #<?= h($order['order_id']) ?></div>
          <div class="mb-1"><b>Ngày tạo:</b> <?= dt_vn($order['created_at']) ?></div>
          <div class="mb-1">
            <b>Trạng thái:</b>
            <?php
              $st = strtolower((string)($order['detail_status'] ?? 'pending'));
              $badge = ($st === 'paid') ? 'success' : (($st === 'pending') ? 'warning' : 'secondary');
            ?>
            <span class="badge bg-<?= $badge ?>"><?= h($st) ?></span>
          </div>
          <div class="mb-1"><b>Tổng tiền:</b> <?= money_vn($order['grand_total']) ?></div>
        </div>
      </div>

      <?php if ($items): ?>
      <div class="card mt-3">
        <div class="card-header">Sản phẩm</div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm mb-0">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Sản phẩm</th>
                  <th class="text-end">Đơn giá</th>
                  <th class="text-end">SL</th>
                  <th class="text-end">Thành tiền</th>
                </tr>
              </thead>
              <tbody>
                <?php $n=1; foreach ($items as $it): 
                  $line = (float)$it['unit_price'] * (int)$it['quantity'];
                ?>
                  <tr>
                    <td><?= $n++ ?></td>
                    <td><?= h($it['product_name'] ?: ('#'.$it['product_id'])) ?></td>
                    <td class="text-end"><?= money_vn($it['unit_price']) ?></td>
                    <td class="text-end"><?= (int)$it['quantity'] ?></td>
                    <td class="text-end"><?= money_vn($line) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-header">Khách hàng</div>
        <div class="card-body">
          <?php if (!empty($order['user_id'])): ?>
            <div><b>Tên:</b> <?= h($order['user_name']) ?></div>
            <div><b>Email:</b> <?= h($order['user_email']) ?></div>
          <?php else: ?>
            <div><b>Tên:</b> <?= h($order['detail_full_name'] ?: 'Khách lẻ') ?></div>
          <?php endif; ?>
          <?php if (!empty($order['detail_phone'])): ?>
            <div><b>Điện thoại:</b> <?= h($order['detail_phone']) ?></div>
          <?php endif; ?>
          <?php if (!empty($order['detail_address'])): ?>
            <div><b>Địa chỉ:</b> <?= h($order['detail_address']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card mt-3">
        <div class="card-header">Cập nhật trạng thái</div>
        <div class="card-body">
          <form method="post">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="update_status">
            <div class="input-group">
              <select name="status" class="form-select">
                <?php
                  $current = strtolower((string)($order['detail_status'] ?? 'pending'));
                  $opts = ['pending'=>'pending', 'paid'=>'paid', 'cod_pending'=>'cod_pending', 'completed'=>'completed', 'cancelled'=>'cancelled'];
                  foreach ($opts as $k=>$v):
                ?>
                  <option value="<?= h($k) ?>" <?= $current === $k ? 'selected':''; ?>><?= h($v) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-primary">Lưu</button>
            </div>
          </form>
        </div>
      </div>

      <a class="btn btn-secondary mt-3" href="orders.php">← Quay lại danh sách</a>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
