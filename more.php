<?php
// =====================================================================
//  more.php - Trang "Thêm": lối vào các chức năng không nằm trên thanh dưới
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();

// [đường dẫn, biểu tượng, tên, mô tả]
$muc = [
    ['recurring.php',  'bi-arrow-repeat', 'Khoản định kỳ', 'Hoá đơn, gói đăng ký, nhắc khi sắp đến hạn'],
    ['categories.php', 'bi-tags',         'Danh mục',      'Danh mục thu và chi'],
    ['account.php',    'bi-person',       'Tài khoản',     'Đổi mật khẩu, đăng xuất'],
];

$tieu_de = 'Thêm';
require 'includes/header.php';
?>

<div class="list-group shadow-sm">
    <?php foreach ($muc as $m): ?>
        <a href="<?= $m[0] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
            <span class="icon-circle"><i class="bi <?= $m[1] ?>"></i></span>
            <div class="flex-grow-1">
                <div class="fw-semibold"><?= $m[2] ?></div>
                <div class="small text-secondary"><?= $m[3] ?></div>
            </div>
            <i class="bi bi-chevron-right text-secondary"></i>
        </a>
    <?php endforeach; ?>
</div>

<?php require 'includes/footer.php'; ?>
