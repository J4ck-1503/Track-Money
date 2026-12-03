<?php
// =====================================================================
//  header.php - Phần đầu chung của mọi trang
//  Trước khi include, trang có thể đặt: $tieu_de = 'Tên trang';
// =====================================================================
$tieu_de = $tieu_de ?? 'Track Money';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <!-- Dòng này giúp trang hiển thị đúng trên điện thoại -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tieu_de) ?> · Track Money</title>

    <!-- Bootstrap 5: bộ giao diện có sẵn, tự co giãn theo màn hình.
         Tải sẵn vào assets/vendor nên demo được cả khi không có mạng. -->
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
    <!-- Bootstrap Icons: bộ biểu tượng -->
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <!-- CSS riêng của dự án -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Thanh trên cùng -->
<header class="topbar">
    <div class="app-container d-flex align-items-center justify-content-between">
        <span class="fw-bold"><i class="bi bi-wallet2"></i> Track Money</span>
        <span class="small opacity-75"><?= e($tieu_de) ?></span>
    </div>
</header>

<!-- Nội dung riêng của từng trang bắt đầu từ đây -->
<main class="app-container py-3">
