<?php
// =====================================================================
//  wallets.php - Danh sách ví + xử lý xoá ví
//  Thêm và sửa ví nằm ở wallet_form.php
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

// Xoá ví: form gửi POST với xoa_id. Luôn kèm "AND user_id = ?" để không xoá được ví của người khác.
// Giao dịch của ví bị xoá theo (ON DELETE CASCADE trong CSDL).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['xoa_id'])) {
    chay_sql($conn, "DELETE FROM wallets WHERE id = ? AND user_id = ?", 'ii', [(int) $_POST['xoa_id'], $user_id]);
    dat_thong_bao('Đã xoá ví.');
    chuyen_trang('wallets.php');
}

$danh_sach  = lay_danh_sach_vi($conn, $user_id);
$bieu_tuong = cac_loai_vi();

$tong_so_du = 0;
foreach ($danh_sach as $vi) {
    $tong_so_du += $vi['so_du'];
}

$tieu_de = 'Ví';
require 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <div class="small text-secondary">Tổng số dư</div>
        <div class="h4 fw-bold mb-0"><?= format_tien($tong_so_du) ?></div>
    </div>
    <a href="wallet_form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Thêm ví</a>
</div>

<div class="list-group shadow-sm">
    <?php foreach ($danh_sach as $vi): ?>
        <div class="list-group-item d-flex align-items-center gap-3 py-3">
            <span class="icon-circle"><i class="bi <?= $bieu_tuong[$vi['loai_vi']] ?? 'bi-wallet2' ?>"></i></span>
            <div class="flex-grow-1">
                <div class="fw-semibold"><?= e($vi['ten_vi']) ?></div>
                <div class="small text-secondary"><?= e($vi['loai_vi']) ?> · <?= $vi['so_giao_dich'] ?> giao dịch</div>
            </div>
            <div class="text-end">
                <div class="fw-semibold <?= $vi['so_du'] < 0 ? 'text-danger' : '' ?>"><?= format_tien($vi['so_du']) ?></div>
                <div class="d-flex gap-1 justify-content-end mt-1">
                    <a href="wallet_form.php?id=<?= $vi['id'] ?>" class="btn btn-sm btn-light" title="Sửa"><i class="bi bi-pencil"></i></a>
                    <form method="post" onsubmit="return confirm('Xoá ví này? Tất cả <?= $vi['so_giao_dich'] ?> giao dịch của ví cũng bị xoá.');">
                        <input type="hidden" name="xoa_id" value="<?= $vi['id'] ?>">
                        <button class="btn btn-sm btn-light text-danger" title="Xoá"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (empty($danh_sach)): ?>
        <div class="list-group-item text-secondary py-4 text-center">Chưa có ví nào. Bấm "Thêm ví" để bắt đầu.</div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
