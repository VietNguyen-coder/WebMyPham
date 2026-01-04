<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

require_admin();
mysqli_report(MYSQLI_REPORT_OFF);
$conn->set_charset('utf8mb4');

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$csrf = generate_csrf_token();

/* create table if not exists (an toàn) */
$conn->query("
CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(255) NOT NULL,
  email VARCHAR(255) DEFAULT NULL,
  phone VARCHAR(50) DEFAULT NULL,
  address VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

/* POST */
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf_token($_POST['csrf'] ?? '')) {
        flash('error','CSRF token không hợp lệ.');
        header('Location: customers.php'); exit;
    }

    $act  = $_POST['action'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['full_name'] ?? '');
    $email= trim($_POST['email'] ?? '');
    $phone= trim($_POST['phone'] ?? '');
    $addr = trim($_POST['address'] ?? '');

    if ($act==='add') {
        if ($name===''){ flash('error','Vui lòng nhập họ tên.'); header('Location: customers.php'); exit; }
        $st=$conn->prepare("INSERT INTO customers(full_name,email,phone,address) VALUES (?,?,?,?)");
        $st->bind_param('ssss',$name,$email,$phone,$addr);
        $ok=$st->execute(); $newId=$conn->insert_id; $st->close();
        if ($ok && function_exists('audit')) audit($conn,'create','customer',(string)$newId,json_encode(['name'=>$name]));
        flash($ok?'success':'error', $ok?'Đã thêm khách hàng.':'Không thể thêm khách hàng.');
        header('Location: customers.php'); exit;
    }
    if ($act==='edit' && $id>0) {
        if ($name===''){ flash('error','Vui lòng nhập họ tên.'); header('Location: customers.php'); exit; }
        $st=$conn->prepare("UPDATE customers SET full_name=?, email=?, phone=?, address=? WHERE id=?");
        $st->bind_param('ssssi',$name,$email,$phone,$addr,$id);
        $ok=$st->execute(); $st->close();
        if ($ok && function_exists('audit')) audit($conn,'update','customer',(string)$id,json_encode(['name'=>$name]));
        flash($ok?'success':'error', $ok?'Đã cập nhật khách hàng.':'Không thể cập nhật khách hàng.');
        header('Location: customers.php'); exit;
    }
    if ($act==='delete' && $id>0) {
        $st=$conn->prepare("DELETE FROM customers WHERE id=?");
        $st->bind_param('i',$id);
        $ok=$st->execute(); $st->close();
        if ($ok && function_exists('audit')) audit($conn,'delete','customer',(string)$id);
        flash($ok?'success':'error', $ok?'Đã xoá khách hàng.':'Không thể xoá khách hàng.');
        header('Location: customers.php'); exit;
    }
}

/* list */
$rows=[];
$rs=$conn->query("SELECT id,full_name,email,phone,address,created_at FROM customers ORDER BY id DESC");
if($rs){ while($r=$rs->fetch_assoc()) $rows[]=$r; $rs->close(); }

include __DIR__ . '/includes/header.php';
?>
<div class="main-container">
  <?php display_alert(); ?>

  <div class="dashboard-section">
    <h2>👤 Khách hàng</h2>
    <div class="form-actions" style="margin-bottom:12px;">
      <a class="btn btn-primary" href="javascript:void(0)"
         onclick="
           document.getElementById('cAction').value='add';
           document.getElementById('cId').value='';
           document.getElementById('cName').value='';
           document.getElementById('cEmail').value='';
           document.getElementById('cPhone').value='';
           document.getElementById('cAddr').value='';
           (window.AdminPanel?AdminPanel.openModal('custModal'):(document.getElementById('custModal').style.display='block'));
         ">+ Thêm khách hàng</a>
    </div>

    <div class="table-container">
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:80px">ID</th>
            <th>Họ tên</th>
            <th>Email</th>
            <th>Điện thoại</th>
            <th>Địa chỉ</th>
            <th style="width:200px">Thao tác</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="6" class="text-center">Chưa có khách hàng.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td>#<?= (int)$r['id'] ?></td>
              <td><?= e($r['full_name']) ?></td>
              <td><?= e($r['email']) ?></td>
              <td><?= e($r['phone']) ?></td>
              <td><?= nl2br(e($r['address'])) ?></td>
              <td>
                <a class="btn btn-secondary btn-sm" href="javascript:void(0)"
                   onclick="
                     document.getElementById('cAction').value='edit';
                     document.getElementById('cId').value='<?= (int)$r['id'] ?>';
                     document.getElementById('cName').value='<?= e($r['full_name']) ?>';
                     document.getElementById('cEmail').value='<?= e($r['email']) ?>';
                     document.getElementById('cPhone').value='<?= e($r['phone']) ?>';
                     document.getElementById('cAddr').value=`<?= e($r['address']) ?>`;
                     (window.AdminPanel?AdminPanel.openModal('custModal'):(document.getElementById('custModal').style.display='block'));
                   ">Sửa</a>

                <form method="post" action="customers.php" style="display:inline" onsubmit="return confirm('Xoá khách hàng này?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <button class="btn btn-danger btn-sm">Xoá</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- modal -->
<div id="custModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="(window.AdminPanel?AdminPanel.closeModal('custModal'):(document.getElementById('custModal').style.display='none'))">&times;</span>
    <h3>Khách hàng</h3>
    <form method="post" action="customers.php" class="grid">
      <input type="hidden" id="cAction" name="action" value="add">
      <input type="hidden" id="cId" name="id" value="">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="form-group">
        <label>Họ tên</label>
        <input class="form-control" id="cName" name="full_name" required>
      </div>
      <div class="form-group">
        <label>Email</label>
        <input class="form-control" id="cEmail" name="email" type="email">
      </div>
      <div class="form-group">
        <label>Điện thoại</label>
        <input class="form-control" id="cPhone" name="phone">
      </div>
      <div class="form-group">
        <label>Địa chỉ</label>
        <textarea class="form-control" id="cAddr" name="address" rows="3"></textarea>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary">Lưu</button>
        <a class="btn btn-secondary" href="javascript:void(0)"
           onclick="(window.AdminPanel?AdminPanel.closeModal('custModal'):(document.getElementById('custModal').style.display='none'))">Huỷ</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
