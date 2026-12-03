<?php
// =====================================================================
//  debts.php - Khoản nợ: danh sách, đánh dấu đã trả, xoá
//    debts.php?tab=vay      -> khoản mình đi vay (chưa trả)
//    debts.php?tab=cho_vay  -> khoản mình cho vay (chưa thu)
//    debts.php?tab=xong     -> các khoản đã xong
//  Thêm và sửa nằm ở debt_form.php
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

$tab = $_GET['tab'] ?? 'vay';
if (!in_array($tab, ['vay', 'cho_vay', 'xong'], true)) {
    $tab = 'vay';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);

    // Đánh dấu đã trả / đã thu (hoặc bỏ đánh dấu)
    if (($_POST['hanh_dong'] ?? '') === 'doi_trang_thai') {
        chay_sql($conn, "UPDATE debts SET da_tra = 1 - da_tra WHERE id = ? AND user_id = ?", 'ii', [$id, $user_id]);
        dat_thong_bao('Đã cập nhật trạng thái khoản nợ.');
    }
    // Xoá
    if (($_POST['hanh_dong'] ?? '') === 'xoa') {
        chay_sql($conn, "DELETE FROM debts WHERE id = ? AND user_id = ?", 'ii', [$id, $user_id]);
        dat_thong_bao('Đã xoá khoản nợ.');
    }
    chuyen_trang('debts.php?tab=' . $tab);
}

// Tổng còn phải trả và còn phải thu (chỉ tính khoản chưa xong)
$tong = lay_mot($conn,
    "SELECT COALESCE(SUM(CASE WHEN loai = 'vay'     THEN so_tien END), 0) AS phai_tra,
            COALESCE(SUM(CASE WHEN loai = 'cho_vay' THEN so_tien END), 0) AS phai_thu
     FROM debts WHERE user_id = ? AND da_tra = 0",
    'i', [$user_id]);

// Danh sách theo tab. Khoản có hạn gần nhất lên đầu, khoản không có hạn xuống cuối.
if ($tab === 'xong') {
    $ds = lay_nhieu($conn, "SELECT * FROM debts WHERE user_id = ? AND da_tra = 1 ORDER BY id DESC", 'i', [$user_id]);
} else {
    $ds = lay_nhieu($conn,
        "SELECT * FROM debts WHERE user_id = ? AND da_tra = 0 AND loai = ?
         ORDER BY han_tra IS NULL, han_tra",
        'is', [$user_id, $tab]);
}

$tieu_de = 'Khoản nợ';
require 'includes/header.php';
?>

<!-- Tổng quan nợ -->
<div class="row g-2 mb-3 text-center">
    <div class="col-6"><div class="stat-box"><div class="small text-secondary">Còn phải trả</div><div class="fw-semibold text-chi"><?= format_tien($tong['phai_tra']) ?></div></div></div>
    <div class="col-6"><div class="stat-box"><div class="small text-secondary">Còn phải thu</div><div class="fw-semibold text-thu"><?= format_tien($tong['phai_thu']) ?></div></div></div>
</div>

<ul class="nav nav-pills nav-fill mb-3 bg-white rounded shadow-sm p-1">
    <li class="nav-item"><a class="nav-link <?= $tab === 'vay' ? 'active' : '' ?>" href="?tab=vay">Đi vay</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'cho_vay' ? 'active' : '' ?>" href="?tab=cho_vay">Cho vay</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'xong' ? 'active' : '' ?>" href="?tab=xong">Đã xong</a></li>
</ul>

<a href="debt_form.php?loai=<?= $tab === 'cho_vay' ? 'cho_vay' : 'vay' ?>" class="btn btn-primary w-100 mb-3">
    <i class="bi bi-plus-lg"></i> Thêm khoản <?= $tab === 'cho_vay' ? 'cho vay' : 'đi vay' ?>
</a>

<div class="list-group shadow-sm">
    <?php foreach ($ds as $no): ?>
        <div class="list-group-item py-2">
            <div class="d-flex align-items-center gap-3">
                <span class="icon-circle icon-sm <?= $no['loai'] === 'cho_vay' ? 'text-thu' : 'text-chi' ?>">
                    <i class="bi <?= $no['loai'] === 'cho_vay' ? 'bi-box-arrow-up-right' : 'bi-box-arrow-in-down-left' ?>"></i>
                </span>
                <a href="debt_form.php?id=<?= $no['id'] ?>" class="flex-grow-1 text-reset text-decoration-none" style="min-width:0">
                    <div class="fw-semibold"><?= e($no['doi_tac']) ?></div>
                    <div class="small text-secondary text-truncate">
                        <?= $no['loai'] === 'cho_vay' ? 'Cho vay' : 'Đi vay' ?><?= $no['ghi_chu'] ? ' · ' . e($no['ghi_chu']) : '' ?>
                    </div>
                </a>
                <div class="text-end">
                    <div class="fw-semibold text-nowrap"><?= format_tien($no['so_tien']) ?></div>
                    <?php if (!$no['da_tra'] && $no['han_tra']): ?>
                        <div class="small"><?= nhan_han($no['han_tra']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-2 justify-content-end mt-2">
                <form method="post">
                    <input type="hidden" name="hanh_dong" value="doi_trang_thai">
                    <input type="hidden" name="id" value="<?= $no['id'] ?>">
                    <?php if ($no['da_tra']): ?>
                        <button class="btn btn-sm btn-light"><i class="bi bi-arrow-counterclockwise"></i> Chưa xong</button>
                    <?php else: ?>
                        <button class="btn btn-sm btn-outline-success">
                            <i class="bi bi-check2"></i> <?= $no['loai'] === 'cho_vay' ? 'Đã thu' : 'Đã trả' ?>
                        </button>
                    <?php endif; ?>
                </form>
                <form method="post" onsubmit="return confirm('Xoá khoản nợ này?');">
                    <input type="hidden" name="hanh_dong" value="xoa">
                    <input type="hidden" name="id" value="<?= $no['id'] ?>">
                    <button class="btn btn-sm btn-light text-danger" title="Xoá"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (empty($ds)): ?>
        <div class="list-group-item text-secondary py-4 text-center">Không có khoản nào.</div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
