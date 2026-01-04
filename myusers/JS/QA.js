/* =========================================================
   QA.js — Core interactions for YesStyle (VI)
   - Cart (localStorage), Modal, Search
   - Menu mobile, Grid, Category paginator (8×5 = 40 items)
   - Detail page (summary + expanded + similar)
   - Daily countdown, Hero slider, Customer Picks
   - Generate 40 images/sub with folder structure
   ========================================================= */

/* =========================
   0) Small utils
   ========================= */
const $  = (sel, root=document) => root.querySelector(sel);
const $$ = (sel, root=document) => Array.from(root.querySelectorAll(sel));
const money = n => '$' + Number(n||0).toFixed(2);
function escapeHtml(s){ return String(s).replace(/[&<>"']/g, m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
function escapeAttr(s){ return String(s).replace(/'/g,'&#39;'); }
function cap1(s){ s=String(s||''); return s.charAt(0).toUpperCase()+s.slice(1); }

/* =========================
   1) Cart (localStorage)
   ========================= */
let cart = JSON.parse(localStorage.getItem('yessstyle_cart') || '[]');

function computeCartTotals(list){
  try{
    let items=0, subtotal=0;
    (list||[]).forEach(i=>{ const q=Number(i.quantity||0); const p=Number(i.price||0); items+=q; subtotal+=q*p; });
    return { items, subtotal, total: subtotal };
  }catch(_){ return { items: 0, subtotal: 0, total: 0 }; }
}

function saveCart(){
  try{
    localStorage.setItem('yessstyle_cart', JSON.stringify(cart));
    const t = computeCartTotals(cart).total;
    if (typeof sessionStorage !== 'undefined'){
      sessionStorage.setItem('cart_total', String(Number(t||0).toFixed(2)));
      if (t<=0){ sessionStorage.removeItem('last_checkout_total'); }
    }
  }catch(e){}
}
function updateCartCount(){
  const el = document.getElementById('cart-count');
  if (el) el.textContent = cart.reduce((s,i)=>s+(i.quantity||0),0);
}
function addToCart(p){
  if (!p || !p.id) return;
  const i = cart.findIndex(x=>String(x.id)===String(p.id));
  if (i>=0) cart[i].quantity = (cart[i].quantity||1)+1;
  else cart.push({...p, quantity:1});
  saveCart(); updateCartCount();
  alert('Đã thêm vào giỏ hàng!');
}
const productIndex = {};
async function apiFetch(url, options){
  try{
    const res = await fetch(url, options);
    if (!res.ok) throw new Error('HTTP '+res.status);
    const ct = res.headers.get('content-type')||'';
    if (ct.includes('application/json')) return await res.json();
    return await res.text();
  }catch(err){
    console.error('API error:', err);
    throw err;
  }
}
async function fetchProducts(category, sub='all'){
  const params = new URLSearchParams();
  if (category) params.set('category', category);
  if (sub) params.set('sub', sub);
  try{
    const data = await apiFetch(`api/products.php?${params.toString()}`);
    if (Array.isArray(data)){
      data.forEach(p=>{ if(p && p.product_id){ productIndex[p.product_id]= {
        id: p.product_id,
        name: p.name||p.product_id,
        brand: p.brand||'YesStyle',
        price: Number(p.price||0),
        image: p.image || `images/anh/${p.product_id}.jpg`
      }; }});
      return data.map(p=>productIndex[p.product_id]);
    }
  }catch(e){ /* handled above */ }
  return [];
}
function ajaxPostForm(url, form){
  const fd = new FormData(form);
  return fetch(url, { method:'POST', body: fd }).then(async res=>{
    const ct = res.headers.get('content-type')||'';
    const data = ct.includes('application/json') ? await res.json() : { ok: res.ok, text: await res.text() };
    if (!res.ok || data.ok===false) throw new Error(data.error||data.text||('HTTP '+res.status));
    return data;
  });
}
function setupAuthAjax(){
  const signin = document.querySelector('#pane-signin form');
  const register = document.querySelector('#pane-register form');
  if (signin){
    signin.addEventListener('submit', (e)=>{
      e.preventDefault();
      ajaxPostForm('login.php', signin)
        .then(()=>{ closeModal('authModal'); location.reload(); })
        .catch(err=>{ alert(err.message||'Đăng nhập thất bại'); });
    });
  }
  if (register){
    register.addEventListener('submit', (e)=>{
      e.preventDefault();
      ajaxPostForm('register.php', register)
        .then(()=>{ alert('Đăng ký thành công!'); closeModal('authModal'); location.reload(); })
        .catch(err=>{ alert(err.message||'Đăng ký thất bại'); });
    });
  }
}
async function addToCartServer(productId, quantity=1){
  const body = new URLSearchParams({ product_id: String(productId), quantity: String(quantity) });
  const res = await fetch('add_to_cart.php', { method:'POST', headers:{ 'Content-Type':'application/x-www-form-urlencoded' }, body });
  const ct = res.headers.get('content-type')||'';
  const data = ct.includes('application/json') ? await res.json() : { ok: res.ok, text: await res.text() };
  if (!res.ok || data.ok===false) throw new Error(data.error||data.text||('HTTP '+res.status));
  return data;
}
function addToCartById(id, fallback){
  const p = productIndex[id] || fallback || { id, name:id, brand:'YesStyle', price:25, image:`images/anh/${id}.jpg` };
  
  // Ensure product exists in DB (especially for seed IDs like weekly5)
  fetch('api/ensure_product.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      product_id: p.id,
      name: p.name||p.id,
      brand: p.brand||'YesStyle',
      price: Number(p.price||0) || 25,
      image: p.image,
      category: 'beauty',
      sub: 'all'
    })
  }).catch(()=>{}).finally(()=>{
  // Use new cart API
  fetch('api/cart.php', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      action: 'add',
      product_id: id,
      quantity: 1
    })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      addToCart(p); // sync local count
      alert('Đã thêm vào giỏ hàng!');
      try{ sessionStorage.setItem('cart_total', String(computeCartTotals(cart).total.toFixed(2))); }catch(e){}
    } else {
      if (data.error && data.error.includes('đăng nhập')) {
        openModal('authModal');
        return;
      }
      // Fallback to local
      addToCart(p);
      try{ sessionStorage.setItem('cart_total', String(computeCartTotals(cart).total.toFixed(2))); }catch(e){}
    }
  })
  .catch((err) => {
    console.error('Cart API error:', err);
    if (String(err.message||'').includes('401') || String(err.message||'').includes('đăng nhập')){
      openModal('authModal');
      return;
    }
    // Fallback to local
    addToCart(p);
    try{ sessionStorage.setItem('cart_total', String(computeCartTotals(cart).total.toFixed(2))); }catch(e){}
  });
  });
}

// Hard-reset helpers (can be used anywhere when needed)
function resetAllCartPersistence(){
  try{
    localStorage.removeItem('yessstyle_cart');
    if (typeof sessionStorage!=='undefined'){
      sessionStorage.removeItem('cart_total');
      sessionStorage.removeItem('last_checkout_total');
    }
    cart = [];
    updateCartCount && updateCartCount();
  }catch(e){}
}
function showCartModal(){
  const box = document.getElementById('cart-items');
  if (box){
    box.innerHTML = cart.length
      ? cart.map(i=>`<div>${escapeHtml(i.name)} ×${i.quantity} — ${money(Number(i.price||0)*Number(i.quantity||0))}</div>`).join('')
      : '<p>Giỏ hàng trống.</p>';
  }
  openModal('cartModal');
}

/* =========================
   2) Seed data (index grid & detail fallback)
   ========================= */
/* Trong QA.js, thay thế hoặc bổ sung biến seed */
const seed = {
  beauty: [
    // Sản phẩm hiện có
    { id: 'rg2', name: 'Torriden Dive-In Mask', brand: 'Torriden', price: 3.50, image: 'images/anh/rg2.jpg', sub: 'skincare' },
    { id: 'rg3', name: "I'm from Fig Scrub Mask", brand: "I'm From", price: 32.00, image: 'images/anh/rg3.jpg', sub: 'skincare' },
    { id: 'rg1', name: 'La Mer Treatment Lotion', brand: 'La Mer', price: 175.00, image: 'images/anh/rg1.jpg', sub: 'skincare' },
    { id: 'sp5', name: 'Velvet Lip Tint', brand: 'Rom&nd', price: 12.00, image: 'images/anh/sp5.jpg', sub: 'makeup' },
    // Thêm sản phẩm mới (giả định bạn có ảnh beauty1.jpg, beauty2.jpg, v.v.)
    { id: 'beauty1', name: 'Kem dưỡng da', brand: 'Cosrx', price: 20.00, image: 'images/anh/beauty1.jpg', sub: 'skincare' },
    { id: 'beauty2', name: 'Son môi matte', brand: 'Maybelline', price: 15.00, image: 'images/anh/beauty2.jpg', sub: 'makeup' },
    { id: 'beauty3', name: 'Sữa rửa mặt', brand: 'Cetaphil', price: 18.00, image: 'images/anh/beauty3.jpg', sub: 'cleansers' },
    { id: 'beauty4', name: 'Kem chống nắng', brand: 'Anessa', price: 25.00, image: 'images/anh/beauty4.jpg', sub: 'suncare' },
    // ... thêm đến ~40 sản phẩm (lặp lại với id, name, brand, price, image khác nhau)
    // Ví dụ: { id: 'beauty5', name: 'Toner dưỡng ẩm', brand: 'Laneige', price: 22.00, image: 'images/anh/beauty5.jpg', sub: 'skincare' },
  ],
  women: [
    // Sản phẩm hiện có
    { id: 'weekly7', name: 'Denim Collar Blouse Set', brand: 'Chuu', price: 45.00, image: 'images/anh/weekly7.jpg', sub: 'tops' },
    { id: 'weekly8', name: 'Puff Sleeve Knit Top', brand: 'STYLENANDA', price: 38.00, image: 'images/anh/weekly8.jpg', sub: 'tops' },
    { id: 'weekly11', name: 'Turtleneck & Vest Set', brand: 'YesStyle', price: 52.00, image: 'images/anh/weekly11.jpg', sub: 'dresses' },
    // Thêm sản phẩm mới
    { id: 'women1', name: 'Áo sơ mi nữ', brand: 'Zara', price: 30.00, image: 'images/anh/women1.jpg', sub: 'tops' },
    { id: 'women2', name: 'Váy hè', brand: 'H&M', price: 40.00, image: 'images/anh/women2.jpg', sub: 'dresses' },
    { id: 'women3', name: 'Quần jeans nữ', brand: 'Levis', price: 50.00, image: 'images/anh/women3.jpg', sub: 'pants' },
    { id: 'women4', name: 'Áo khoác nữ', brand: 'Uniqlo', price: 45.00, image: 'images/anh/women4.jpg', sub: 'coats' },
    // ... thêm đến ~40 sản phẩm
  ],
  men: [
    // Sản phẩm hiện có
    { id: 'weekly1', name: 'Brown Knit Polo', brand: 'Ben-Haru', price: 35.00, image: 'images/anh/weekly1.jpg', sub: 'shirts' },
    { id: 'men1', name: 'Black Wide-Leg Trousers', brand: 'Yin-Yang', price: 55.00, image: 'images/anh/men1.jpg', sub: 'pants' },
    { id: 'men2', name: 'Minimalist Windbreaker', brand: 'Gen-Z', price: 68.00, image: 'images/anh/men2.jpg', sub: 'shirts' },
    // Thêm sản phẩm mới
    { id: 'men3', name: 'Áo thun nam', brand: 'Nike', price: 25.00, image: 'images/anh/men3.jpg', sub: 'shirts' },
    { id: 'men4', name: 'Quần short nam', brand: 'Adidas', price: 35.00, image: 'images/anh/men4.jpg', sub: 'pants' },
    // ... thêm đến ~40 sản phẩm
  ],
  lifestyle: [
    // Sản phẩm hiện có
    { id: 'sp2', name: 'Canvas Eco Tote Bag', brand: 'Evergreen', price: 15.00, image: 'images/anh/sp2.jpg', sub: 'fashion' },
    // Thêm sản phẩm mới
    { id: 'lifestyle1', name: 'Bình nước thể thao', brand: 'Hydro Flask', price: 20.00, image: 'images/anh/lifestyle1.jpg', sub: 'sports' },
    { id: 'lifestyle2', name: 'Sổ tay', brand: 'Moleskine', price: 10.00, image: 'images/anh/lifestyle2.jpg', sub: 'stationery' },
    // ... thêm đến ~40 sản phẩm
  ]
};

// Cập nhật productIndex để index tất cả sản phẩm
Object.keys(seed).forEach(cat => seed[cat].forEach(p => productIndex[p.id] = p));

/* =========================
   3) Modal / Search / Common listeners
   ========================= */
function openModal(id){ const m=document.getElementById(id); if(m) {m.style.display='block'; m.setAttribute('aria-hidden','false');} }
function closeModal(id){ const m=document.getElementById(id); if(m) {m.style.display='none'; m.setAttribute('aria-hidden','true');} }
window.addEventListener('click',e=>{ if(e.target?.classList?.contains('modal')) e.target.style.display='none'; });

function setupAuthTabs(){
  const si = document.getElementById('tab-signin');
  const rg = document.getElementById('tab-register');
  const ps = document.getElementById('pane-signin');
  const pr = document.getElementById('pane-register');
  if (si && rg && ps && pr){
    si.addEventListener('click', ()=>{ ps.style.display='block'; pr.style.display='none'; si.style.opacity=1; rg.style.opacity=.8; });
    rg.addEventListener('click', ()=>{ ps.style.display='none'; pr.style.display='block'; si.style.opacity=.8; rg.style.opacity=1; });
  }
}
function setupCommonListeners(){
  const f = document.getElementById('contact-form');
  if (f) f.addEventListener('submit', e=>{ e.preventDefault(); alert('Đã gửi liên hệ!'); closeModal('contactModal'); });

  const s = document.getElementById('search-input');
  if (s) s.addEventListener('keyup', e=>{ if(e.key==='Enter') alert('Tìm kiếm: '+e.target.value); });

  setupAuthTabs();
}
function showSearchModal(){ openModal('searchModal'); }

/* =========================
   4) Menu di động (tap tiêu đề → đi tới “all”)
   ========================= */
const CAT_KEY_MAP = {
  'mỹ phẩm':'beauty','làm đẹp':'beauty','beauty':'beauty',
  'nữ':'women','women':'women','nữ giới':'women',
  'nam':'men','men':'men',
  'phong cách sống':'lifestyle','đời sống':'lifestyle','lifestyle':'lifestyle',
  'sale':'sale'
};
function setupMobileMenu(){
  const toggle = document.getElementById('nav-toggle');
  const menu = document.getElementById('main-menu');
  if (toggle && menu) toggle.addEventListener('click', ()=> menu.classList.toggle('active'));

  // Ở mobile: nhấn tiêu đề mega => nhảy tới "all" của mục đó
  $$('.dropdown-toggle').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      if (window.innerWidth <= 768) {
        const raw = (btn.textContent||'').trim().toLowerCase();
        const cat = CAT_KEY_MAP[raw] || raw;
        if (cat && cat!=='sale') location.href = `category.php?category=${encodeURIComponent(cat)}&sub=all`;
      }
    });
  });
}

/* =========================
   5) Labels (VI) + alias sub
   ========================= */
const CAT_LABEL_VI = { beauty:'Mỹ phẩm', women:'Nữ', men:'Nam', lifestyle:'Đời sống' };

const SUB_ALIAS = {
  // Common “Bắt đầu”
  'hàng mới':'new','hàng mới về':'new','new':'new',
  'sẵn hàng':'instock','có sẵn':'instock','instock':'instock',
  'bán chạy':'bestsellers','bestsellers':'bestsellers',
  'giảm chớp nhoáng':'flash','flash sale':'flash','flash':'flash',
  'bộ quà tặng':'valuesets','giá trị':'valuesets','valuesets':'valuesets',
  'xả hàng':'clearance','clearance':'clearance',
  'tất cả':'all','tất cả mỹ phẩm':'all','tất cả cho nữ':'all','tất cả cho nam':'all','tất cả phong cách sống':'all',

  // Women
  'đồ thể thao':'dothethao','activewear':'dothethao',
  'áo khoác':'aokhoac','coats':'aokhoac',
  'hóa trang':'hoatrang','cosplay':'hoatrang',
  'đồ khiêu vũ':'donhay','dancewear':'donhay',
  'đầm':'vaydam','váy liền':'vaydam','dresses':'vaydam',
  'quần jeans':'quanjeans','jeans':'quanjeans',
  'jumpsuit':'jumpsuit',
  'đồ lót':'dolot','lingerie':'dolot',
  'đồ bầu':'dobau','maternity':'dobau',
  'đồ ngủ':'dongu','pajamas':'dongu',
  'quần dài':'quandai','pants':'quandai',
  'quần short':'quanshort','shorts':'quanshort',
  'chân váy':'chanvay','skirts':'chanvay',
  'tất & quần tất':'tatvo','vớ':'tatvo','socks':'tatvo',
  'đồ bơi':'doboi','swimwear':'doboi',
  'áo':'ao','tops':'ao',

  // Men (map sang slug ảnh dùng chung)
  'outerwear':'aokhoac','áo khoác nam':'aokhoac',
  'shirts':'ao','áo nam':'ao',
  'undergarments':'dolot'
};
function toSlugSub(input){
  if (!input) return 'all';
  const k = String(input).trim().toLowerCase();
  return SUB_ALIAS[k] || k;
}

/* =========================
   6) Image generator (40 imgs/sub)
   - Path: images/anh/<category>/<sub>/<sub>1..40>.jpg
   - Fallback SVG nếu thiếu file
   ========================= */
const IMAGE_ROOT = 'images/anh';
const FALLBACK_BASE64 =
  'data:image/svg+xml;base64,' +
  'PHN2ZyB3aWR0aD0iNDAwIiBoZWlnaHQ9IjQwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48' +
  'cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjZjNmNGY2Ii8+PHRleHQgeD0iNTAlIiB5PSI1' +
  'MCUiIGR5PSIuM2VtIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBmb250LXNpemU9IjE2IiBmaWxsPSIjOTk5Ij5ObyBJ' +
  'bWFnZTwvdGV4dD48L3N2Zz4=';

// THAY THẾ hàm generateImagesFor() cũ
function generateImagesFor(category, sub) {
  // LẤY TỪ DATABASE THAY VÌ TẠO ẢO
  return fetch(`api/products.php?category=${category}&sub=${sub}`)
    .then(res => res.json())
    .then(data => {
      console.log(`Loaded ${data.length} real products for ${category}/${sub}`);
      return data;
    })
    .catch(() => {
      console.warn(`Fallback for ${category}/${sub}`);
      // Chỉ fallback nếu API lỗi
      return [];
    });
}
/* Card dùng chung (click → detail.html?img=ID) */
function renderCard(p){
  const pid = p.product_id || p.id;
  const href = `detail.php?pid=${encodeURIComponent(pid)}`;
  const fb = p._fallback || FALLBACK_BASE64;

  return `
    <div class="product-card" onclick="window.location.href='${href}'">
      <div class="product-img">
        <img src="${p.image || ''}" alt="${escapeHtml(p.name)}" onerror="this.src='${fb}'" loading="lazy">
      </div>
      <h3 class="product-title">${escapeHtml(p.name)}</h3>
      <p class="product-brand">${escapeHtml(p.brand||'')}</p>
      <p class="price">${money(p.price)}</p>
      <div style="display:flex; gap:8px; margin-top:8px;">
        <button class="btn-primary" onclick="event.stopPropagation(); addToCartById('${escapeAttr(pid)}')">Thêm vào giỏ</button>
        <a class="btn-ghost" href="${href}" onclick="event.stopPropagation();">Xem chi tiết</a>
      </div>
    </div>`;
}
// Thêm mảng tên sản phẩm đa dạng



/* =========================
   7) Home grid (seed data)
   ========================= */
function loadGrid(category){
  const grid = document.getElementById('featured-products');
  if (!grid) return;
  fetchProducts(category,'all').then(list=>{
    let products = list.slice(0,8);
    if (!products.length) products = (seed[category]||[]).slice(0,8);
    grid.innerHTML = products.map(renderCard).join('') || '<p>Không có sản phẩm</p>';
    const title = document.getElementById('products-title');
    if (title) title.textContent = `Sản phẩm ${CAT_LABEL_VI[category]||category}`;
  }).catch(()=>{
    const products = seed[category]?.slice(0,8) || [];
    grid.innerHTML = products.map(renderCard).join('') || '<p>Không có sản phẩm</p>';
    const title = document.getElementById('products-title');
    if (title) title.textContent = `Sản phẩm ${CAT_LABEL_VI[category]||category}`;
  });
}

/* =========================
   8) Category page (8/page × 5 pages = 40)
   ========================= */
   function renderCategoryPage() {
    const params = new URLSearchParams(location.search);
    const category = params.get('category') || 'beauty';
    const rawSub = params.get('sub') || 'all';
    const sub = toSlugSub(rawSub);
  
    fetch(`api/products.php?category=${category}&sub=${sub}`)
      .then(res => res.json())
      .then(data => {
        console.log(`API returned ${data.length} products for ${category}/${sub}`);
        if (data.length) {
          renderRealProducts(data); // Render thật từ DB
        } else {
          console.warn('No real products, using fallback');
          renderCategoryFallback(category, sub);
        }
      });
  }
  
  function renderRealProducts(products) {
    const grid = document.getElementById('category-products');
    grid.innerHTML = products.map(renderCard).join('');
  }

  // Fallback renderer: use seed data by category/sub or generic placeholders
  function renderCategoryFallback(category, sub){
    const grid = document.getElementById('category-products');
    if (!grid) return;
    const pool = (seed[category]||[]).filter(p=>!sub || sub==='all' || (String(p.sub||'').toLowerCase()===String(sub).toLowerCase()));
    const list = (pool.length? pool : (seed[category]||[])).slice(0,40);
    grid.innerHTML = list.length ? list.map(renderCard).join('') : '<p>Không có sản phẩm</p>';
  }
/* =========================
   9) Detail page (summary → expanded + similar)
   ========================= */
function loadProductDetail(){
  const params = new URLSearchParams(location.search);
  const imgId = params.get('img');
  const box = document.getElementById('detail-content');
  if (!imgId || !box) return;

  const found = productIndex[imgId] || {
    id: imgId, name: imgId, brand: 'YesStyle', price: 25.00, image: `images/anh/${imgId}.jpg`
  };

  const fallbackPlain = FALLBACK_BASE64;

  function renderSummary(){
    box.className = 'detail-card detail-summary';
    box.innerHTML = `
      <div class="detail-img" id="detail-clickable">
        <img src="${found.image}" alt="${escapeHtml(found.name)}" onerror="this.src='${fallbackPlain}'">
      </div>
      <div class="detail-info">
        <h2 class="detail-title">${escapeHtml(found.name)}</h2>
        <p class="detail-brand">${escapeHtml(found.brand)}</p>
        <p class="detail-price">${money(found.price)}</p>
        <p class="detail-desc">Mô tả ngắn gọn về <b>${escapeHtml(found.id)}</b>. Chất liệu cao cấp, thiết kế hiện đại.</p>
        <div class="detail-actions">
          <button class="btn-primary" onclick="addToCartById('${escapeAttr(found.id)}')">Thêm vào giỏ</button>
          <a class="detail-more" id="btn-more">Xem chi tiết <i class="fas fa-chevron-right"></i></a>
        </div>
      </div>`;
    $('#detail-clickable')?.addEventListener('click', renderExpanded);
    $('#btn-more')?.addEventListener('click', renderExpanded);
  }

  function infoBlock(title, body, open=false){
    return `
      <div class="info-block ${open?'is-open':''}">
        <div class="info-head">${escapeHtml(title)} <i class="fas fa-chevron-down"></i></div>
        <div class="info-body">${body}</div>
      </div>`;
  }

  function buildSimilarGrid(exceptId){
    const pool = [].concat(...Object.values(seed)).filter(p=>p.id!==exceptId).slice(0,12);
    return `
      <section class="similar-wrap">
        <h3 class="similar-title">Sản phẩm tương tự</h3>
        <div class="similar-grid">
          ${pool.map(p=>`
            <div class="similar-card" onclick="location.href='detail.html?img=${encodeURIComponent(p.id)}'">
              <div class="similar-thumb"><img src="${p.image}" alt="${escapeHtml(p.name)}" onerror="this.src='${FALLBACK_BASE64}'"></div>
              <div class="similar-meta">
                <div class="brand">${escapeHtml(p.brand||'')}</div>
                <div class="name">${escapeHtml(p.name)}</div>
                <div class="price">${money(p.price)}</div>
              </div>
            </div>`).join('')}
        </div>
      </section>`;
  }

  function renderExpanded(){
    box.className = 'detail-expanded';
    box.innerHTML = `
      <div class="panel">
        <div class="detail-img">
          <img src="${found.image}" alt="${escapeHtml(found.name)}" onerror="this.src='${fallbackPlain}'">
        </div>
        <h2 class="title-xl">${escapeHtml(found.name)}</h2>
        <div class="badges"><span class="badge">Hàng mới</span><span class="badge">Bán chạy</span><span class="badge">Chính hãng</span></div>
        <p class="detail-brand">${escapeHtml(found.brand)}</p>
        <p class="detail-price">${money(found.price)}</p>
        <div class="progress mt-8" title="Đã bán 78%"><span style="width:78%"></span></div>
        ${infoBlock('Ghi chú của biên tập', '<p>Kết cấu nhẹ, thấm nhanh, phù hợp dùng hằng ngày.</p>', true)}
        ${infoBlock('Tính năng nổi bật', '<ul><li>Kiểm nghiệm da liễu</li><li>Chất liệu bền</li><li>Dễ bảo quản</li></ul>')}
        ${infoBlock('Thành phần / Chất liệu', '<p>Cấp ẩm sâu, mềm mịn, không nhờn dính.</p>')}
        ${infoBlock('Chi tiết & Bảo quản', '<p>HDSD: Theo hướng dẫn. Tránh xa tầm tay trẻ em.</p><div class="note mt-8">Bảo quản nơi khô ráo, thoáng mát.</div>')}
      </div>
      <div class="panel">
        ${infoBlock('Vận chuyển & Đổi trả', '<ul><li>Giao tiêu chuẩn: 3–7 ngày</li><li>Đổi/trả 14 ngày</li></ul>', true)}
        ${infoBlock('Câu hỏi thường gặp', '<p>Phù hợp da nhạy cảm? Có chứa cồn/hương liệu không?</p>')}
      </div>
      ${buildSimilarGrid(found.id)}`;
    $$('.info-block .info-head', box).forEach(h=>h.addEventListener('click', ()=>h.parentElement.classList.toggle('is-open')));
  }

  renderSummary();
}

/* =========================
   10) Hero slider (compact)
   ========================= */
function setupHeroSlider(){
  const wrapper = document.querySelector('.slider-wrapper');
  const items = document.querySelectorAll('.slider-item');
  const prev = document.querySelector('.nav-prev');
  const next = document.querySelector('.nav-next');
  const dots = document.querySelector('.slider-dots');
  if (!wrapper || !items.length || !dots) return;

  let cur = 0, timer;
  const total = items.length;
  function buildDots(){
    dots.innerHTML = '';
    for (let i=0;i<total;i++){
      const d = document.createElement('span');
      d.className = 'dot' + (i===cur?' active':'');
      d.addEventListener('click', ()=>{ go(i); reset(); });
      dots.appendChild(d);
    }
  }
  function update(){
    wrapper.style.transform = `translateX(-${cur*100}%)`;
    dots.querySelectorAll('.dot').forEach((d,i)=> d.classList.toggle('active', i===cur));
  }
  function go(i){ if (i<0) cur=total-1; else if (i>=total) cur=0; else cur=i; update(); }
  function nextSlide(){ go(cur+1); }
  function prevSlide(){ go(cur-1); }
  function start(){ timer=setInterval(nextSlide, 5000); }
  function reset(){ clearInterval(timer); start(); }
  buildDots(); update(); start();
  if (next) next.addEventListener('click', ()=>{ nextSlide(); reset(); });
  if (prev) prev.addEventListener('click', ()=>{ prevSlide(); reset(); });
}

/* =========================
   11) Daily countdown (đến 23:59:59 hôm nay)
   ========================= */
function startDailyCountdown(){
  const bar = document.getElementById('promoRibbonDaily') || document.getElementById('promoRibbon');
  if (!bar) return;
  const slots = {
    d: bar.querySelector('[data-slot="days"]'),
    h: bar.querySelector('[data-slot="hours"]'),
    m: bar.querySelector('[data-slot="minutes"]'),
    s: bar.querySelector('[data-slot="seconds"]')
  };
  function endToday(){
    const now=new Date();
    return new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23,59,59,999);
  }
  function update(){
    let diff = endToday().getTime() - Date.now();
    if (diff<0) diff=0;
    const days = Math.floor(diff/86400000);
    const hours= Math.floor((diff%86400000)/3600000);
    const mins = Math.floor((diff%3600000)/60000);
    const secs = Math.floor((diff%60000)/1000);
    if (slots.d) slots.d.textContent=String(days).padStart(2,'0');
    if (slots.h) slots.h.textContent=String(hours).padStart(2,'0');
    if (slots.m) slots.m.textContent=String(mins).padStart(2,'0');
    if (slots.s) slots.s.textContent=String(secs).padStart(2,'0');
  }
  update(); setInterval(update, 1000);
}

/* =========================
   12) Customer Picks — LOAD MORE
   ========================= */
const picksData = [
  {id:'p1',  href:'detail.html?img=weekly8',  img:'images/anh/weekly8.jpg',  stars:4, title:'Áo len tay phồng',   text:'“Áo ôm vừa, knit mịn.”'},
  {id:'p2',  href:'detail.html?img=men2',     img:'images/anh/men2.jpg',     stars:5, title:'Áo gió tối giản',     text:'“Chống gió tốt, nhẹ.”'},
  {id:'p3',  href:'detail.html?img=men1',     img:'images/anh/men1.jpg',     stars:4, title:'Quần ống rộng',       text:'“Vải dày dặn.”'},
  {id:'p4',  href:'detail.html?img=sp2',      img:'images/anh/sp2.jpg',      stars:4, title:'Túi tote vải',        text:'“Đựng nhiều, đẹp.”'},
  {id:'p5',  href:'detail.html?img=weekly11', img:'images/anh/weekly11.jpg', stars:5, title:'Set cổ lọ & gile',    text:'“Mix nhanh.”'},
  {id:'p6',  href:'detail.html?img=weekly5',  img:'images/anh/weekly5.jpg',  stars:4, title:'Glowy Makeup',        text:'“Đúng trend.”'},
  {id:'p7',  href:'detail.html?img=rg2',      img:'images/anh/rg2.jpg',      stars:5, title:'Mask cấp ẩm',         text:'“Da mát mịn.”'},
  {id:'p8',  href:'detail.html?img=rg3',      img:'images/anh/rg3.jpg',      stars:4, title:'Scrub sung',          text:'“Hạt mịn.”'}
];
function initCustomerPicksLoadMore(){
  const wrap = document.querySelector('#ys-picks .picks-grid');
  const btn  = document.getElementById('picks-load-more');
  if (!wrap || !btn) return;
  let cursor=0; const STEP=6;
  const starStr = n => '★'.repeat(n)+'☆'.repeat(5-n);
  const card = it => `
    <a class="pick-card" href="${it.href}">
      <div class="pick-thumb"><img src="${it.img}" alt=""></div>
      <div class="pick-body">
        <div class="stars">${starStr(it.stars)}</div>
        <div class="pick-title">${escapeHtml(it.title)}</div>
        <div class="pick-text">${escapeHtml(it.text)}</div>
      </div>
    </a>`;
  function loadMore(){
    const slice=picksData.slice(cursor, cursor+STEP);
    cursor+=slice.length;
    wrap.insertAdjacentHTML('beforeend', slice.map(card).join(''));
    if (cursor>=picksData.length) btn.style.display='none';
  }
  btn.addEventListener('click', loadMore);
}

/* =========================
   13) Boot
   ========================= */
document.addEventListener('DOMContentLoaded', ()=>{
  setupCommonListeners();
  setupMobileMenu();
  setupAuthTabs();
  setupAuthAjax();
  updateCartCount();

  // Global image optimization: ensure lazy loading and error fallback
  document.querySelectorAll('img').forEach(img=>{
    if (!img.hasAttribute('loading')) img.setAttribute('loading','lazy');
    if (!img.onerror){ img.onerror = function(){ this.src = FALLBACK_BASE64; }; }
  });

  if (document.getElementById('featured-products')) { loadGrid('beauty'); setupHeroSlider(); }
  if (location.pathname.includes('category.php'))   { renderCategoryPage(); }
  if (location.pathname.includes('detail.html') || location.pathname.includes('detail.php')) { loadProductDetail(); }

  startDailyCountdown();
  initCustomerPicksLoadMore();
});

/* =========================
   14) Populate empty image frames (generic placeholders)
   ========================= */
(function(){
	function ensureImg(el, src, alt){
		if (!el) return;
		if (el.tagName === 'IMG'){
			if (!el.getAttribute('src')) el.setAttribute('src', src);
			if (!el.getAttribute('alt')) el.setAttribute('alt', alt||'');
			el.onerror = function(){ this.src = (this.getAttribute('data-fallback')||'') || FALLBACK_BASE64; };
			return;
		}
		if (!el.querySelector('img')){
			const img = document.createElement('img');
			img.src = src; img.alt = alt||''; img.onerror = function(){ this.src = FALLBACK_BASE64; };
			el.appendChild(img);
		}
	}
	function populate(){
		// Any explicit placeholders
		document.querySelectorAll('[data-placeholder-img]').forEach(box=>{
			const src = box.getAttribute('data-placeholder-img') || FALLBACK_BASE64;
			ensureImg(box, src, box.getAttribute('data-alt')||'');
		});
		// Common empty frames by class
		document.querySelectorAll('.empty-frame,.hero-banner,.category-icon,.promo-slot').forEach(box=>{
			if (box.querySelector('img')) return;
			ensureImg(box, FALLBACK_BASE64, 'Placeholder');
		});
		// Any <img> without src → fallback
		document.querySelectorAll('img:not([src]), img[src=""]').forEach(img=>{
			img.src = FALLBACK_BASE64;
			img.onerror = function(){ this.src = FALLBACK_BASE64; };
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', populate);
	else populate();
})();