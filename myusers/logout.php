<?php
/**
 * ============================================================================
 * logout.php — Đăng xuất
 * ----------------------------------------------------------------------------
 * - Nếu gọi bằng AJAX (Accept: application/json hoặc ?json=1) → trả JSON
 * - Nếu truy cập trực tiếp bằng trình duyệt → redirect về index.php
 * - Xoá toàn bộ session & cookie phiên
 * ============================================================================
 */
session_start();

/** Huỷ toàn bộ session */
$_SESSION = [];
if (ini_get('session.use_cookies')) {
  $params = session_get_cookie_params();
  setcookie(session_name(), '', time() - 42000,
    $params['path'], $params['domain'], $params['secure'], $params['httponly']
  );
}
session_destroy();

/** Quyết định trả JSON hay redirect */
$wantsJson = (isset($_GET['json']) && $_GET['json'] == '1')
  || (isset($_SERVER['HTTP_ACCEPT']) && stripos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
  || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

if ($wantsJson) {
  header('Content-Type: application/json; charset=UTF-8');
  echo json_encode(['ok'=>true, 'message'=>'Đã đăng xuất']);
  exit;
}

// Mặc định: quay về trang chủ
header('Location: index.php');
exit;
