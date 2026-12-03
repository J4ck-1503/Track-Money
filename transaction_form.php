<?php
// =====================================================================
//  transaction_form.php - Thêm giao dịch mới HOẶC sửa giao dịch
//    transaction_form.php           -> thêm khoản chi (mặc định)
//    transaction_form.php?loai=thu  -> thêm khoản thu
//    transaction_form.php?id=7      -> sửa giao dịch id 7
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

$id = (int) ($_GET['id'] ?? 0);
$la_sua = $id > 0;

// Giá trị mặc định cho form thêm mới
$gd = [
    'wallet_id'   => 0,
    'category_id' => 0,
    'so_tien'     => '',
    'ngay'        => date('Y-m-d'),   // hôm nay
    'ghi_chu'     => '',
];
$loai = ($_GET['loai'] ?? 'chi') === 'thu' ? 'thu' : 'chi';

// Nếu là sửa: lấy giao dịch (chỉ của ví thuộc về mình)
if ($la_sua) {
    $gd = lay_mot($conn,
        "SELECT t.*, c.loai FROM transactions t
         JOIN wallets w    ON w.id = t.wallet_id
         JOIN categories c ON c.id = t.category_id
         WHERE t.id = ? AND w.user_id = ?",
        'ii', [$id, $user_id]);
    if (!$gd) {
        dat_thong_bao('Không tìm thấy giao dịch.', 'danger');
        chuyen_trang('transactions.php');
    }
    $loai = $gd['loai'];
}

$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gd['wallet_id']   = (int) ($_POST['wallet_id'] ?? 0);
    $gd['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $gd['so_tien']     = doc_so_tien($_POST['so_tien'] ?? '');
    $gd['ngay']        = $_POST['ngay'] ?? '';
    $gd['ghi_chu']     = trim($_POST['ghi_chu'] ?? '');

    // Kiểm tra dữ liệu
    if (!$gd['so_tien'] || $gd['so_tien'] <= 0) {
        $loi[] = 'Số tiền phải lớn hơn 0.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $gd['ngay']);
    if (!$d || $d->format('Y-m-d') !== $gd['ngay']) {
        $loi[] = 'Ngày không hợp lệ.';
    }
    // Ví và danh mục phải là của chính mình
    if (!lay_mot($conn, "SELECT id FROM wallets WHERE id = ? AND user_id = ?", 'ii', [$gd['wallet_id'], $user_id])) {
        $loi[] = 'Vui lòng chọn ví.';
    }
    $dm = lay_mot($conn, "SELECT loai FROM categories WHERE id = ? AND user_id = ?", 'ii', [$gd['category_id'], $user_id]);
    if (!$dm) {
        $loi[] = 'Vui lòng chọn danh mục.';
    } else {
        $loai = $dm['loai'];
    }

    if (empty($loi)) {
        if ($la_sua) {
            chay_sql($conn,
                "UPDATE transactions SET wallet_id = ?, category_id = ?, so_tien = ?, ngay = ?, ghi_chu = ? WHERE id = ?",
                'iiissi', [$gd['wallet_id'], $gd['category_id'], $gd['so_tien'], $gd['ngay'], $gd['ghi_chu'], $id]);
            dat_thong_bao('Đã cập nhật giao dịch.');
        } else {
            chay_sql($conn,
                "INSERT INTO transactions (wallet_id, category_id, so_tien, ngay, ghi_chu) VALUES (?, ?, ?, ?, ?)",
                'iiiss', [$gd['wallet_id'], $gd['category_id'], $gd['so_tien'], $gd['ngay'], $gd['ghi_chu']]);
            dat_thong_bao('Đã ghi ' . ($loai === 'thu' ? 'khoản thu ' : 'khoản chi ') . format_tien($gd['so_tien']) . '.');
        }
        chuyen_trang('transactions.php');
    }
}

// Danh sách ví và danh mục (chỉ danh mục đúng loại thu/chi đang chọn)
$ds_vi = lay_danh_sach_vi($conn, $user_id);
$ds_dm = lay_nhieu($conn, "SELECT id, ten FROM categories WHERE user_id = ? AND loai = ? ORDER BY ten", 'is', [$user_id, $loai]);

// Thêm mới mà chưa chọn ví: chọn sẵn ví đầu tiên
if (!$gd['wallet_id'] && $ds_vi) {
    $gd['wallet_id'] = $ds_vi[0]['id'];
}

$tieu_de = $la_sua ? 'Sửa giao dịch' : 'Thêm giao dịch';
require 'includes/header.php';
?>

<a href="transactions.php" class="text-decoration-none small"><i class="bi bi-chevron-left"></i> Giao dịch</a>
<h1 class="h5 fw-bold my-3"><?= $tieu_de ?></h1>

<?php foreach ($loi as $l): ?>
    <div class="alert alert-danger py-2"><?= e($l) ?></div>
<?php endforeach; ?>

<?php if (!$la_sua): ?>
    <!-- Chọn Khoản chi / Khoản thu. Đổi tab sẽ tải lại trang với danh mục tương ứng -->
    <ul class="nav nav-pills nav-fill mb-3 bg-white rounded shadow-sm p-1">
        <li class="nav-item"><a class="nav-link <?= $loai === 'chi' ? 'active' : '' ?>" href="?loai=chi">Khoản chi</a></li>
        <li class="nav-item"><a class="nav-link <?= $loai === 'thu' ? 'active' : '' ?>" href="?loai=thu">Khoản thu</a></li>
    </ul>
<?php endif; ?>

<?php if (empty($ds_vi)): ?>
    <div class="alert alert-warning">Bạn chưa có ví nào. <a href="wallet_form.php">Tạo ví</a> trước khi ghi giao dịch.</div>
<?php else: ?>
<form method="post" class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label">Số tiền (₫)</label>
            <input type="text" name="so_tien" inputmode="numeric" autofocus required
                   class="form-control form-control-lg fw-bold <?= $loai === 'thu' ? 'text-thu' : 'text-chi' ?>"
                   value="<?= $gd['so_tien'] !== '' && $gd['so_tien'] !== null ? e(number_format((float) $gd['so_tien'], 0, ',', '.')) : '' ?>"
                   placeholder="0">
        </div>

        <!-- Danh mục: các nút bấm chọn nhanh (thực chất là radio) -->
        <label class="form-label">Danh mục</label>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach ($ds_dm as $dm): ?>
                <input type="radio" class="btn-check" name="category_id" id="dm<?= $dm['id'] ?>" value="<?= $dm['id'] ?>"
                       <?= (int) $gd['category_id'] === (int) $dm['id'] ? 'checked' : '' ?> required>
                <label class="btn btn-sm btn-outline-secondary rounded-pill" for="dm<?= $dm['id'] ?>"><?= e($dm['ten']) ?></label>
            <?php endforeach; ?>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-6">
                <label class="form-label">Ví</label>
                <select name="wallet_id" class="form-select">
                    <?php foreach ($ds_vi as $v): ?>
                        <option value="<?= $v['id'] ?>" <?= (int) $gd['wallet_id'] === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['ten_vi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label">Ngày</label>
                <input type="date" name="ngay" class="form-control" value="<?= e($gd['ngay']) ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Ghi chú</label>
            <input type="text" name="ghi_chu" class="form-control" maxlength="255" value="<?= e($gd['ghi_chu']) ?>" placeholder="Không bắt buộc">
        </div>

        <button class="btn btn-primary w-100 py-2">Lưu</button>
    </div>
</form>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
