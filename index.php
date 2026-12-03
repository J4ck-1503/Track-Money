<?php
// =====================================================================
//  index.php - Trang tổng quan
//  Bước 1: hiển thị tổng số dư và danh sách ví (dữ liệu mẫu) để kiểm tra
//          kết nối CSDL và câu SQL tính số dư.
//  Bước 3: thêm thu - chi trong tháng và biểu đồ Chart.js.
// =====================================================================
require 'config.php';

$user_id   = user_id_hien_tai();
$danh_sach = lay_danh_sach_vi($conn, $user_id);

// Tổng số dư = cộng số dư của tất cả các ví
$tong_so_du = 0;
foreach ($danh_sach as $vi) {
    $tong_so_du += $vi['so_du'];
}

// Biểu tượng theo loại ví
$bieu_tuong = [
    'Tiền mặt'   => 'bi-cash-stack',
    'Ngân hàng'  => 'bi-bank',
    'Ví điện tử' => 'bi-phone',
];

$tieu_de = 'Tổng quan';
require 'includes/header.php';
?>

<!-- Thẻ tổng số dư -->
<section class="balance-card mb-4">
    <div class="small opacity-75">Tổng số dư</div>
    <div class="display-6 fw-bold"><?= format_tien($tong_so_du) ?></div>
    <div class="small opacity-75"><?= count($danh_sach) ?> ví</div>
</section>

<!-- Danh sách ví -->
<h2 class="h6 text-secondary mb-2">Ví của tôi</h2>
<div class="list-group shadow-sm mb-4">
    <?php foreach ($danh_sach as $vi): ?>
        <div class="list-group-item d-flex align-items-center gap-3 py-3">
            <span class="icon-circle">
                <i class="bi <?= $bieu_tuong[$vi['loai_vi']] ?? 'bi-wallet2' ?>"></i>
            </span>
            <div class="flex-grow-1">
                <div class="fw-semibold"><?= e($vi['ten_vi']) ?></div>
                <div class="small text-secondary"><?= e($vi['loai_vi']) ?></div>
            </div>
            <div class="fw-semibold <?= $vi['so_du'] < 0 ? 'text-danger' : '' ?>">
                <?= format_tien($vi['so_du']) ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (empty($danh_sach)): ?>
        <div class="list-group-item text-secondary py-3">Chưa có ví nào.</div>
    <?php endif; ?>
</div>

<p class="small text-secondary">
    Bước 1: đang hiển thị dữ liệu mẫu của tài khoản demo. Đăng nhập sẽ có ở Bước 2.
</p>

<?php require 'includes/footer.php'; ?>
