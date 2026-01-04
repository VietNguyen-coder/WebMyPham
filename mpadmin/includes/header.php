<?php require_once __DIR__ . '/functions.php'; require_admin(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>MPAdmin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="index.php">MPAdmin</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Dashboard</a>
                <a class="nav-link" href="products.php">Sản phẩm</a>
                <a class="nav-link" href="orders.php">Đơn hàng</a>
                <a class="nav-link" href="users.php">Người dùng</a>
                <a class="nav-link" href="brands.php">Thương hiệu</a>
                <a class="nav-link" href="categories.php">Danh mục</a>
                <a class="nav-link text-danger" href="logout.php">Đăng xuất</a>
            </div>
        </div>
    </nav>