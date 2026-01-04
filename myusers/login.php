<?php
session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  ?>
  <!DOCTYPE html>
  <html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/style.css">
    <style>
      /* ===== Auth layout (mô phỏng YesStyle) ===== */
      .auth-wrap{max-width:440px;margin:40px auto;padding:0 16px}
      .brand-line{display:flex;align-items:center;gap:8px;font-weight:900;font-size:22px;margin-bottom:12px}
      .brand-dot{width:20px;height:20px;border-radius:6px;background:#22c55e;display:inline-block}
      .auth-card{background:#fff;border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow-1)}
      .tabs{display:flex;border-bottom:3px solid #22c55e}
      .tab{flex:1;text-align:center;padding:12px 8px;font-weight:900;cursor:pointer;opacity:.6}
      .tab.active{opacity:1;border-bottom:3px solid #22c55e}
      .auth-body{padding:20px}
      .social-row{display:flex;justify-content:center;gap:18px;margin:10px 0 2px}
      .social-row i{font-size:24px}
      .muted-center{color:#6b7280;text-align:center;margin:8px 0}
      .form-group{margin:10px 0}
      .form-group input{width:100%;padding:12px;border:1px solid var(--line);border-radius:10px}
      .btn-dark{width:100%;padding:12px;border-radius:10px;border:1px solid #111;background:#111;color:#fff;font-weight:900;cursor:pointer}
      .helper-row{display:flex;justify-content:space-between;gap:12px;margin-top:10px}
      .helper-row a{color:#374151}
      .foot-mini{margin-top:18px;text-align:center;color:#6b7280}
      .err, .ok{display:none;margin-top:10px;padding:10px;border-radius:10px;font-weight:700}
      .err{background:#fdecea;color:#b91c1c;border:1px solid #fecaca}
      .ok{background:#ecfdf5;color:#065f46;border:1px solid #bbf7d0}
    </style>
  </head>
  <body>
    <main class="auth-wrap">
      <div class="brand-line"><span class="brand-dot"></span> yessstyle</div>

      <div class="auth-card">
        <div class="tabs">
          <a class="tab" href="register.php">Mới</a>
          <div class="tab active">Thành viên</div>
        </div>
        <div class="auth-body">
          <div class="muted-center">Đăng nhập bằng</div>
          <div class="social-row" aria-hidden="true" title="Demo icon">
            <i class="fa-brands fa-facebook"></i>
            <i class="fa-brands fa-google"></i>
            <i class="fa-brands fa-paypal"></i>
            <i class="fa-brands fa-apple"></i>
            <i class="fa-brands fa-tiktok"></i>
          </div>
          <div class="muted-center">— hoặc dùng email —</div>

          <form id="login-form">
            <div class="form-group"><input type="email" name="email" placeholder="Địa chỉ email" required></div>
            <div class="form-group"><input type="password" name="password" placeholder="Mật khẩu" required></div>
            <button class="btn-dark" type="submit">ĐĂNG NHẬP</button>
            <div id="msg-ok" class="ok">Đăng nhập thành công! Đang chuyển hướng…</div>
            <div id="msg-err" class="err">Đăng nhập thất bại.</div>
          </form>

          <div class="helper-row">
            <a href="#">Quên mật khẩu?</a>
            <a href="register.php">Chưa có tài khoản?</a>
          </div>

          <div class="foot-mini">
            Bằng việc tiếp tục, bạn đồng ý với <a href="#">Điều khoản</a> & <a href="#">Quyền riêng tư</a>.
          </div>
        </div>
      </div>
    </main>

    <script>
      document.getElementById('login-form').addEventListener('submit', async (e)=>{
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        const ok = document.getElementById('msg-ok');
        const er = document.getElementById('msg-err');
        ok.style.display = 'none'; er.style.display = 'none';
        try{
          const res = await fetch('login.php', { method:'POST', body: fd });
          const data = await res.json();
          if (data.ok){
            ok.style.display='block';
            setTimeout(()=> location.href='index.php', 900);
          }else{
            er.textContent = data.error || 'Sai email/mật khẩu!'; er.style.display='block';
          }
        }catch(err){
          er.textContent = 'Lỗi kết nối: ' + err.message; er.style.display='block';
        }
      });
    </script>
  </body>
  </html>
  <?php
  exit;
}

header('Content-Type: application/json; charset=UTF-8');

$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? (string)$_POST['password'] : '';

if ($email === '' || $password === '') {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Thiếu email hoặc mật khẩu!']);
  exit;
}

try {
  // Bảng users
  $pdo->exec('CREATE TABLE IF NOT EXISTS users(
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

  $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = :email');
  $stmt->execute([':email' => $email]);
  $user = $stmt->fetch();

  if ($user && password_verify($password, $user['password_hash'])) {
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['email'] = $email;
    echo json_encode(['ok'=>true,'email'=>$email]);
  } else {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Sai email/mật khẩu!']);
  }
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>'Lỗi đăng nhập: '.$e->getMessage()]);
}
