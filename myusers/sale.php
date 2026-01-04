<?php /* sale.php — Trang Giảm giá (2 gradient + 1 đỏ), menu như trang chủ, ảnh thật + countdown */ ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Giảm giá - YesStyle</title>

  <!-- Icons & CSS chung -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="CSS/style.css">

  <style>
    /* ====== SALE page local styles (nhẹ) ====== */
    .sale-wrap{ max-width:1240px; margin:18px auto 40px; padding:0 24px; }
    .sale-row{ display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-top:16px; }
    .sale-panel{
      border-radius:14px; overflow:hidden;
      border:1px solid var(--line);
      box-shadow: var(--shadow-1);
      padding:14px;
    }
    .sale-panel .head{
      display:flex; align-items:center; justify-content:space-between;
      margin-bottom:10px; color:#111827; font-weight:900;
    }
    .sale-panel .head .ttl{ font-size:1.05rem; letter-spacing:.2px; }
    .sale-grid{ display:grid; grid-template-columns: repeat(4, 1fr); gap:10px; }
    .sale-item{
      position:relative; display:flex; align-items:flex-end; justify-content:center;
      background:#fff; border:1px solid var(--line); border-radius:12px; overflow:hidden;
      aspect-ratio:1/1; color:#111; text-align:center;
      transition: transform .12s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .sale-item img{ width:100%; height:100%; object-fit:cover; }
    .sale-item span{
      position:absolute; left:8px; bottom:8px; right:8px;
      display:block; background:rgba(255,255,255,.92);
      padding:6px 8px; border-radius:10px; font-weight:800; font-size:.92rem;
      border:1px solid var(--line);
    }
    .sale-item:hover{ transform: translateY(-2px); box-shadow: var(--shadow-2); border-color:#ffd1e6; }

    .sale-cta{ text-align:center; margin-top:10px; }
    .sale-cta .btn-primary{ border-radius:999px; padding:8px 14px; }

    /* 2 khối gradient trên */
    .sale-gradient-1{ background: linear-gradient(135deg,#9333ea,#22d3ee); }
    .sale-gradient-2{ background: linear-gradient(135deg,#22c55e,#f59e0b); }

    .badge-pill{ background:rgba(255,255,255,.2); border:1px solid rgba(255,255,255,.45); border-radius:999px; padding:4px 8px; color:#fff; }
    .badge-pill .slot{ min-width:18px; display:inline-block; text-align:center; font-variant-numeric: tabular-nums; }

    /* Khối đỏ dưới (clearance) */
    .sale-red{
      background: #ef4444;
      color:#fff;
      padding:16px;
      border-radius:14px;
      border:1px solid rgba(255,255,255,.2);
      box-shadow: var(--shadow-1);
      margin-top:18px;
    }
    .sale-red .head{ color:#fff; }
    .sale-red .sale-item span{ background: rgba(255,255,255,.95); }

    @media (max-width:1024px){
      .sale-grid{ grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width:768px){
      .sale-row{ grid-template-columns: 1fr; }
      .sale-grid{ grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width:520px){
      .sale-grid{ grid-template-columns: 1fr 1fr; }
    }
  </style>
</head>
<body>

  <!-- ================ HEADER (giống trang chủ) ================ -->
  <header class="site-header">
    <div class="top-bar container">
      <div class="regions">
        <select aria-label="Quốc gia/khu vực">
          <option>Việt Nam</option>
          <option>Hoa Kỳ</option>
        </select>
      </div>
      <div class="user-links">
        <a href="#" onclick="openModal('authModal')">Đăng nhập</a>
        <a href="cart.php">Giỏ hàng <span id="cart-count">0</span></a>
      </div>
    </div>

    <div class="header-main container">
      <a class="logo" href="index.php">yessstyle</a>

      <nav class="nav-menu">
        <button class="hamburger" id="nav-toggle" aria-label="Mở menu"><i class="fas fa-bars"></i></button>

        <ul id="main-menu" class="menu-list">
          <!-- ========= MỸ PHẨM ========= -->
          <li class="dropdown mega">
            <button class="dropdown-toggle" data-cat="beauty">Mỹ phẩm</button>
            <div class="mega-panel">
              <div class="mega-col">
                <h3 class="mega-title">Bắt đầu ở đây</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=beauty&sub=new">Hàng mới</a></li>
                  <li><a href="category.php?category=beauty&sub=instock">Sẵn hàng</a></li>
                  <li><a href="category.php?category=beauty&sub=bestsellers">Bán chạy</a></li>
                  <li><a href="category.php?category=beauty&sub=flash">Giảm chớp nhoáng</a></li>
                  <li><a href="category.php?category=beauty&sub=valuesets">Bộ quà tặng &amp; ưu đãi</a></li>
                  <li><a href="category.php?category=beauty&sub=clearance">Xả hàng</a></li>
                  <li><a href="category.php?category=beauty&sub=all">Tất cả mỹ phẩm</a></li>
                </ul>
              </div>
              <div class="mega-col">
                <h3 class="mega-title">Trang điểm</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=beauty&sub=cheeks">Má</a></li>
                  <li><a href="category.php?category=beauty&sub=eyes">Mắt</a></li>
                  <li><a href="category.php?category=beauty&sub=face">Khuôn mặt</a></li>
                  <li><a href="category.php?category=beauty&sub=lips">Môi</a></li>
                </ul>
                <h3 class="mega-title" style="margin-top:14px;">Chăm sóc cơ thể</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=beauty&sub=bathshower">Tắm &amp; gội</a></li>
                  <li><a href="category.php?category=beauty&sub=bodymoist">Dưỡng thể</a></li>
                  <li><a href="category.php?category=beauty&sub=deodorants">Khử mùi</a></li>
                </ul>
                <h3 class="mega-title" style="margin-top:14px;">Chăm sóc tóc</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=beauty&sub=hairtreat">Ủ &amp; phục hồi tóc</a></li>
                  <li><a href="category.php?category=beauty&sub=shampoos">Dầu gội</a></li>
                </ul>
              </div>
              <div class="mega-col mega-media">
                <img src="images/anh/rg2.jpg" alt="Xu hướng làm đẹp"
                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0nMTAwJyBoZWlnaHQ9JzEwMCcgeG1sbnM9J2h0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnJz48cmVjdCB3aWR0aD0nMTAwJScgaGVpZ2h0PScxMDAlJyBmaWxsPScjZjNmNGY2Jy8+PC9zdmc+';">
                <p>Xu hướng làm đẹp</p>
              </div>
            </div>
          </li>

          <!-- ========= NỮ ========= -->
          <li class="dropdown mega">
            <button class="dropdown-toggle" data-cat="women">Nữ</button>
            <div class="mega-panel">
              <div class="mega-col">
                <h3 class="mega-title">Bắt đầu ở đây</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=women&sub=new">Hàng mới</a></li>
                  <li><a href="category.php?category=women&sub=bestsellers">Bán chạy</a></li>
                  <li><a href="category.php?category=women&sub=sale">Giảm giá</a></li>
                  <li><a href="category.php?category=women&sub=all">Tất cả cho Nữ</a></li>
                </ul>
              </div>
              <div class="mega-col">
                <h3 class="mega-title">Trang phục</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=women&sub=activewear">Đồ thể thao</a></li>
                  <li><a href="category.php?category=women&sub=coats">Áo khoác</a></li>
                  <li><a href="category.php?category=women&sub=cosplay">Cosplay / Hoá trang</a></li>
                  <li><a href="category.php?category=women&sub=dresses">Đầm</a></li>
                  <li><a href="category.php?category=women&sub=jeans">Quần jeans</a></li>
                  <li><a href="category.php?category=women&sub=tops">Áo</a></li>
                </ul>
              </div>
              <div class="mega-col mega-media">
                <img src="images/anh/women1.jpg" alt="Thời trang nữ"
                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0nMTAwJyBoZWlnaHQ9JzEwMCcgeG1sbnM9J2h0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnJz48cmVjdCB3aWR0aD0nMTAwJScgaGVpZ2h0PScxMDAlJyBmaWxsPScjZjNmNGY2Jy8+PC9zdmc+';">
                <p>Thời trang nữ</p>
              </div>
            </div>
          </li>

          <!-- ========= NAM ========= -->
          <li class="dropdown mega">
            <button class="dropdown-toggle" data-cat="men">Nam</button>
            <div class="mega-panel">
              <div class="mega-col">
                <h3 class="mega-title">Bắt đầu ở đây</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=men&sub=new">Hàng mới</a></li>
                  <li><a href="category.php?category=men&sub=bestsellers">Bán chạy</a></li>
                  <li><a href="category.php?category=men&sub=sale">Giảm giá</a></li>
                  <li><a href="category.php?category=men&sub=all">Tất cả cho Nam</a></li>
                </ul>
              </div>
              <div class="mega-col">
                <h3 class="mega-title">Trang phục</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=men&sub=outerwear">Áo khoác</a></li>
                  <li><a href="category.php?category=men&sub=pants">Quần dài</a></li>
                  <li><a href="category.php?category=men&sub=shorts">Quần short</a></li>
                  <li><a href="category.php?category=men&sub=tops">Áo</a></li>
                </ul>
              </div>
              <div class="mega-col mega-media">
                <img src="images/anh/men1.jpg" alt="Thời trang nam"
                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0nMTAwJyBoZWlnaHQ9JzEwMCcgeG1sbnM9J2h0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnJz48cmVjdCB3aWR0aD0nMTAwJScgaGVpZ2h0PScxMDAlJyBmaWxsPScjZjNmNGY2Jy8+PC9zdmc+';">
                <p>Thời trang nam</p>
              </div>
            </div>
          </li>

          <!-- ========= PHONG CÁCH SỐNG ========= -->
          <li class="dropdown mega">
            <button class="dropdown-toggle" data-cat="lifestyle">Phong cách sống</button>
            <div class="mega-panel">
              <div class="mega-col">
                <h3 class="mega-title">Bắt đầu ở đây</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=lifestyle&sub=new">Hàng mới</a></li>
                  <li><a href="category.php?category=lifestyle&sub=bestsellers">Bán chạy</a></li>
                  <li><a href="category.php?category=lifestyle&sub=sale">Giảm giá</a></li>
                  <li><a href="category.php?category=lifestyle&sub=all">Tất cả Phong cách sống</a></li>
                </ul>
              </div>
              <div class="mega-col">
                <h3 class="mega-title">Danh mục</h3>
                <ul class="mega-links">
                  <li><a href="category.php?category=lifestyle&sub=homeware">Đồ gia dụng</a></li>
                  <li><a href="category.php?category=lifestyle&sub=electronics">Phụ kiện điện tử</a></li>
                  <li><a href="category.php?category=lifestyle&sub=travel">Đồ du lịch</a></li>
                </ul>
              </div>
              <div class="mega-col mega-media">
                <img src="images/anh/health1.jpg" alt="Sống khoẻ"
                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0nMTAwJyBoZWlnaHQ9JzEwMCcgeG1sbnM9J2h0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnJz48cmVjdCB3aWR0aD0nMTAwJScgaGVpZ2h0PScxMDAlJyBmaWxsPScjZjNmNGY2Jy8+PC9zdmc+';">
                <p>Sống khoẻ</p>
              </div>
            </div>
          </li>

          <!-- SALE nổi bật (đang ở trang SALE) -->
          <li><a class="nav-sale" href="sale.php" aria-current="page">SALE</a></li>
          <li><a href="#" onclick="openModal('contactModal')">Liên hệ</a></li>
        </ul>

        <button class="search-btn" onclick="showSearchModal()" aria-label="Tìm kiếm"><i class="fas fa-search"></i></button>
      </nav>
    </div>
  </header>

  <!-- ================ PROMO RIBBON (giống trang chủ) ================ -->
  <div class="promo-ribbon" id="promoRibbonDaily">
    <div class="inner container">
      <span class="badge">Giảm 8% đơn từ US$ 79</span>
      <span class="badge">Giảm 10% đơn từ US$ 149</span>
      <span class="badge">Giảm 15% đơn từ US$ 199</span>
      <span>Nhập mã: <b>SPOOKY25</b></span>

      <div class="promo-timer" aria-label="Thời gian còn lại">
        <div class="slot" data-slot="days">00</div>:
        <div class="slot" data-slot="hours">00</div>:
        <div class="slot" data-slot="minutes">00</div>:
        <div class="slot" data-slot="seconds">00</div>
      </div>

      <a href="category.php?category=beauty&sub=flash" style="text-decoration:underline;color:#fff;">Xem chi tiết</a>
    </div>
  </div>

  <!-- ================ SALE CONTENT (3 khối) ================ -->
  <main class="sale-wrap">
    <!-- Hàng trên: 2 gradient -->
    <div class="sale-row">
      <!-- Khối 1: FASHION -->
      <section class="sale-panel sale-gradient-1">
        <div class="head">
          <div class="ttl">FLASH SALES UP TO 35% OFF</div>
          <span class="badge-pill" title="Đếm ngược trong ngày">
            <span class="slot" data-mini="h">00</span>:
            <span class="slot" data-mini="m">00</span>:
            <span class="slot" data-mini="s">00</span>
          </span>
        </div>
        <div class="sale-grid">
          <?php
            for ($i=1; $i<=8; $i++){
              $src = "images/anh/fashion{$i}.jpg";
              echo '<a class="sale-item" href="category.php?category=women&sub=sale" title="Fashion '.$i.'" aria-label="Fashion '.$i.'">
                      <img src="'.$src.'" alt="Fashion '.$i.'" onerror="this.src=\'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+\';">
                      <span>Fashion</span>
                    </a>';
            }
          ?>
        </div>
        <div class="sale-cta"><a class="btn-primary" href="category.php?category=women&sub=sale">MORE FASHION</a></div>
      </section>

      <!-- Khối 2: BEAUTY -->
      <section class="sale-panel sale-gradient-2">
        <div class="head">
          <div class="ttl">FLASH SALES UP TO 50% OFF</div>
          <span class="badge-pill" title="Đếm ngược trong ngày">
            <span class="slot" data-mini="h">00</span>:
            <span class="slot" data-mini="m">00</span>:
            <span class="slot" data-mini="s">00</span>
          </span>
        </div>
        <div class="sale-grid">
          <?php
            for ($i=1; $i<=8; $i++){
              $src = "images/anh/beauty{$i}.jpg";
              echo '<a class="sale-item" href="category.php?category=beauty&sub=flash" title="Beauty '.$i.'" aria-label="Beauty '.$i.'">
                      <img src="'.$src.'" alt="Beauty '.$i.'" onerror="this.src=\'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+\';">
                      <span>Beauty</span>
                    </a>';
            }
          ?>
        </div>
        <div class="sale-cta"><a class="btn-primary" href="category.php?category=beauty&sub=flash">MORE BEAUTY</a></div>
      </section>
    </div>

    <!-- Hàng dưới: 1 khối đỏ (Clearance) -->
    <section class="sale-red">
      <div class="head">
        <div class="ttl">CLEARANCE UP TO 60% OFF</div>
      </div>
      <div class="sale-grid" style="grid-template-columns: repeat(4,1fr);">
        <a class="sale-item" href="category.php?category=women&sub=all" title="More Fashion 1" aria-label="More Fashion 1">
          <img src="images/anh/morefashion1.jpg" alt="More Fashion 1" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+';">
          <span>More Fashion</span>
        </a>
        <a class="sale-item" href="category.php?category=beauty&sub=all" title="More Beauty 1" aria-label="More Beauty 1">
          <img src="images/anh/morefashion2.jpg" alt="More Beauty 1" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+';">
          <span>More Beauty</span>
        </a>
        <a class="sale-item" href="category.php?category=men&sub=all" title="More Men's 1" aria-label="More Men's 1">
          <img src="images/anh/morefashion3.jpg" alt="More Men's 1" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+';">
          <span>More Men's</span>
        </a>
        <a class="sale-item" href="category.php?category=lifestyle&sub=all" title="More Lifestyle 1" aria-label="More Lifestyle 1">
          <img src="images/anh/morefashion4.jpg" alt="More Lifestyle 1" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PC9zdmc+';">
          <span>More Lifestyle</span>
        </a>
      </div>
      <div class="sale-cta" style="margin-top:12px;">
        <a class="btn-ghost" href="category.php?category=beauty&sub=clearance">Xem thêm</a>
      </div>
    </section>
  </main>

  <!-- ================ FOOTER (giống trang khác) ================ -->
  <footer class="site-footer">
    <div class="footer-main container">
      <div class="footer-brand-large"><p>YesStyle</p></div>
      <div class="footer-links-group">
        <a href="#" onclick="openModal('contactModal')">Liên hệ</a>
        <a href="#">Điều khoản</a>
        <a href="#">Quyền riêng tư</a>
      </div>
      <div class="footer-copyright-group">
        <p>&copy; 2025 YesStyle. Bảo lưu mọi quyền.</p>
      </div>
    </div>
  </footer>

  <!-- ================ MODALS DÙNG CHUNG ================ -->
  <div id="contactModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('contactModal')">&times;</span><h2>Liên hệ</h2></div></div>
  <div id="searchModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('searchModal')">&times;</span><h2>Tìm kiếm</h2><input id="search-input" placeholder="Nhập từ khoá rồi Enter..." /></div></div>
  <div id="authModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('authModal')">&times;</span><h2>Đăng nhập</h2></div></div>

  <!-- ================ SCRIPTS ================ -->
  <script src="JS/QA.js"></script>
  <script>
    // Gọi đúng các init giống trang chủ để menu bấm được + countdown chạy
    document.addEventListener('DOMContentLoaded', () => {
      updateCartCount && updateCartCount();
      setupCommonListeners && setupCommonListeners();
      setupMobileMenu && setupMobileMenu();
      startDailyCountdown && startDailyCountdown();

      // Đồng bộ 2 "badge" mini trong mỗi panel với đồng hồ trong ngày
      (function miniBadges(){
        const minis = document.querySelectorAll('[data-mini]');
        if (!minis.length) return;
        function endOfDay(){
          const n = new Date();
          return new Date(n.getFullYear(), n.getMonth(), n.getDate(), 23, 59, 59, 999);
        }
        function tick(){
          let diff = endOfDay().getTime() - Date.now();
          if (diff < 0) diff = 0;
          const h = Math.floor(diff % 86400000 / 3600000);
          const m = Math.floor(diff % 3600000 / 60000);
          const s = Math.floor(diff % 60000 / 1000);
          document.querySelectorAll('[data-mini="h"]').forEach(e=> e.textContent=String(h).padStart(2,'0'));
          document.querySelectorAll('[data-mini="m"]').forEach(e=> e.textContent=String(m).padStart(2,'0'));
          document.querySelectorAll('[data-mini="s"]').forEach(e=> e.textContent=String(s).padStart(2,'0'));
        }
        tick(); setInterval(tick, 1000);
      })();
    });
  </script>
</body>
</html>
