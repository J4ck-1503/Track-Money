<?php
// =====================================================================
//  recurring_form.php - Thêm hoặc sửa khoản định kỳ
//    recurring_form.php        -> thêm mới
//    recurring_form.php?id=2   -> sửa khoản id 2
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

$id = (int) ($_GET['id'] ?? 0);
$la_sua = $id > 0;

$kd = [
    'ten'          => '',
    'so_tien'      => '',
    'chu_ky'       => 'thang',
    'ngay_den_han' => date('Y-m-d'),
    'wallet_id'    => 0,
    'category_id'  => 0,
];

if ($la_sua) {
    $kd = lay_mot($conn,
        "SELECT r.* FROM recurring r JOIN wallets w ON w.id = r.wallet_id
         WHERE r.id = ? AND w.user_id = ?",
        'ii', [$id, $user_id]);
    if (!$kd) {
        dat_thong_bao('Không tìm thấy khoản định kỳ.', 'danger');
        chuyen_trang('recurring.php');
    }
}

$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kd['ten']          = trim($_POST['ten'] ?? '');
    $kd['so_tien']      = doc_so_tien($_POST['so_tien'] ?? '');
    $kd['chu_ky']       = $_POST['chu_ky'] ?? '';
    $kd['ngay_den_han'] = $_POST['ngay_den_han'] ?? '';
    $kd['wallet_id']    = (int) ($_POST['wallet_id'] ?? 0);
    $kd['category_id']  = (int) ($_POST['category_id'] ?? 0);

    if ($kd['ten'] === '') {
        $loi[] = 'Vui lòng nhập tên khoản định kỳ.';
    }
    if (!$kd['so_tien'] || $kd['so_tien'] <= 0) {
        $loi[] = 'Số tiền phải lớn hơn 0.';
    }
    if (!array_key_exists($kd['chu_ky'], cac_chu_ky())) {
        $loi[] = 'Chu kỳ không hợp lệ.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $kd['ngay_den_han']);
    if (!$d || $d->format('Y-m-d') !== $kd['ngay_den_han']) {
        $loi[] = 'Ngày đến hạn không hợp lệ.';
    }
    if (!lay_mot($conn, "SELECT id FROM wallets WHERE id = ? AND user_id = ?", 'ii', [$kd['wallet_id'], $user_id])) {
        $loi[] = 'Vui lòng chọn ví.';
    }
    if (!lay_mot($conn, "SELECT id FROM categories WHERE id = ? AND user_id = ? AND loai = 'chi'", 'ii', [$kd['category_id'], $user_id])) {
        $loi[] = 'Vui lòng chọn danh mục chi.';
    }

    if (empty($loi)) {
        if ($la_sua) {
            chay_sql($conn,
                "UPDATE recurring SET ten = ?, so_tien = ?, chu_ky = ?, ngay_den_han = ?, wallet_id = ?, category_id = ? WHERE id = ?",
                'sissiii', [$kd['ten'], $kd['so_tien'], $kd['chu_ky'], $kd['ngay_den_han'], $kd['wallet_id'], $kd['category_id'], $id]);
            dat_thong_bao('Đã cập nhật khoản định kỳ.');
        } else {
            chay_sql($conn,
                "INSERT INTO recurring (ten, so_tien, chu_ky, ngay_den_han, wallet_id, category_id) VALUES (?, ?, ?, ?, ?, ?)",
                'sissii', [$kd['ten'], $kd['so_tien'], $kd['chu_ky'], $kd['ngay_den_han'], $kd['wallet_id'], $kd['category_id']]);
            dat_thong_bao('Đã thêm khoản định kỳ.');
        }
        chuyen_trang('recurring.php');
    }
}

$ds_vi = lay_nhieu($conn, "SELECT id, ten_vi FROM wallets WHERE user_id = ? ORDER BY id", 'i', [$user_id]);
$ds_dm = lay_nhieu($conn, "SELECT id, ten FROM categories WHERE user_id = ? AND loai = 'chi' ORDER BY ten", 'i', [$user_id]);

// Thêm mới: chọn sẵn danh mục "Hoá đơn" nếu có
if (!$kd['category_id']) {
    foreach ($ds_dm as $dm) {
        if ($dm['ten'] === 'Hoá đơn') {
            $kd['category_id'] = $dm['id'];
        }
    }
}

$tieu_de = $la_sua ? 'Sửa khoản định kỳ' : 'Thêm khoản định kỳ';
require 'includes/header.php';
?>

<a href="recurring.php" class="text-decoration-none small"><i class="bi bi-chevron-left"></i> Khoản định kỳ</a>
<h1 class="h5 fw-bold my-3"><?= $tieu_de ?></h1>

<?php foreach ($loi as $l): ?>
    <div class="alert alert-danger py-2"><?= e($l) ?></div>
<?php endforeach; ?>

<form method="post" class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Tên</label>
            <input type="text" name="ten" class="form-control" value="<?= e($kd['ten']) ?>" placeholder="Ví dụ: Tiền điện, Netflix" required>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label">Số tiền (₫)</label>
                <input type="text" name="so_tien" inputmode="numeric" class="form-control" required
                       value="<?= $kd['so_tien'] !== '' && $kd['so_tien'] !== null ? e(number_format((float) $kd['so_tien'], 0, ',', '.')) : '' ?>">
            </div>
            <div class="col-6">
                <label class="form-label">Chu kỳ</label>
                <select name="chu_ky" class="form-select">
                    <?php foreach (cac_chu_ky() as $ma => $ten): ?>
                        <option value="<?= $ma ?>" <?= $kd['chu_ky'] === $ma ? 'selected' : '' ?>><?= $ten ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Ngày đến hạn tiếp theo</label>
            <input type="date" name="ngay_den_han" class="form-control" value="<?= e($kd['ngay_den_han']) ?>" required>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label">Trả từ ví</label>
                <select name="wallet_id" class="form-select">
                    <?php foreach ($ds_vi as $v): ?>
                        <option value="<?= $v['id'] ?>" <?= (int) $kd['wallet_id'] === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['ten_vi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label">Danh mục</label>
                <select name="category_id" class="form-select">
                    <?php foreach ($ds_dm as $dm): ?>
                        <option value="<?= $dm['id'] ?>" <?= (int) $kd['category_id'] === (int) $dm['id'] ? 'selected' : '' ?>><?= e($dm['ten']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="btn btn-primary w-100">Lưu</button>
    </div>
</form>

<?php require 'includes/footer.php'; ?>
