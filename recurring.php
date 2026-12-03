<?php
// =====================================================================
//  recurring.php - Khoản định kỳ: danh sách theo hạn, thanh toán, xoá
//  Thêm và sửa nằm ở recurring_form.php
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);

    // Lấy khoản định kỳ, kiểm tra là của mình (qua ví)
    $kd = lay_mot($conn,
        "SELECT r.* FROM recurring r JOIN wallets w ON w.id = r.wallet_id
         WHERE r.id = ? AND w.user_id = ?",
        'ii', [$id, $user_id]);

    if ($kd && ($_POST['hanh_dong'] ?? '') === 'thanh_toan') {
        // 1. Ghi 1 giao dịch chi vào ví và danh mục đã chọn, ngày hôm nay
        chay_sql($conn,
            "INSERT INTO transactions (wallet_id, category_id, so_tien, ngay, ghi_chu) VALUES (?, ?, ?, ?, ?)",
            'iiiss', [$kd['wallet_id'], $kd['category_id'], $kd['so_tien'], date('Y-m-d'), $kd['ten'] . ' (định kỳ)']);
        // 2. Lùi hạn sang kỳ tiếp theo
        chay_sql($conn, "UPDATE recurring SET ngay_den_han = ? WHERE id = ?",
            'si', [cong_chu_ky($kd['ngay_den_han'], $kd['chu_ky']), $id]);
        dat_thong_bao('Đã ghi chi ' . format_tien($kd['so_tien']) . ' cho "' . $kd['ten'] . '". Hạn mới: '
            . date('d/m/Y', strtotime(cong_chu_ky($kd['ngay_den_han'], $kd['chu_ky']))) . '.');
    }

    if ($kd && ($_POST['hanh_dong'] ?? '') === 'xoa') {
        chay_sql($conn, "DELETE FROM recurring WHERE id = ?", 'i', [$id]);
        dat_thong_bao('Đã xoá khoản định kỳ.');
    }
    chuyen_trang('recurring.php');
}

// Danh sách, hạn gần nhất lên đầu
$ds = lay_nhieu($conn,
    "SELECT r.*, w.ten_vi, c.ten AS danh_muc
     FROM recurring r
     JOIN wallets w    ON w.id = r.wallet_id
     JOIN categories c ON c.id = r.category_id
     WHERE w.user_id = ?
     ORDER BY r.ngay_den_han",
    'i', [$user_id]);

// Tổng phải trả trong 7 ngày tới (kể cả khoản đã quá hạn)
$tong_7_ngay = 0;
foreach ($ds as $kd) {
    if (so_ngay_con_lai($kd['ngay_den_han']) <= 7) {
        $tong_7_ngay += $kd['so_tien'];
    }
}

$chu_ky = cac_chu_ky();
$tieu_de = 'Khoản định kỳ';
require 'includes/header.php';
?>

<a href="more.php" class="text-decoration-none small d-inline-block mb-2"><i class="bi bi-chevron-left"></i> Thêm</a>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <div class="small text-secondary">Cần trả trong 7 ngày tới</div>
        <div class="h4 fw-bold mb-0 text-chi"><?= format_tien($tong_7_ngay) ?></div>
    </div>
    <a href="recurring_form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Thêm</a>
</div>

<div class="list-group shadow-sm">
    <?php foreach ($ds as $kd): ?>
        <div class="list-group-item py-2">
            <div class="d-flex align-items-center gap-3">
                <span class="icon-circle icon-sm"><i class="bi bi-arrow-repeat"></i></span>
                <a href="recurring_form.php?id=<?= $kd['id'] ?>" class="flex-grow-1 text-reset text-decoration-none" style="min-width:0">
                    <div class="fw-semibold"><?= e($kd['ten']) ?></div>
                    <div class="small text-secondary text-truncate"><?= $chu_ky[$kd['chu_ky']] ?> · <?= e($kd['ten_vi']) ?></div>
                </a>
                <div class="text-end">
                    <div class="fw-semibold text-nowrap"><?= format_tien($kd['so_tien']) ?></div>
                    <div class="small"><?= nhan_han($kd['ngay_den_han']) ?></div>
                </div>
            </div>
            <div class="d-flex gap-2 justify-content-end mt-2">
                <form method="post" onsubmit="return confirm('Ghi khoản chi <?= e(format_tien($kd['so_tien'])) ?> từ ví <?= e($kd['ten_vi']) ?>?');">
                    <input type="hidden" name="hanh_dong" value="thanh_toan">
                    <input type="hidden" name="id" value="<?= $kd['id'] ?>">
                    <button class="btn btn-sm btn-outline-success"><i class="bi bi-check2"></i> Đã trả kỳ này</button>
                </form>
                <form method="post" onsubmit="return confirm('Xoá khoản định kỳ này?');">
                    <input type="hidden" name="hanh_dong" value="xoa">
                    <input type="hidden" name="id" value="<?= $kd['id'] ?>">
                    <button class="btn btn-sm btn-light text-danger" title="Xoá"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (empty($ds)): ?>
        <div class="list-group-item text-secondary py-4 text-center">Chưa có khoản định kỳ. Thêm tiền điện, tiền nhà, gói đăng ký... để được nhắc khi sắp đến hạn.</div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
