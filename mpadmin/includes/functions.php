<?php
// includes/functions.php
// Tất cả hàm hỗ trợ: DB, auth, flash, CSRF, format, phân quyền

// =======================
// 1) SESSION & CONFIG DB
// =======================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php'; // Phải thiết lập $pdo ở đây

// Bật chế độ an toàn cho PDO (nếu config.php chưa bật)
if (isset($pdo) && $pdo instanceof PDO) {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} else {
    // Gợi ý lỗi rõ ràng nếu $pdo chưa được tạo
    throw new RuntimeException('PDO ($pdo) chưa được khởi tạo trong includes/config.php');
}

// =======================
// 2) TIỆN ÍCH CHUNG
// =======================
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function money_vn(float|int|null $n): string {
    if ($n === null) return '0 ₫';
    return number_format((float)$n, 0, ',', '.') . ' ₫';
}

function dt_vn(?string $s): string {
    return $s ? date('d/m/Y H:i', strtotime($s)) : '-';
}

function get_post(string $key, mixed $default = null): mixed {
    return $_POST[$key] ?? $default;
}

function get_get(string $key, mixed $default = null): mixed {
    return $_GET[$key] ?? $default;
}

// =======================
// 3) FLASH MESSAGES (queue)
// =======================
// Hỗ trợ nhiều thông điệp theo hàng đợi
function flash(string $type, string $msg): void {
    $_SESSION['flash'][] = [
        'type' => $type,   // success, error, warning, info
        'msg'  => $msg
    ];
}

function display_flash(): void {
    if (empty($_SESSION['flash'])) return;

    $map = [
        'success' => 'success',
        'error'   => 'danger',
        'warning' => 'warning',
        'info'    => 'info'
    ];

    foreach ($_SESSION['flash'] as $item) {
        $class = $map[$item['type']] ?? 'info';
        $msg   = $item['msg'] ?? '';
        echo "<div class='alert alert-{$class} alert-dismissible fade show' role='alert'>";
        echo "  <div>" . h($msg) . "</div>";
        echo "  <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>";
        echo "</div>";
    }
    unset($_SESSION['flash']);
}

// =======================
// 4) CSRF PROTECTION
// =======================
function generate_csrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token ?? '');
}

// Helper in ra input ẩn cho form
function csrf_input(): string {
    return '<input type="hidden" name="csrf" value="'. h(generate_csrf()) .'">';
}

// =======================
// 5) AUTH & PHÂN QUYỀN
// =======================
function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function current_user(): array {
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'email' => $_SESSION['email']   ?? null,
        'role'  => $_SESSION['role']    ?? null,
        'name'  => $_SESSION['username']?? null,
    ];
}

function is_admin(): bool {
    return (($_SESSION['role'] ?? '') === 'admin');
}

// Dùng khi đăng nhập thành công
function login_user(int $id, string $email, string $role = 'user', ?string $username = null): void {
    $_SESSION['user_id']  = $id;
    $_SESSION['email']    = $email;
    $_SESSION['role']     = $role;
    if ($username !== null) {
        $_SESSION['username'] = $username;
    }
}

// Dùng khi đăng xuất
function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

function require_login(): void {
    if (!is_logged_in()) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        flash('error', 'Bạn không có quyền truy cập khu vực này.');
        redirect('login.php');
    }
}

// =======================
// 6) DB HELPERS
// =======================
/**
 * Xóa bản ghi an toàn theo id
 */
function delete_record(string $table, int $id, string $id_col = 'id'): bool {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM `$table` WHERE `$id_col` = ?");
    return $stmt->execute([$id]);
}

/**
 * Đảm bảo có user theo email (dùng cho checkout):
 * - Nếu đã tồn tại trong myuser: trả về ['id', 'user_id']
 * - Nếu chưa có: tạo mới & trả về như trên
 */
function ensure_user_exists(PDO $pdo, string $name, string $email): array {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $get = $pdo->prepare("SELECT id, user_id FROM myuser WHERE email = ? LIMIT 1");
    $get->execute([$email]);
    $u = $get->fetch();
    if ($u) return $u;

    $user_id = bin2hex(random_bytes(8));
    $ins = $pdo->prepare("INSERT INTO myuser (user_id, username, email, role) VALUES (?, ?, ?, 'user')");
    $ins->execute([$user_id, $name ?: $email, $email]);

    return ['id' => (int)$pdo->lastInsertId(), 'user_id' => $user_id];
}
