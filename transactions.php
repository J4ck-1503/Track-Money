<?php
// =====================================================================
//  transactions.php - Lịch sử giao dịch: lọc, tìm kiếm, xoá
//  Bộ lọc gửi bằng GET, ví dụ:
//    transactions.php?tu_ngay=2026-12-01&den_ngay=2026-12-31&vi=2&danh_muc=4&tim=cơm
//  Thêm và sửa giao dịch nằm ở transaction_form.php
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

// --- Xoá giao dịch (chỉ xoá được giao dịch thuộc ví của mình) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['xoa_id'])) {
    chay_sql($conn,
        "DELETE t FROM transactions t
         JOIN wallets w ON w.id = t.wallet_id
         WHERE t.id = ? AND w.user_id = ?",
        'ii', [(int) $_POST['xoa_id'], $user_id]);
    dat_thong_bao('Đã xoá giao dịch.');
    // Quay lại đúng trang đang xem (giữ nguyên bộ lọc)
    chuyen_trang('transactions.php?' . ($_POST['quay_lai'] ?? ''));
}

// --- Đọc bộ lọc. Mặc định: từ đầu tháng này đến hôm nay ---
$tu_ngay  = $_GET['tu_ngay']  ?? date('Y-m-01');
$den_ngay = $_GET['den_ngay'] ?? date('Y-m-t');
$loc_vi   = (int) ($_GET['vi'] ?? 0);
$loc_dm   = (int) ($_GET['danh_muc'] ?? 0);
$tim      = trim($_GET['tim'] ?? '');

// --- Ghép câu SQL theo bộ lọc ---
// Mỗi điều kiện thêm 1 đoạn "AND ..." và 1 tham số cho dấu ?
$dieu_kien = "w.user_id = ? AND t.ngay BETWEEN ? AND ?";
$kieu      = 'iss';
$tham_so   = [$user_id, $tu_ngay, $den_ngay];

if ($loc_vi > 0) {
    $dieu_kien .= " AND t.wallet_id = ?";
    $kieu      .= 'i';
    $tham_so[]  = $loc_vi;
}
if ($loc_dm > 0) {
    $dieu_kien .= " AND t.category_id = ?";
    $kieu      .= 'i';
    $tham_so[]  = $loc_dm;
}
if ($tim !== '') {
    // Tìm trong ghi chú hoặc tên danh mục
    $dieu_kien .= " AND (t.ghi_chu LIKE ? OR c.ten LIKE ?)";
    $kieu      .= 'ss';
    $tham_so[]  = '%' . $tim . '%';
    $tham_so[]  = '%' . $tim . '%';
}

$giao_dich = lay_nhieu($conn,
    "SELECT t.id, t.so_tien, t.ngay, t.ghi_chu, c.ten AS danh_muc, c.loai, w.ten_vi
     FROM transactions t
     JOIN wallets    w ON w.id = t.wallet_id
     JOIN categories c ON c.id = t.category_id
     WHERE $dieu_kien
     ORDER BY t.ngay DESC, t.id DESC",
    $kieu, $tham_so);

// Tổng thu, tổng chi của các giao dịch đang hiện
$tong_thu = $tong_chi = 0;
foreach ($giao_dich as $gd) {
    if ($gd['loai'] === 'thu') {
        $tong_thu += $gd['so_tien'];
    } else {
        $tong_chi += $gd['so_tien'];
    }
}

// Gom giao dịch theo ngày để hiển thị giống app: mỗi ngày một nhóm
$theo_ngay = [];
foreach ($giao_dich as $gd) {
    $theo_ngay[$gd['ngay']][] = $gd;
}

// Dữ liệu cho 2 ô chọn trong bộ lọc
$ds_vi = lay_nhieu($conn, "SELECT id, ten_vi FROM wallets WHERE user_id = ? ORDER BY id", 'i', [$user_id]);
$ds_dm = lay_nhieu($conn, "SELECT id, ten, loai FROM categories WHERE user_id = ? ORDER BY loai DESC, ten", 'i', [$user_id]);

// Chuỗi bộ lọc hiện tại, để sau khi xoá quay lại đúng chỗ
$chuoi_loc = http_build_query(['tu_ngay' => $tu_ngay, 'den_ngay' => $den_ngay, 'vi' => $loc_vi, 'danh_muc' => $loc_dm, 'tim' => $tim]);

$tieu_de = 'Giao dịch';
require 'includes/header.php';
?>

<!-- Bộ lọc -->
<form method="get" class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-6">
                <label class="form-label small mb-1">Từ ngày</label>
                <input type="date" name="tu_ngay" class="form-control form-control-sm" value="<?= e($tu_ngay) ?>">
            </div>
            <div class="col-6">
                <label class="form-label small mb-1">Đến ngày</label>
                <input type="date" name="den_ngay" class="form-control form-control-sm" value="<?= e($den_ngay) ?>">
            </div>
            <div class="col-6">
                <select name="vi" class="form-select form-select-sm">
                    <option value="0">Tất cả ví</option>
                    <?php foreach ($ds_vi as $v): ?>
                        <option value="<?= $v['id'] ?>" <?= $loc_vi === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['ten_vi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <select name="danh_muc" class="form-select form-select-sm">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($ds_dm as $dm): ?>
                        <option value="<?= $dm['id'] ?>" <?= $loc_dm === (int) $dm['id'] ? 'selected' : '' ?>>
                            <?= $dm['loai'] === 'thu' ? '+' : '−' ?> <?= e($dm['ten']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <div class="input-group input-group-sm">
                    <input type="text" name="tim" class="form-control" placeholder="Tìm theo ghi chú, danh mục..." value="<?= e($tim) ?>">
                    <button class="btn btn-primary"><i class="bi bi-search"></i> Lọc</button>
                    <a href="transactions.php" class="btn btn-light">Bỏ lọc</a>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Tổng thu / chi của kết quả lọc -->
<div class="row g-2 mb-3 text-center">
    <div class="col-4"><div class="stat-box"><div class="small text-secondary">Thu</div><div class="fw-semibold text-thu"><?= format_tien($tong_thu) ?></div></div></div>
    <div class="col-4"><div class="stat-box"><div class="small text-secondary">Chi</div><div class="fw-semibold text-chi"><?= format_tien($tong_chi) ?></div></div></div>
    <div class="col-4"><div class="stat-box"><div class="small text-secondary">Chênh lệch</div><div class="fw-semibold"><?= format_tien($tong_thu - $tong_chi) ?></div></div></div>
</div>

<!-- Danh sách giao dịch, nhóm theo ngày -->
<?php foreach ($theo_ngay as $ngay => $ds): ?>
    <div class="small text-secondary fw-semibold mt-3 mb-1"><?= date('d/m/Y', strtotime($ngay)) ?></div>
    <div class="list-group shadow-sm">
        <?php foreach ($ds as $gd): ?>
            <div class="list-group-item d-flex align-items-center gap-3 py-2">
                <span class="icon-circle icon-sm <?= $gd['loai'] === 'thu' ? 'text-thu' : 'text-chi' ?>">
                    <i class="bi <?= $gd['loai'] === 'thu' ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?>"></i>
                </span>
                <a href="transaction_form.php?id=<?= $gd['id'] ?>" class="flex-grow-1 text-reset text-decoration-none" style="min-width:0">
                    <div class="fw-semibold"><?= e($gd['danh_muc']) ?></div>
                    <div class="small text-secondary text-truncate">
                        <?= e($gd['ten_vi']) ?><?= $gd['ghi_chu'] ? ' · ' . e($gd['ghi_chu']) : '' ?>
                    </div>
                </a>
                <div class="fw-semibold text-nowrap <?= $gd['loai'] === 'thu' ? 'text-thu' : 'text-chi' ?>">
                    <?= $gd['loai'] === 'thu' ? '+' : '−' ?><?= format_tien($gd['so_tien']) ?>
                </div>
                <form method="post" onsubmit="return confirm('Xoá giao dịch này?');">
                    <input type="hidden" name="xoa_id" value="<?= $gd['id'] ?>">
                    <input type="hidden" name="quay_lai" value="<?= e($chuoi_loc) ?>">
                    <button class="btn btn-sm btn-light text-danger" title="Xoá"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php if (empty($giao_dich)): ?>
    <div class="text-center text-secondary py-5">
        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
        Không có giao dịch nào trong khoảng này.
    </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
