<?php
// =====================================================================
//  index.php - Trang tổng quan
//  Hiện có: tổng số dư và số dư từng ví (tính bằng SQL).
//  Bước 3: thêm thu - chi trong tháng và biểu đồ Chart.js.
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();

$user_id   = user_id_hien_tai();
$danh_sach = lay_danh_sach_vi($conn, $user_id);

// Tổng số dư = cộng số dư của tất cả các ví
$tong_so_du = 0;
foreach ($danh_sach as $vi) {
    $tong_so_du += $vi['so_du'];
}

// Biểu tượng theo loại ví
$bieu_tuong = cac_loai_vi();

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
<div class="d-flex justify-content-between align-items-baseline mb-2">
    <h2 class="h6 text-secondary mb-0">Ví của tôi</h2>
    <a href="wallets.php" class="small text-decoration-none">Quản lý ví</a>
</div>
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

<?php require 'includes/footer.php'; ?>
