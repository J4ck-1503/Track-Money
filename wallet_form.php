<?php
// =====================================================================
//  wallet_form.php - Thêm ví mới HOẶC sửa ví
//    wallet_form.php        -> thêm mới
//    wallet_form.php?id=3   -> sửa ví có id = 3
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

$id = (int) ($_GET['id'] ?? 0);
$la_sua = $id > 0;

// Giá trị mặc định cho form
$vi = ['ten_vi' => '', 'loai_vi' => 'Tiền mặt', 'so_du_ban_dau' => 0];

// Nếu là sửa: lấy ví từ CSDL (chỉ lấy ví của chính mình)
if ($la_sua) {
    $vi = lay_mot($conn, "SELECT * FROM wallets WHERE id = ? AND user_id = ?", 'ii', [$id, $user_id]);
    if (!$vi) {
        dat_thong_bao('Không tìm thấy ví.', 'danger');
        chuyen_trang('wallets.php');
    }
}

$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vi['ten_vi']        = trim($_POST['ten_vi'] ?? '');
    $vi['loai_vi']       = $_POST['loai_vi'] ?? '';
    $vi['so_du_ban_dau'] = doc_so_tien($_POST['so_du_ban_dau'] ?? '0') ?? 0;

    if ($vi['ten_vi'] === '') {
        $loi[] = 'Vui lòng nhập tên ví.';
    }
    if (!array_key_exists($vi['loai_vi'], cac_loai_vi())) {
        $loi[] = 'Loại ví không hợp lệ.';
    }

    if (empty($loi)) {
        if ($la_sua) {
            chay_sql($conn, "UPDATE wallets SET ten_vi = ?, loai_vi = ?, so_du_ban_dau = ? WHERE id = ? AND user_id = ?",
                'ssiii', [$vi['ten_vi'], $vi['loai_vi'], $vi['so_du_ban_dau'], $id, $user_id]);
            dat_thong_bao('Đã cập nhật ví.');
        } else {
            chay_sql($conn, "INSERT INTO wallets (user_id, ten_vi, loai_vi, so_du_ban_dau) VALUES (?, ?, ?, ?)",
                'issi', [$user_id, $vi['ten_vi'], $vi['loai_vi'], $vi['so_du_ban_dau']]);
            dat_thong_bao('Đã thêm ví.');
        }
        chuyen_trang('wallets.php');
    }
}

$tieu_de = $la_sua ? 'Sửa ví' : 'Thêm ví';
require 'includes/header.php';
?>

<a href="wallets.php" class="text-decoration-none small"><i class="bi bi-chevron-left"></i> Danh sách ví</a>
<h1 class="h5 fw-bold my-3"><?= $tieu_de ?></h1>

<?php foreach ($loi as $l): ?>
    <div class="alert alert-danger py-2"><?= e($l) ?></div>
<?php endforeach; ?>

<form method="post" class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Tên ví</label>
            <input type="text" name="ten_vi" class="form-control" value="<?= e($vi['ten_vi']) ?>"
                   placeholder="Ví dụ: Tiền mặt, Vietcombank, MoMo" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Loại ví</label>
            <select name="loai_vi" class="form-select">
                <?php foreach (cac_loai_vi() as $loai => $icon): ?>
                    <option <?= $vi['loai_vi'] === $loai ? 'selected' : '' ?>><?= e($loai) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Số dư ban đầu (₫)</label>
            <input type="text" name="so_du_ban_dau" class="form-control" inputmode="numeric"
                   value="<?= e(number_format((float) $vi['so_du_ban_dau'], 0, ',', '.')) ?>">
            <div class="form-text">Số tiền đang có trong ví lúc bắt đầu ghi chép.</div>
        </div>
        <button class="btn btn-primary w-100">Lưu</button>
    </div>
</form>

<?php require 'includes/footer.php'; ?>
