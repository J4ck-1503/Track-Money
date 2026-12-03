<?php
// =====================================================================
//  debt_form.php - Thêm hoặc sửa khoản nợ
//    debt_form.php?loai=vay       -> thêm khoản đi vay
//    debt_form.php?loai=cho_vay   -> thêm khoản cho vay
//    debt_form.php?id=3           -> sửa khoản nợ id 3
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

$id = (int) ($_GET['id'] ?? 0);
$la_sua = $id > 0;

$no = [
    'doi_tac' => '',
    'so_tien' => '',
    'loai'    => ($_GET['loai'] ?? '') === 'cho_vay' ? 'cho_vay' : 'vay',
    'han_tra' => '',
    'ghi_chu' => '',
];

if ($la_sua) {
    $no = lay_mot($conn, "SELECT * FROM debts WHERE id = ? AND user_id = ?", 'ii', [$id, $user_id]);
    if (!$no) {
        dat_thong_bao('Không tìm thấy khoản nợ.', 'danger');
        chuyen_trang('debts.php');
    }
}

$loi = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no['doi_tac'] = trim($_POST['doi_tac'] ?? '');
    $no['so_tien'] = doc_so_tien($_POST['so_tien'] ?? '');
    $no['loai']    = ($_POST['loai'] ?? '') === 'cho_vay' ? 'cho_vay' : 'vay';
    $no['han_tra'] = $_POST['han_tra'] ?? '';
    $no['ghi_chu'] = trim($_POST['ghi_chu'] ?? '');

    if ($no['doi_tac'] === '') {
        $loi[] = 'Vui lòng nhập tên người vay / cho vay.';
    }
    if (!$no['so_tien'] || $no['so_tien'] <= 0) {
        $loi[] = 'Số tiền phải lớn hơn 0.';
    }
    // Hạn trả không bắt buộc. Để trống thì lưu NULL.
    $han_tra = $no['han_tra'] === '' ? null : $no['han_tra'];
    if ($han_tra !== null) {
        $d = DateTime::createFromFormat('Y-m-d', $han_tra);
        if (!$d || $d->format('Y-m-d') !== $han_tra) {
            $loi[] = 'Hạn trả không hợp lệ.';
        }
    }

    if (empty($loi)) {
        if ($la_sua) {
            chay_sql($conn,
                "UPDATE debts SET doi_tac = ?, so_tien = ?, loai = ?, han_tra = ?, ghi_chu = ? WHERE id = ? AND user_id = ?",
                'sisssii', [$no['doi_tac'], $no['so_tien'], $no['loai'], $han_tra, $no['ghi_chu'], $id, $user_id]);
            dat_thong_bao('Đã cập nhật khoản nợ.');
        } else {
            chay_sql($conn,
                "INSERT INTO debts (user_id, doi_tac, so_tien, loai, han_tra, ghi_chu) VALUES (?, ?, ?, ?, ?, ?)",
                'isisss', [$user_id, $no['doi_tac'], $no['so_tien'], $no['loai'], $han_tra, $no['ghi_chu']]);
            dat_thong_bao('Đã thêm khoản nợ.');
        }
        chuyen_trang('debts.php?tab=' . $no['loai']);
    }
}

$tieu_de = $la_sua ? 'Sửa khoản nợ' : 'Thêm khoản nợ';
require 'includes/header.php';
?>

<a href="debts.php" class="text-decoration-none small"><i class="bi bi-chevron-left"></i> Khoản nợ</a>
<h1 class="h5 fw-bold my-3"><?= $tieu_de ?></h1>

<?php foreach ($loi as $l): ?>
    <div class="alert alert-danger py-2"><?= e($l) ?></div>
<?php endforeach; ?>

<form method="post" class="card border-0 shadow-sm">
    <div class="card-body">
        <!-- Chọn loại: 2 nút radio dạng nút bấm -->
        <div class="btn-group w-100 mb-3">
            <input type="radio" class="btn-check" name="loai" id="loaiVay" value="vay" <?= $no['loai'] === 'vay' ? 'checked' : '' ?>>
            <label class="btn btn-outline-secondary" for="loaiVay">Tôi đi vay</label>
            <input type="radio" class="btn-check" name="loai" id="loaiChoVay" value="cho_vay" <?= $no['loai'] === 'cho_vay' ? 'checked' : '' ?>>
            <label class="btn btn-outline-secondary" for="loaiChoVay">Tôi cho vay</label>
        </div>
        <div class="mb-3">
            <label class="form-label">Người vay / cho vay</label>
            <input type="text" name="doi_tac" class="form-control" value="<?= e($no['doi_tac']) ?>" placeholder="Ví dụ: Minh, Chị Lan" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Số tiền (₫)</label>
            <input type="text" name="so_tien" inputmode="numeric" class="form-control" required
                   value="<?= $no['so_tien'] !== '' && $no['so_tien'] !== null ? e(number_format((float) $no['so_tien'], 0, ',', '.')) : '' ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Hạn trả</label>
            <input type="date" name="han_tra" class="form-control" value="<?= e($no['han_tra']) ?>">
            <div class="form-text">Không bắt buộc.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Ghi chú</label>
            <input type="text" name="ghi_chu" class="form-control" maxlength="255" value="<?= e($no['ghi_chu']) ?>">
        </div>
        <button class="btn btn-primary w-100">Lưu</button>
    </div>
</form>

<?php require 'includes/footer.php'; ?>
