<?php
// mpadmin/db_connect.php
// Mục tiêu: tạo $conn (mysqli) dùng chung

// Nếu dự án của bạn lưu thông tin DB trong includes/config.php thì include vào:
if (!isset($__MPADMIN_CONFIG_INCLUDED)) {
    // Biến cờ tránh include lặp
    $__MPADMIN_CONFIG_INCLUDED = true;
    if (file_exists(__DIR__ . '/includes/config.php')) {
        include __DIR__ . '/includes/config.php';
    }
}

/*
  Các biến có thể có sẵn từ config.php (tuỳ dự án):
    $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME
  hoặc kiểu cũ:
    $servername, $username, $password, $dbname
  hoặc từ ENV
*/

$db_host = $DB_HOST  ?? ($servername ?? getenv('DB_HOST')  ?: 'localhost');
$db_user = $DB_USER  ?? ($username  ?? getenv('DB_USER')  ?: 'root');
$db_pass = $DB_PASS  ?? ($password  ?? getenv('DB_PASS')  ?: '');
$db_name = $DB_NAME  ?? ($dbname    ?? getenv('DB_NAME')  ?: 'mpadmin');

// Tạo kết nối nếu chưa có
if (!isset($conn) || !($conn instanceof mysqli)) {
    $conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);

    if ($conn->connect_errno) {
        // Thông báo gọn gàng (không lộ mật khẩu)
        http_response_code(500);
        die('Kết nối cơ sở dữ liệu thất bại. Vui lòng kiểm tra cấu hình kết nối.');
    }

    // Charset chuẩn cho tiếng Việt & emoji
    if (!$conn->set_charset('utf8mb4')) {
        // Cố gắng fallback
        $conn->set_charset('utf8');
    }
}

/*
  Sau file này, bạn có thể dùng:
    global $conn;  // nếu ở trong function
  Hoặc đơn giản biến $conn đã có sẵn ở scope hiện tại.
*/
