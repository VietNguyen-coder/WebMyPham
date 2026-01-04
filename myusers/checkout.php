<?php
session_start();
require_once __DIR__ . '/db_connect.php';

/* =========================
   HELPERS
   ========================= */
function list_bank_logos(): array {
  $baseDir = __DIR__ . '/images/icon';
  $allowed = ['jpg','jpeg','png','gif','webp'];
  $out = [];
  if (!is_dir($baseDir)) return $out;
  $h = opendir($baseDir); if (!$h) return $out;
  while (($f = readdir($h)) !== false) {
    if ($f==='.'||$f==='..') continue;
    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
    if (!in_array($ext,$allowed,true)) continue;
    if (!preg_match('/(vcb|vietcom|tech|tpb|vp|bidv|mb|acb|ocb|vib|sacombank|vietin|mbank)/i',$f)) continue;
    $out['images/icon/'.$f] = true;
  }
  closedir($h);
  return array_keys($out);
}

/* =========================
   GET: HIỂN THỊ TRANG THANH TOÁN
   ========================= */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
  $userId = (int)$_SESSION['user_id'];

  // Tổng từ DB (nếu giỏ đã sync)
  $cartItems = [];
  $serverTotal = 0.0;
  try {
    $pdo->exec('CREATE TABLE IF NOT EXISTS carts (
      user_id INT NOT NULL,
      product_id VARCHAR(64) NOT NULL,
      quantity INT NOT NULL DEFAULT 1,
      PRIMARY KEY (user_id, product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

    $q = $pdo->prepare('SELECT c.product_id, c.quantity, p.name, p.price, COALESCE(p.image, p.image_url) AS image
                        FROM carts c JOIN products p ON p.product_id = c.product_id
                        WHERE c.user_id = :uid');
    $q->execute([':uid'=>$userId]);
    $cartItems = $q->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cartItems as $row) { $serverTotal += (float)$row['price'] * (int)$row['quantity']; }
  } catch (Throwable $e) { /* ignore */ }

  $banks = list_bank_logos();
  ?>
  <!DOCTYPE html>
  <html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="CSS/style.css">
    <style>
      .co-wrap{ max-width:1040px; margin:24px auto 48px; padding:0 24px; }
      .co-grid{ display:grid; grid-template-columns: 1fr 360px; gap:16px; }
      .panel{ background:#fff; border:1px solid var(--line); border-radius:14px; box-shadow: var(--shadow-1); padding:16px; }
      .panel h3{ margin:0 0 10px; font-size:1.1rem; font-weight:900; }
      .form-row{ display:grid; grid-template-columns:1fr 1fr; gap:10px; }
      .form-group{ margin:8px 0; }
      .form-group input, .form-group textarea, .form-group select{ width:100%; padding:10px; border:1px solid var(--line); border-radius:10px; }
      .pay-methods{ display:flex; gap:10px; }
      .bank-grid{ display:grid; grid-template-columns: repeat(5, 1fr); gap:10px; margin-top:10px; }
      .bank-item{ border:1px solid var(--line); border-radius:10px; padding:8px; text-align:center; cursor:pointer; background:#fbfdff; }
      .bank-item img{ max-width:100%; height:36px; object-fit:contain; }
      .bank-item.active{ outline:2px solid #2563eb; background:#eff6ff; }
      .sum-row{ display:flex; justify-content:space-between; margin:6px 0; }
      .sum-row.total{ font-weight:900; border-top:1px dashed var(--line); padding-top:6px; }

      /* client preview */
      .co-row{display:grid;grid-template-columns:72px 1fr 100px 72px;gap:10px;align-items:center;border-bottom:1px solid var(--line);padding:8px 0}
      .co-thumb{width:72px;height:72px;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#f3f4f6}
      .co-thumb img{width:100%;height:100%;object-fit:cover;display:block}
      .co-name{font-weight:700}
      .co-price{font-weight:900;text-align:right}
      .co-qty{text-align:right;color:#6b7280}

      @media (max-width:1024px){ .co-grid{ grid-template-columns:1fr; } .bank-grid{ grid-template-columns: repeat(3, 1fr); } }
      @media (max-width:520px){ .form-row{ grid-template-columns:1fr; } .bank-grid{ grid-template-columns: repeat(2, 1fr); } }
    </style>
  </head>
  <body>
    <header class="site-header">
      <div class="top-bar container"><div class="regions"><select><option>Việt Nam</option></select></div><div class="user-links"><a href="cart.php">Giỏ hàng</a></div></div>
      <div class="header-main container"><a class="logo" href="index.php">yessstyle</a></div>
    </header>

    <main class="co-wrap">
      <p style="margin: 8px 0 10px; color: var(--muted);"><a href="index.php">Trang chủ</a> / <a href="cart.php">Giỏ hàng</a> / <span>Thanh toán</span></p>
      <h1 style="font-size:1.6rem;font-weight:900;color:#111827;margin:8px 0 14px;">Thanh toán</h1>

      <form class="co-grid" method="post" action="checkout.php" id="checkout-form">
        <!-- gửi kèm giỏ hàng client nếu server chưa có -->
        <input type="hidden" name="client_cart" id="client_cart">

        <section class="panel">
          <h3>Thông tin khách hàng</h3>
          <div class="form-row">
            <div class="form-group"><input name="full_name" placeholder="Họ và tên" required></div>
            <div class="form-group"><input name="phone" placeholder="Số điện thoại" required></div>
          </div>
          <div class="form-row">
            <div class="form-group"><input type="email" name="email" placeholder="Email" required></div>
            <div class="form-group"><input name="address" placeholder="Địa chỉ nhận hàng" required></div>
          </div>
        </section>

        <aside class="panel">
          <h3>Phương thức thanh toán</h3>
          <div class="form-group pay-methods">
            <label><input type="radio" name="payment_method" value="online_banking" checked> Chuyển khoản ngân hàng</label>
            <label><input type="radio" name="payment_method" value="cod"> Thanh toán khi nhận (COD)</label>
          </div>

          <div id="bank-select" class="form-group">
            <div style="font-weight:700; margin:6px 0 4px;">Chọn ngân hàng</div>
            <input type="hidden" name="bank_code" id="bank_code">
            
            <!-- Thông tin thẻ ngân hàng -->
            <div id="bank-card-info" style="margin:10px 0; display:none;">
              <div class="form-group">
                <input type="text" name="card_number" id="card_number" placeholder="Số thẻ ngân hàng" pattern="[0-9]{16}" maxlength="16">
              </div>
              <div class="form-group">
                <input type="text" name="card_holder" id="card_holder" placeholder="Họ và tên chủ thẻ" style="text-transform:uppercase">
              </div>
              <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="form-group">
                  <input type="text" name="card_exp" id="card_exp" placeholder="Tháng/Năm hết hạn" pattern="(0[1-9]|1[0-2])\/[0-9]{2}" maxlength="5">
                </div>
                <div class="form-group">
                  <input type="password" name="card_cvv" id="card_cvv" placeholder="CVV" pattern="[0-9]{3,4}" maxlength="4">
                </div>
              </div>
            </div>

            <div class="bank-grid" id="bank-grid">
              <?php if ($banks) { foreach ($banks as $rel): 
                    $name = pathinfo($rel, PATHINFO_FILENAME); ?>
                <div class="bank-item"
                     data-bank="<?php echo htmlspecialchars(basename($rel)); ?>"
                     data-src="<?php echo htmlspecialchars($rel); ?>"
                     data-name="<?php echo htmlspecialchars(strtoupper($name)); ?>"
                     aria-label="<?php echo htmlspecialchars(strtoupper($name)); ?>">
                  <img src="<?php echo htmlspecialchars($rel); ?>" alt="" loading="lazy">
                </div>
              <?php endforeach; } else { ?>
                <div class="bank-item" data-bank="tech.png" data-src="images/icon/tech.png" data-name="TECHCOMBANK"><img src="images/icon/tech.png" alt="" loading="lazy"></div>
                <div class="bank-item" data-bank="vcb.png"  data-src="images/icon/vcb.png"  data-name="VIETCOMBANK"><img src="images/icon/vcb.png"  alt="" loading="lazy"></div>
                <div class="bank-item" data-bank="bidv.jpg" data-src="images/icon/bidv.jpg" data-name="BIDV"><img src="images/icon/bidv.jpg" alt="" loading="lazy"></div>
                <div class="bank-item" data-bank="mb.jpg"   data-src="images/icon/mb.jpg"   data-name="MB BANK"><img src="images/icon/mb.jpg" alt="" loading="lazy"></div>
                <div class="bank-item" data-bank="ocb.jpg"  data-src="images/icon/ocb.jpg"  data-name="OCB"><img src="images/icon/ocb.jpg" alt="" loading="lazy"></div>
              <?php } ?>
            </div>
            <div class="note-mini">Sau khi chọn ngân hàng, hệ thống sẽ hiển thị thông tin chuyển khoản.</div>
            <div id="bank-details" class="note-mini" style="margin-top:8px; display:none;"></div>
          </div>

          <div class="sum-row"><span>Vận chuyển</span><span>Tính khi xác nhận</span></div>
          <div class="sum-row total"><span>Tổng</span><span id="sum-total"><?php echo '$'.number_format($serverTotal,2); ?></span></div>

          <div class="form-group" style="margin-top:12px; display:flex; gap:8px;">
            <button class="btn-primary" type="submit">Hoàn tất thanh toán</button>
            <a class="btn-ghost" href="cart.php" id="btn-back-cart">Quay lại giỏ hàng</a>

          </div>
        </aside>
      </form>

      <!-- TÓM TẮT ĐƠN HÀNG (CLIENT PREVIEW – có ảnh & giá) -->
      <section class="panel" id="client-summary" style="margin-top:14px;">
        <h3>Tóm tắt đơn hàng</h3>
        <div id="client-items"></div>
      </section>
    </main>

    <footer class="site-footer"><div class="footer-main container"><div class="footer-brand-large"><p>YesStyle</p></div></div></footer>

    <script>
      (function(){
        /* ===== Bank select UI ===== */
        const grid = document.getElementById('bank-grid');
        const hidden = document.getElementById('bank_code');
        const details = document.getElementById('bank-details');
        const radios = document.querySelectorAll('input[name="payment_method"]');
        const bankCardInfo = document.getElementById('bank-card-info');
        const bankSelect = document.getElementById('bank-select');

        // Xử lý hiển thị/ẩn form thẻ ngân hàng
        radios.forEach(radio => {
          radio.addEventListener('change', function() {
            if (this.value === 'online_banking') {
              bankSelect.style.display = 'block';
              bankCardInfo.style.display = 'block';
            } else {
              bankSelect.style.display = 'none';
              bankCardInfo.style.display = 'none';
            }
          });
        });

        // Format số thẻ
        const cardNumber = document.getElementById('card_number');
        if (cardNumber) {
          cardNumber.addEventListener('input', function(e) {
            // Chỉ giữ lại số
            let value = this.value.replace(/\D/g, '');
            // Giới hạn 16 số
            value = value.substring(0, 16);
            this.value = value;
          });
        }

        // Format ngày hết hạn
        const cardExp = document.getElementById('card_exp');
        if (cardExp) {
          cardExp.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length >= 2) {
              value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            this.value = value;
          });
        }

        function selectBank(el){
          grid?.querySelectorAll('.bank-item').forEach(x=>x.classList.remove('active'));
          if (!el) return;
          el.classList.add('active');

          const code = el.getAttribute('data-bank') || '';   // ví dụ: mb.jpg
          const src  = el.getAttribute('data-src')  || '';   // đường dẫn ảnh
          hidden.value = code;

          // Tên đẹp từ tên file
          const bankNames = {
            'mb.jpg':'MB Quân đội','mb.png':'MB Quân đội',
            'vcb.png':'Vietcombank','vcb.jpg':'Vietcombank',
            'vp.jpg':'VPBank','vp.png':'VPBank',
            'tech.png':'Techcombank','tech.jpg':'Techcombank',
            'ocb.jpg':'TMCP Phương Đông','ocb.png':'TMCP Phương Đông',
            'bidv.jpg':'BIDV','bidv.png':'BIDV'
          };
          const niceName = bankNames[code.toLowerCase()] || code.replace(/\.[a-z]+$/i, '').toUpperCase();

          details.style.display = 'block';
          details.innerHTML =
            '<div style="display:flex;align-items:center;gap:10px;">' +
              (src ? ('<img src="'+src+'" alt="" style="height:28px;object-fit:contain;border:1px solid var(--line);border-radius:6px;padding:3px;background:#fff">') : '') +
              '<div><b>'+ niceName +'</b><br>' +
              'Thông tin chuyển khoản: CTK YesStyle Co., STK 0123456789</div>' +
            '</div>';
        }

        grid?.querySelectorAll('.bank-item').forEach(it=> it.addEventListener('click', ()=> selectBank(it)));
        function toggle(){
          const m = document.querySelector('input[name="payment_method"]:checked')?.value;
          document.getElementById('bank-select').style.display = (m==='online_banking') ? '' : 'none';
          if (m !== 'online_banking') hidden.value = '';
        }
        radios.forEach(r=> r.addEventListener('change', toggle));
        toggle();

        // Tự chọn bank đầu tiên khi phương thức là chuyển khoản
        function autoSelectIfNeeded(){
          const m = document.querySelector('input[name="payment_method"]:checked')?.value;
          if (m === 'online_banking' && !hidden.value) {
            const first = grid?.querySelector('.bank-item');
            if (first) selectBank(first);
          }
        }
        document.addEventListener('DOMContentLoaded', autoSelectIfNeeded);

        /* ===== Helpers ảnh / tiền / placeholder (Unicode-safe) ===== */
        function buildImgSrc(path){
          if(!path) return '';
          if(/^data:/.test(path) || /^(https?:)?\/\//i.test(path)) return path;
          if(path.startsWith('/')) return path;
          const dir = (location.pathname.replace(/\\/g,'/').replace(/\/[^\/]*$/, '') || '/');
          const base = dir.endsWith('/') ? dir : dir + '/';
          return base + path.replace(/^\/+/, '');
        }
        function b64EncodeUnicode(str){ return btoa(unescape(encodeURIComponent(str))); }
        const PLACEHOLDER = 'data:image/svg+xml;base64,' + b64EncodeUnicode(
          '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160">' +
          '<rect width="100%" height="100%" fill="#f3f4f6"/>' +
          '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" ' +
          'fill="#9ca3af" font-family="Arial" font-size="12">Không có ảnh</text>' +
          '</svg>'
        );
        function imageCandidates(pid, category){
          const cat = (category||'beauty').toLowerCase();
          return [
            `images/anh/${pid}.jpg`,
            `images/anh/${pid}.png`,
            `images/anh/${cat}/${pid}.jpg`,
            `images/anh/${cat}/${pid}.png`,
            `images/anh/${cat}/all.jpg`,
          ];
        }
        function setSmartImage(imgEl, primaryPath, pid, category){
          let queue = [];
          if (primaryPath) queue.push(primaryPath);
          if (pid) queue = queue.concat(imageCandidates(pid, category));
          let idx = 0;
          function tryNext(){ if (idx >= queue.length){ imgEl.src = PLACEHOLDER; return; } imgEl.src = buildImgSrc(queue[idx++]); }
          imgEl.onerror = tryNext; tryNext();
        }
        const money = n => '$' + Number(n||0).toFixed(2);

        /* ===== Đọc giỏ hàng client để preview & làm "phao" khi submit ===== */
        function readCheckoutCache(){
          let items = [];
          try{ const s = sessionStorage.getItem('checkout_items'); if (s) items = JSON.parse(s); }catch(e){}
          if (!items || !items.length){
            try{
              const l = localStorage.getItem('last_checkout_items') || localStorage.getItem('yessstyle_cart');
              if (l) items = JSON.parse(l);
            }catch(e){}
          }
          items = (items||[]).map(i=>({
            product_id: i.product_id || i.id,
            id:         i.product_id || i.id,
            name:       i.name || i.title || (i.product_id||''),
            brand:      i.brand || '',
            price:      Number(i.price ?? i.unit_price ?? 0),
            image:      i.image || '',
            category:   i.category || i.cat || 'beauty',
            quantity:   Math.max(1, Number(i.quantity||1))
          })).filter(x=>x.id);
          return items;
        }

        function renderClientSummary(){
          const box = document.getElementById('client-items');
          if (!box) return;
          const items = readCheckoutCache();
          if (!items.length){ box.innerHTML = '<div class="note-mini">Chưa có dữ liệu giỏ tạm.</div>'; return; }

          box.innerHTML = items.map(it => `
            <div class="co-row" data-id="${it.id}" data-category="${it.category}">
              <div class="co-thumb"><img alt="${(it.name||'').replace(/"/g,'&quot;')}"></div>
              <div class="co-name">${(it.name||'Sản phẩm')}</div>
              <div class="co-price">${money(it.price)}</div>
              <div class="co-qty">x${it.quantity||1}</div>
            </div>
          `).join('');

          box.querySelectorAll('.co-row').forEach((row, idx)=>{
            const img = row.querySelector('img');
            const it = items[idx];
            setSmartImage(img, it.image, it.id, it.category);
          });

          // nếu serverTotal đang 0, dùng tổng client để hiển thị cho đỡ trống
          const sumEl = document.getElementById('sum-total');
          const serverNow = parseFloat((sumEl?.textContent||'').replace(/[^0-9.]/g,'')) || 0;
          const calc = items.reduce((s,i)=> s + (Number(i.price||0)*Number(i.quantity||1)), 0);
          if (calc > 0 && serverNow === 0){
            sumEl.textContent = money(calc);
            try{
              sessionStorage.setItem('checkout_total', calc.toFixed(2));
              localStorage.setItem('last_checkout_total', calc.toFixed(2));
            }catch(e){}
          }
        }

        async function readLocalCart(){
          try{ const raw = localStorage.getItem('yessstyle_cart'); return raw ? JSON.parse(raw) : []; }catch(e){ return []; }
        }
        async function syncLocalToServer(){
          const items = await readLocalCart();
          if (!Array.isArray(items) || !items.length) return;
          try{
            for (const it of items){
              const pid = it.id || it.product_id; if (!pid) continue;
              const qty = Math.max(1, parseInt(it.quantity||1, 10));
              await fetch('api/cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'add', product_id: pid, quantity: qty })
              });
            }
          }catch(e){ /* ignore */ }
        }
        async function refreshTotals(){
          try{
            const rows = await fetch('cart_fetch.php').then(r=>r.json());
            const t = (Array.isArray(rows)?rows:[]).reduce((s,i)=> s + Number(i.price||0)*Number(i.quantity||0), 0);
            if (t > 0) {
              document.getElementById('sum-total').textContent = money(t);
              try{
                sessionStorage.setItem('last_checkout_total', String(Number(t).toFixed(2)));
                sessionStorage.setItem('cart_total', String(Number(t).toFixed(2)));
              }catch(e){}
            }
          }catch(e){ /* keep server-rendered total */ }
        }

        // Khởi tạo
        (async function init(){
          renderClientSummary();     // có ảnh + giá ngay
          autoSelectIfNeeded();      // đảm bảo có bank khi ck
          await syncLocalToServer(); // sync giỏ lên server (nếu có)
          await refreshTotals();     // cập nhật tổng từ DB
          sessionStorage.removeItem('last_checkout_total');
        })();

        /* ===== Submit: gửi kèm giỏ client + đảm bảo bank_code ===== */
        const form = document.getElementById('checkout-form');
        const clientCartInput = document.getElementById('client_cart');

        async function syncItemsToServer(items){
          for (const it of items){
            const pid = it.product_id || it.id; if (!pid) continue;
            const qty = Math.max(1, parseInt(it.quantity||1,10));
            await fetch('api/cart.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ action: 'add', product_id: pid, quantity: qty })
            });
          }
        }

        form?.addEventListener('submit', async (e)=>{
          e.preventDefault();
          const pm = document.querySelector('input[name="payment_method"]:checked')?.value;
          if (pm === 'online_banking' && !hidden.value) {
            const first = grid?.querySelector('.bank-item'); if (first) selectBank(first);
            if (!hidden.value) { alert('Vui lòng chọn ngân hàng để chuyển khoản.'); return; }
          }

          // nhét giỏ client vào hidden để server có "phao"
          const clientItems = readCheckoutCache().map(it=>({product_id: it.product_id||it.id, quantity: it.quantity||1})).filter(x=>x.product_id);
          clientCartInput.value = JSON.stringify(clientItems);

          try { await syncItemsToServer(clientItems); } catch(_) {}
          form.submit();
        });
      })();
    </script>
  </body>
  </html>
  <?php
  exit;
}

/* =========================
   POST: TẠO ĐƠN HÀNG
   ========================= */
/* =========================
   POST: TẠO ĐƠN HÀNG
   ========================= */
if (!isset($_SESSION['user_id'])) {
  http_response_code(401);
  ?>
  <!DOCTYPE html>
  <html lang="vi"><head><meta charset="UTF-8"><title>Lỗi</title><link rel="stylesheet" href="CSS/style.css"></head>
  <body><main class="co-wrap" style="max-width:760px;margin:40px auto; padding:0 24px;">
    <div class="panel" style="border:1px solid #fecaca;background:#fef2f2;border-radius:12px;padding:16px;">
      <h3 style="color:#b91c1c; margin:0 0 8px;">Bạn chưa đăng nhập</h3>
      <p>Vui lòng đăng nhập trước khi thanh toán.</p>
      <p><a class="btn-primary" href="login.php">Đăng nhập</a> <a class="btn-ghost" href="cart.php">Quay lại giỏ hàng</a></p>
    </div>
  </main></body></html>
  <?php
  exit;
}

$userId = (int)$_SESSION['user_id'];
$fullName = trim($_POST['full_name'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$email    = trim($_POST['email'] ?? '');
$address  = trim($_POST['address'] ?? '');
$method   = trim($_POST['payment_method'] ?? '');
$bankCode = trim($_POST['bank_code'] ?? '');

// validate cơ bản
if ($fullName==='' || $phone==='' || $email==='' || $address==='' ||
    !in_array($method, ['online_banking','cod'], true) ||
    ($method==='online_banking' && $bankCode==='')) {
  $err = ($method==='online_banking' && $bankCode==='')
    ? 'Vui lòng chọn ngân hàng khi chuyển khoản.'
    : 'Vui lòng điền đầy đủ thông tin bắt buộc và chọn phương thức thanh toán.';
  http_response_code(400);
  ?>
  <!DOCTYPE html>
  <html lang="vi"><head><meta charset="UTF-8"><title>Thiếu thông tin</title><link rel="stylesheet" href="CSS/style.css"></head>
  <body><main class="co-wrap" style="max-width:760px;margin:40px auto; padding:0 24px;">
    <div class="panel" style="border:1px solid var(--line);background:#fffbeb;border-radius:12px;padding:16px;">
      <h3 style="color:#92400e; margin:0 0 8px;">Không thể thanh toán</h3>
      <p><?php echo htmlspecialchars($err); ?></p>
      <p><a class="btn-primary" href="checkout.php">Quay lại thanh toán</a> <a class="btn-ghost" href="cart.php">Giỏ hàng</a></p>
    </div>
  </main></body></html>
  <?php
  exit;
}

try {
  // Bảo đảm bảng
  $pdo->exec('CREATE TABLE IF NOT EXISTS carts (
    user_id INT NOT NULL,
    product_id VARCHAR(64) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    PRIMARY KEY (user_id, product_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $pdo->exec('CREATE TABLE IF NOT EXISTS orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $pdo->exec('CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id VARCHAR(64) NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    INDEX(order_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $pdo->exec('CREATE TABLE IF NOT EXISTS order_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(64) NOT NULL,
    email VARCHAR(255) NOT NULL,
    address VARCHAR(500) NOT NULL,
    payment_method VARCHAR(64) NOT NULL,
    bank_code VARCHAR(128) NULL,
    status VARCHAR(64) NOT NULL DEFAULT "pending",
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX(order_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

  // ==== NHẬN GIỎ CLIENT (PHÒNG NGỪA CART RỖNG) ====
  $clientCartJson = $_POST['client_cart'] ?? '[]';
  $clientItems = json_decode($clientCartJson, true);
  if (!is_array($clientItems)) $clientItems = [];

  // Chuẩn hóa thành map pid => qty (đề phòng trùng)
  $clientMap = [];
  foreach ($clientItems as $ci) {
    $pid = trim((string)($ci['product_id'] ?? ''));
    if ($pid === '') continue;
    $q = max(1, (int)($ci['quantity'] ?? 1));
    $clientMap[$pid] = ($clientMap[$pid] ?? 0) + $q;
  }

  // Upsert clientMap vào carts (ngoài transaction để chắc chắn có sẵn dữ liệu)
  if (!empty($clientMap)) {
    $ins = $pdo->prepare('INSERT INTO carts (user_id, product_id, quantity)
                          VALUES (:uid, :pid, :q)
                          ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)');
    foreach ($clientMap as $pid => $q) {
      $ins->execute([':uid'=>$userId, ':pid'=>$pid, ':q'=>$q]);
    }
  }

  // ==== Lấy items từ carts sau khi upsert ====
  $stmt = $pdo->prepare('SELECT c.product_id, c.quantity, p.price
                         FROM carts c JOIN products p ON c.product_id = p.product_id
                         WHERE c.user_id = :uid');
  $stmt->execute([':uid'=>$userId]);
  $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

  // ==== FALLBACK: nếu vẫn rỗng, build items trực tiếp từ clientMap + bảng products ====
  if (!$items || !count($items)) {
    if (!empty($clientMap)) {
      // fetch giá theo danh sách pid
      $pids = array_keys($clientMap);
      // tránh IN quá dài
      $chunks = array_chunk($pids, 200);
      $items = [];
      foreach ($chunks as $chunk) {
        $place = implode(',', array_fill(0, count($chunk), '?'));
        $ps = $pdo->prepare('SELECT product_id, price FROM products WHERE product_id IN ('.$place.')');
        $ps->execute($chunk);
        $rows = $ps->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
          $pid = $r['product_id'];
          if (!isset($clientMap[$pid])) continue;
          $items[] = [
            'product_id' => $pid,
            'quantity'   => (int)$clientMap[$pid],
            'price'      => (float)$r['price']
          ];
        }
      }
    }
  }

  if (!$items || !count($items)) {
    http_response_code(400);
    echo 'Giỏ hàng trống!';
    exit;
  }

  // ==== Tạo đơn ====
  $pdo->beginTransaction();

  $total = 0; foreach ($items as $it) { $total += (float)$it['price'] * (int)$it['quantity']; }

  $stmt = $pdo->prepare('INSERT INTO orders (user_id, total) VALUES (:uid, :total)');
  $stmt->execute([':uid'=>$userId, ':total'=>$total]);
  $orderId = (int)$pdo->lastInsertId();

  $oi = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (:oid, :pid, :q, :price)');
  foreach ($items as $it) {
    $oi->execute([
      ':oid'=>$orderId,
      ':pid'=>$it['product_id'],
      ':q'  =>(int)$it['quantity'],
      ':price'=>(float)$it['price']
    ]);
  }

  $det = $pdo->prepare('INSERT INTO order_details (order_id, full_name, phone, email, address, payment_method, bank_code, status)
                        VALUES (:oid, :fn, :ph, :em, :ad, :pm, :bc, :st)');
  $det->execute([
    ':oid'=>$orderId, ':fn'=>$fullName, ':ph'=>$phone, ':em'=>$email, ':ad'=>$address,
    ':pm'=>$method, ':bc'=>$method==='online_banking'?$bankCode:null,
    ':st'=>$method==='online_banking'?'paid':'cod_pending'
  ]);

  // Xóa carts sau khi tạo đơn (chỉ xóa cho user này)
  $del = $pdo->prepare('DELETE FROM carts WHERE user_id = :uid');
  $del->execute([':uid'=>$userId]);

  $pdo->commit();

  unset($_SESSION['cart_total']);

  // map bank file -> tên đẹp
  $bankMapNice = [
    'mb.jpg'=>'MB Quân đội','mb.png'=>'MB Quân đội',
    'vcb.png'=>'Vietcombank','vcb.jpg'=>'Vietcombank',
    'vp.jpg'=>'VPBank','vp.png'=>'VPBank',
    'tech.png'=>'Techcombank','tech.jpg'=>'Techcombank',
    'ocb.jpg'=>'TMCP Phương Đông','ocb.png'=>'TMCP Phương Đông',
    'bidv.jpg'=>'BIDV','bidv.png'=>'BIDV'
  ];
  $bankNice = $method==='online_banking'
    ? ($bankMapNice[strtolower($bankCode)] ?? preg_replace('/\.[a-z]+$/i','',$bankCode))
    : '';

  // ===== SUCCESS PAGE =====
  ?>
  <!DOCTYPE html>
  <html lang="vi">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoàn tất đặt hàng</title>
    <link rel="stylesheet" href="CSS/style.css">
    <style>
      :root{ --ok:#16a34a; --muted:#6b7280; --line:#e5e7eb; }
      body{ background:#f8fafc; }
      .center-wrap{ min-height:80vh; display:grid; place-items:center; padding:24px; }
      .card{
        width:min(720px, 92vw); background:#fff; border:1px solid var(--line);
        border-radius:16px; box-shadow:0 8px 30px rgba(0,0,0,.06); padding:28px;
      }
      .top{ display:flex; gap:16px; align-items:center; margin-bottom:12px; }
      .chk{
        width:52px; height:52px; border-radius:50%;
        display:grid; place-items:center; background:#dcfce7; color:#166534;
      }
      h1{ margin:0; font-size:1.6rem; }
      .lead{ margin:2px 0 0; color:var(--muted); }
      .grid{ display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:18px; }
      .panel{ border:1px solid var(--line); border-radius:12px; padding:14px; background:#fbfdff; }
      .row{ display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px dashed var(--line); }
      .row:last-child{ border-bottom:none; }
      .label{ color:var(--muted); }
      .total{ font-weight:900; font-size:1.1rem; }
      .actions{ display:flex; gap:10px; flex-wrap:wrap; margin-top:18px; }
      .btn{
        padding:12px 16px; border-radius:10px; font-weight:800; text-decoration:none; display:inline-block;
        border:1px solid var(--line); background:#fff; color:#111827;
      }
      .btn-primary{ background:#ec4899; color:#fff; border-color:#ec4899; }
      .order-code{ font-weight:900; }
      @media (max-width:680px){ .grid{ grid-template-columns:1fr; } }
    </style>
  </head>
  <body>
    <main class="center-wrap">
      <section class="card">
        <div class="top">
          <div class="chk">
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M20 6L9 17l-5-5"/>
            </svg>
          </div>
          <div>
            <h1>
              <?php if ($method==='cod'): ?>
                Đơn hàng của bạn đã được đặt thành công
              <?php else: ?>
                Bạn đã thanh toán thành công
              <?php endif; ?>
            </h1>
            <p class="lead">Mã đơn hàng: <span class="order-code">#<?= htmlspecialchars((string)$orderId) ?></span></p>
          </div>
        </div>

        <div class="grid">
          <div class="panel">
            <div class="row"><span class="label">Tổng thanh toán</span><span class="total">$<?= number_format((float)$total,2) ?></span></div>
            <div class="row"><span class="label">Phương thức</span>
              <span><?= $method==='cod' ? 'COD (thanh toán khi nhận)' : 'Chuyển khoản ngân hàng' ?></span>
            </div>
            <?php if ($method==='online_banking'): ?>
              <div class="row"><span class="label">Ngân hàng</span><span><?= htmlspecialchars($bankNice) ?></span></div>
            <?php endif; ?>
          </div>

          <div class="panel">
            <div class="row"><span class="label">Người nhận</span><span><?= htmlspecialchars($fullName) ?></span></div>
            <div class="row"><span class="label">SĐT</span><span><?= htmlspecialchars($phone) ?></span></div>
            <div class="row"><span class="label">Email</span><span><?= htmlspecialchars($email) ?></span></div>
            <div class="row"><span class="label">Địa chỉ</span><span style="text-align:right; max-width:60%;"><?= htmlspecialchars($address) ?></span></div>
          </div>
        </div>

        <div class="actions">
          <a class="btn-primary btn" href="index.php">Tiếp tục mua sắm</a>
          <a class="btn-ghost" href="cart.php?after=order">Xem giỏ hàng</a>
        </div>
      </section>
    </main>
              
  <script>
(function () {
  const form   = document.getElementById('checkout-form');
  const grid   = document.getElementById('bank-grid');
  const hidden = document.getElementById('bank_code');

  // --- đã có sẵn trong file của bạn ---
  async function readLocalCart(){
    try{ const raw = localStorage.getItem('yessstyle_cart'); return raw ? JSON.parse(raw) : []; }catch(e){ return []; }
  }
  async function syncLocalToServer(){
    const items = await readLocalCart();
    if (!Array.isArray(items) || !items.length) return;
    try{
      for (const it of items){
        const pid = it.id || it.product_id; if (!pid) continue;
        const qty = Math.max(1, parseInt(it.quantity||1, 10));
        await fetch('api/cart.php', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'add', product_id: pid, quantity: qty })
        });
      }
    }catch(e){ /* ignore */ }
  }
  async function fetchServerCartRows(){
    try{ const res = await fetch('cart_fetch.php'); return await res.json(); }catch(e){ return []; }
  }

  function toggle(){
    const m = document.querySelector('input[name="payment_method"]:checked')?.value;
    document.getElementById('bank-select').style.display = (m==='online_banking') ? '' : 'none';
  }
  function selectBank(el){
    grid?.querySelectorAll('.bank-item').forEach(x=>x.classList.remove('active'));
    if (!el) return;
    el.classList.add('active');
    const code = el.getAttribute('data-bank')||'';
    const src  = el.getAttribute('data-src') || '';
    hidden.value = code;

    const bankNames = {
      'mb.jpg':'MB Quân đội','mb.png':'MB Quân đội',
      'vcb.png':'Vietcombank','vcb.jpg':'Vietcombank',
      'vp.jpg':'VPBank','vp.png':'VPBank',
      'tech.png':'Techcombank','tech.jpg':'Techcombank',
      'ocb.jpg':'TMCP Phương Đông','ocb.png':'TMCP Phương Đông',
      'bidv.jpg':'BIDV','bidv.png':'BIDV'
    };
    const niceName = bankNames[code.toLowerCase()] || code.replace(/\.[a-z]+$/i,'').toUpperCase();
    const details = document.getElementById('bank-details');
    details.style.display = 'block';
    details.innerHTML =
      '<div style="display:flex;align-items:center;gap:10px;">' +
        (src ? ('<img src="'+src+'" alt="" style="height:28px;object-fit:contain;border:1px solid var(--line);border-radius:6px;padding:3px;background:#fff">') : '') +
        '<div><b>'+ niceName +'</b><br>Thông tin chuyển khoản: CTK YesStyle Co., STK 0123456789</div>' +
      '</div>';
  }
  function autoSelectIfNeeded(){
    const m = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (m === 'online_banking' && !hidden.value) {
      const first = grid?.querySelector('.bank-item');
      if (first) selectBank(first);
    } else if (m === 'cod') {
      hidden.value = '';
    }
  }
  grid?.querySelectorAll('.bank-item').forEach(it => it.addEventListener('click', ()=> selectBank(it)));
  document.querySelectorAll('input[name="payment_method"]').forEach(r=>{
    r.addEventListener('change', ()=>{ toggle(); autoSelectIfNeeded(); });
  });
  document.addEventListener('DOMContentLoaded', ()=>{ toggle(); autoSelectIfNeeded(); });

  // ------ CHẶN SUBMIT: ĐỒNG BỘ -> KIỂM TRA -> SUBMIT ------
  form?.addEventListener('submit', async (e)=>{
    e.preventDefault();

    // 1) Đảm bảo ngân hàng (nếu CK NH)
    const m = document.querySelector('input[name="payment_method"]:checked')?.value;
    if (m === 'online_banking' && !hidden.value) {
      const first = grid?.querySelector('.bank-item');
      if (first) selectBank(first);
      if (!hidden.value) {
        alert('Vui lòng chọn ngân hàng để chuyển khoản.');
        return;
      }
    }

    // 2) Đồng bộ localStorage -> server carts
    await syncLocalToServer();

    // 3) Kiểm tra lại server có dòng hay chưa (đúng user hiện tại)
    const rows = await fetchServerCartRows();
    if (!Array.isArray(rows) || rows.length === 0) {
      alert('Hệ thống chưa nhận được giỏ hàng. Vui lòng đợi 1–2 giây và bấm lại.');
      return;
    }

    // 4) Submit thật
    form.submit();
  });
})();
(function(){
    const backBtn = document.getElementById('btn-back-cart');
    backBtn?.addEventListener('click', async (e)=>{
      e.preventDefault();
      try {
        // Xoá giỏ server theo user đang đăng nhập
        await fetch('api/cart.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'clear' })
        });
      } catch(e){}

      // Xoá giỏ client & cache tạm
  try{
      localStorage.removeItem('yessstyle_cart');
      localStorage.removeItem('last_checkout_items');   // <- thêm
      localStorage.removeItem('last_checkout_total');   // <- thêm
      if (typeof sessionStorage!== 'undefined'){
        sessionStorage.removeItem('cart_total');
        sessionStorage.removeItem('last_checkout_total');
        sessionStorage.removeItem('checkout_items');     // <- thêm
      }
      var el = document.getElementById('cart-count'); if (el) el.textContent = '0';
    }catch(e){}
  })();

      // Điều hướng về giỏ
      location.href = 'cart.php';
    });
  
</script>

  </body>
  </html>
  <?php

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  http_response_code(500);
  echo 'Lỗi thanh toán: ' . $e->getMessage();
}
