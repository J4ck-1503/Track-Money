<?php
// =====================================================================
//  header.php - Phần đầu chung của mọi trang
//  Trước khi include, trang có thể đặt:
//    $tieu_de = 'Tên trang';
//    $an_menu = true;   // ẩn thanh điều hướng (dùng cho trang đăng nhập, đăng ký)
// =====================================================================
$tieu_de = $tieu_de ?? 'Track Money';
$an_menu = $an_menu ?? false;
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
<body class="<?= $an_menu ? 'no-nav' : '' ?>">

<!-- Thanh trên cùng -->
<header class="topbar">
    <div class="app-container d-flex align-items-center justify-content-between">
        <span class="fw-bold"><i class="bi bi-wallet2"></i> Track Money</span>
        <?php if (!$an_menu && user_id_hien_tai() !== null): ?>
            <!-- Biểu tượng tài khoản: bấm vào để đổi mật khẩu, đăng xuất -->
            <a href="account.php" class="text-white text-decoration-none small">
                <?= e($_SESSION['ho_ten'] ?? '') ?> <i class="bi bi-person-circle fs-5 align-middle"></i>
            </a>
        <?php endif; ?>
    </div>
</header>

<!-- Nội dung riêng của từng trang bắt đầu từ đây -->
<main class="app-container py-3">
    <?php hien_thong_bao(); ?>
