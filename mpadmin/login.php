<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verify_csrf($_POST['csrf'] ?? '')) {
        flash('error', 'CSRF không hợp lệ');
    } elseif ($email === '' || $password === '') {
        flash('error', 'Vui lòng nhập đầy đủ');
    } elseif (login($email, $password)) {
        header('Location: index.php');
        exit;
    } else {
        flash('error', 'Sai email hoặc mật khẩu');
    }
}

$csrf = generate_csrf();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .login-box { width: 380px; background: white; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); overflow: hidden; }
        .login-header { background: #0d6efd; color: white; padding: 20px; text-align: center; font-weight: 600; }
        .login-body { padding: 30px; }
        .form-control { border-radius: 8px; }
        .btn-primary { background: #0d6efd; border: none; border-radius: 8px; padding: 12px; }
        .hint { font-size: 0.9em; color: #6c757d; text-align: center; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-header">
            <h4>MPAdmin</h4>
        </div>
        <div class="login-body">
            <?php display_flash(); ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

                <div class="mb-3">
                    <label class="form-label fw-bold">Email đăng nhập</label>
                    <input 
                        type="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="Nhập email" 
                        autocomplete="off" 
                        required 
                        autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold">Mật khẩu</label>
                    <input 
                        type="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="Nhập mật khẩu" 
                        autocomplete="new-password" 
                        required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Đăng nhập</button>
            </form>

            <!-- Gợi ý an toàn (chỉ khi dev, có thể xóa sau) -->
            <!-- <div class="hint">
                Dùng: <code>admin@yesstyle.com</code> / <code>123</code>
            </div> -->
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>