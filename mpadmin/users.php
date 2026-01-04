<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$errors = [];
$csrf = generate_csrf();

// Lấy danh sách role để render form
$roles = $pdo->query("SELECT id, name FROM roles ORDER BY id")->fetchAll(PDO::FETCH_KEY_PAIR);
// Nếu chưa có roles, fallback đơn giản
if (!$roles) { $roles = [1=>'admin', 2=>'user']; }

// ==============================
// THÊM NGƯỜI DÙNG (bảng users)
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        $errors[] = 'CSRF không hợp lệ. Hãy tải lại trang và thử lại.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role_id  = (int)($_POST['role_id'] ?? 2);
        if ($username === '' || $email === '') {
            $errors[] = 'Vui lòng nhập đầy đủ Tên đăng nhập và Email.';
        } else {
            try {
                $pwdhash = password_hash('123456', PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO users (role_id, username, email, password_hash, is_active)
                    VALUES (?, ?, ?, ?, 1)
                ");
                $stmt->execute([$role_id, $username, $email, $pwdhash]);

                flash('success', 'Thêm người dùng thành công (mật khẩu mặc định: 123456).');
                header('Location: users.php'); exit;
            } catch (Throwable $e) {
                $errors[] = 'Lỗi thêm: ' . $e->getMessage();
            }
        }
    }
}

// ==============================
// SỬA NGƯỜI DÙNG (bảng users)
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        $errors[] = 'CSRF không hợp lệ khi sửa.';
    } else {
        $id       = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $role_id  = (int)($_POST['role_id'] ?? 2);
        $resetpwd = isset($_POST['resetpwd']);

        if ($id <= 0 || $username === '' || $email === '') {
            $errors[] = 'Thiếu dữ liệu khi sửa người dùng.';
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, role_id=? WHERE id=?");
                $stmt->execute([$username, $email, $role_id, $id]);

                if ($resetpwd) {
                    $hash = password_hash('123456', PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash, $id]);
                }

                $pdo->commit();
                flash('success', 'Cập nhật người dùng thành công' . ($resetpwd ? ' (đã đặt lại mật khẩu 123456)' : ''));
                header('Location: users.php'); exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Lỗi sửa: ' . $e->getMessage();
            }
        }
    }
}

// ==============================
// XÓA NGƯỜI DÙNG (bảng users)
// ==============================
if (isset($_GET['delete'], $_GET['csrf'])) {
    if (!verify_csrf($_GET['csrf'])) {
        $errors[] = 'CSRF không hợp lệ khi xóa.';
    } else {
        $id = (int)$_GET['delete'];
        if ($id > 0) {
            try {
                // Chú ý: FK orders.user_id ON DELETE CASCADE (theo dump)
                $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
                flash('success', 'Đã xóa người dùng.');
                header('Location: users.php'); exit;
            } catch (Throwable $e) {
                $errors[] = 'Không thể xóa: ' . $e->getMessage();
            }
        }
    }
}

// ==============================
/* DANH SÁCH NGƯỜI DÙNG + role + THỐNG KÊ ĐƠN HÀNG
   - Bảng users (chuẩn theo dump)
   - roles: ánh xạ role_id → name
   - orders: COUNT(o.order_id), MAX(o.created_at)
*/
try {
    $users = $pdo->query("
        SELECT u.id, u.role_id, u.username, u.email, u.is_active, u.created_at,
               r.name AS role_name,
               COUNT(o.order_id) AS orders_count,
               MAX(o.created_at) AS last_order_at
        FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        LEFT JOIN orders o ON o.user_id = u.id
        GROUP BY u.id
        ORDER BY u.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $errors[] = 'Lỗi lấy danh sách: ' . $e->getMessage();
    $users = [];
}

include 'includes/header.php';
?>
<div class="container mt-4">
    <h2>Quản lý Người Dùng</h2>

    <?php display_flash(); ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $er): ?><div><?= h($er) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Form thêm -->
    <form method="post" class="card p-3 mb-3">
        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
        <input type="hidden" name="action" value="add">
        <div class="row g-2">
            <div class="col-md-3">
                <input name="username" class="form-control" placeholder="Tên đăng nhập" required>
            </div>
            <div class="col-md-4">
                <input name="email" type="email" class="form-control" placeholder="Email" required>
            </div>
            <div class="col-md-3">
                <select name="role_id" class="form-control">
                    <?php foreach ($roles as $rid => $rname): ?>
                        <option value="<?= (int)$rid ?>"><?= h($rname) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100">Thêm</button>
            </div>
        </div>
        <div class="form-text mt-1">Mật khẩu mặc định là <b>123456</b>.</div>
    </form>

    <!-- Danh sách -->
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên đăng nhập</th>
                    <th>Email</th>
                    <th>Quyền</th>
                    <th>Hoạt động</th>
                    <th>Số đơn</th>
                    <th>Lần mua gần nhất</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$users): ?>
                    <tr><td colspan="9" class="text-center">Chưa có người dùng.</td></tr>
                <?php else: foreach ($users as $u): ?>
                    <tr>
                        <td><?= h($u['id']) ?></td>
                        <td><?= h($u['username']) ?></td>
                        <td><?= h($u['email']) ?></td>
                        <td><?= h($u['role_name'] ?? ('#'.$u['role_id'])) ?></td>
                        <td><?= $u['is_active'] ? '✓' : '✗' ?></td>
                        <td><?= (int)$u['orders_count'] ?></td>
                        <td><?= h($u['last_order_at'] ?: '-') ?></td>
                        <td><?= h($u['created_at']) ?></td>
                        <td>
                            <!-- Sửa -->
                            <button class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editModal"
                                    data-id="<?= h($u['id']) ?>"
                                    data-username="<?= h($u['username']) ?>"
                                    data-email="<?= h($u['email']) ?>"
                                    data-role_id="<?= h($u['role_id']) ?>">Sửa</button>
                            <!-- Xóa -->
                            <a href="users.php?delete=<?= h($u['id']) ?>&csrf=<?= h($csrf) ?>"
                               onclick="return confirm('Xóa người dùng này?')"
                               class="btn btn-sm btn-outline-danger">Xóa</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal sửa -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="edit-id">
      <div class="modal-header">
        <h5 class="modal-title">Sửa người dùng</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
            <label class="form-label">Tên đăng nhập</label>
            <input name="username" id="edit-username" class="form-control" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Email</label>
            <input name="email" id="edit-email" type="email" class="form-control" required>
        </div>
        <div class="mb-2">
            <label class="form-label">Quyền</label>
            <select name="role_id" id="edit-role_id" class="form-select">
                <?php foreach ($roles as $rid => $rname): ?>
                    <option value="<?= (int)$rid ?>"><?= h($rname) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-check mt-2">
            <input type="checkbox" name="resetpwd" class="form-check-input" id="edit-resetpwd">
            <label for="edit-resetpwd" class="form-check-label">Đặt lại mật khẩu (123456)</label>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary">Lưu</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  var editModal = document.getElementById('editModal');
  if (!editModal) return;
  editModal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;
    document.getElementById('edit-id').value = button.getAttribute('data-id');
    document.getElementById('edit-username').value = button.getAttribute('data-username');
    document.getElementById('edit-email').value = button.getAttribute('data-email');
    document.getElementById('edit-role_id').value = button.getAttribute('data-role_id');
    document.getElementById('edit-resetpwd').checked = false;
  });
});
</script>

<?php include 'includes/footer.php'; ?>
