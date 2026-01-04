<?php
// includes/auth.php
require_once __DIR__ . '/functions.php';

function login($email, $password) {
    global $pdo;

    // TÌM THEO EMAIL CHỈ
    $stmt = $pdo->prepare("
        SELECT u.id, u.password_hash, u.is_active, r.name AS role 
        FROM users u 
        LEFT JOIN roles r ON u.role_id = r.id 
        WHERE u.email = ?
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !$user['is_active']) {
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'] ?? 'user';
    return true;
}

function logout() {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header('Location: login.php');
    exit;
}