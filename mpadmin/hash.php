<?php
// hash.php — Tạo password hash để chèn vào database

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = trim($_POST['password']);
    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Tạo password hash</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            width: 400px;
            text-align: center;
        }
        input[type=password] {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
        }
        button {
            padding: 10px 20px;
            border: none;
            background: #007bff;
            color: white;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .result {
            margin-top: 15px;
            background: #f8f8f8;
            padding: 10px;
            border-radius: 6px;
            word-break: break-all;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Tạo Password Hash (Bcrypt)</h2>
        <form method="post">
            <input type="password" name="password" placeholder="Nhập mật khẩu cần mã hóa" required>
            <br>
            <button type="submit">Tạo mã hash</button>
        </form>

        <?php if (isset($hashed)): ?>
            <div class="result">
                <strong>Mã hash tạo ra:</strong><br>
                <code><?= htmlspecialchars($hashed) ?></code>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
