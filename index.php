<?php
// =====================================================================
//  index.php - Trang tổng quan
//    - Tổng số dư và số dư từng ví (tính bằng SQL)
//    - Thu, chi, chênh lệch của tháng đang xem (đổi tháng bằng nút ‹ ›)
//    - Biểu đồ tròn: chi theo danh mục trong tháng (Chart.js)
//    - Biểu đồ cột: thu và chi 6 tháng gần nhất (Chart.js)
//    - Sắp đến hạn: khoản định kỳ trong 7 ngày tới + tổng nợ (Giai đoạn 2)
//    - 5 giao dịch gần nhất
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

// ---------------------------------------------------------------------
// 1. Tháng đang xem: ?thang=2026-12 (mặc định tháng hiện tại)
// ---------------------------------------------------------------------
$thang = $_GET['thang'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $thang)) {
    $thang = date('Y-m');
}
$dau_thang   = $thang . '-01';
$cuoi_thang  = date('Y-m-t', strtotime($dau_thang));
$thang_truoc = date('Y-m', strtotime($dau_thang . ' -1 month'));
$thang_sau   = date('Y-m', strtotime($dau_thang . ' +1 month'));

// ---------------------------------------------------------------------
// 2. Số dư các ví
// ---------------------------------------------------------------------
$danh_sach  = lay_danh_sach_vi($conn, $user_id);
$bieu_tuong = cac_loai_vi();
$tong_so_du = 0;
foreach ($danh_sach as $vi) {
    $tong_so_du += $vi['so_du'];
}

// ---------------------------------------------------------------------
// 3. Tổng thu và tổng chi trong tháng: 1 câu SQL, cộng có điều kiện
// ---------------------------------------------------------------------
$tong = lay_mot($conn,
    "SELECT COALESCE(SUM(CASE WHEN c.loai = 'thu' THEN t.so_tien END), 0) AS thu,
            COALESCE(SUM(CASE WHEN c.loai = 'chi' THEN t.so_tien END), 0) AS chi
     FROM transactions t
     JOIN wallets w    ON w.id = t.wallet_id
     JOIN categories c ON c.id = t.category_id
     WHERE w.user_id = ? AND t.ngay BETWEEN ? AND ?",
    'iss', [$user_id, $dau_thang, $cuoi_thang]);

// ---------------------------------------------------------------------
// 4. Chi theo danh mục trong tháng (cho biểu đồ tròn): GROUP BY danh mục
// ---------------------------------------------------------------------
$chi_theo_dm = lay_nhieu($conn,
    "SELECT c.ten, SUM(t.so_tien) AS tong
     FROM transactions t
     JOIN wallets w    ON w.id = t.wallet_id
     JOIN categories c ON c.id = t.category_id
     WHERE w.user_id = ? AND c.loai = 'chi' AND t.ngay BETWEEN ? AND ?
     GROUP BY c.id, c.ten
     ORDER BY tong DESC",
    'iss', [$user_id, $dau_thang, $cuoi_thang]);

// ---------------------------------------------------------------------
// 5. Thu và chi 6 tháng gần nhất (cho biểu đồ cột): GROUP BY tháng
// ---------------------------------------------------------------------
$sau_thang_truoc = date('Y-m-01', strtotime($dau_thang . ' -5 months'));
$theo_thang = lay_nhieu($conn,
    "SELECT DATE_FORMAT(t.ngay, '%Y-%m') AS thang,
            SUM(CASE WHEN c.loai = 'thu' THEN t.so_tien ELSE 0 END) AS thu,
            SUM(CASE WHEN c.loai = 'chi' THEN t.so_tien ELSE 0 END) AS chi
     FROM transactions t
     JOIN wallets w    ON w.id = t.wallet_id
     JOIN categories c ON c.id = t.category_id
     WHERE w.user_id = ? AND t.ngay BETWEEN ? AND ?
     GROUP BY thang",
    'iss', [$user_id, $sau_thang_truoc, $cuoi_thang]);

// Tháng nào không có giao dịch thì SQL không trả về, nên điền 0 cho đủ 6 tháng
$nhan_thang = $cot_thu = $cot_chi = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m', strtotime($dau_thang . " -$i months"));
    $nhan_thang[] = 'T' . (int) substr($m, 5, 2);
    $cot_thu[] = 0;
    $cot_chi[] = 0;
    foreach ($theo_thang as $dong) {
        if ($dong['thang'] === $m) {
            $cot_thu[count($cot_thu) - 1] = (float) $dong['thu'];
            $cot_chi[count($cot_chi) - 1] = (float) $dong['chi'];
        }
    }
}

// ---------------------------------------------------------------------
// 6. 5 giao dịch gần nhất
// ---------------------------------------------------------------------
$gan_day = lay_nhieu($conn,
    "SELECT t.id, t.so_tien, t.ngay, t.ghi_chu, c.ten AS danh_muc, c.loai, w.ten_vi
     FROM transactions t
     JOIN wallets w    ON w.id = t.wallet_id
     JOIN categories c ON c.id = t.category_id
     WHERE w.user_id = ?
     ORDER BY t.ngay DESC, t.id DESC
     LIMIT 5",
    'i', [$user_id]);

// ---------------------------------------------------------------------
// 7. Giai đoạn 2: khoản định kỳ đến hạn trong 7 ngày (kể cả quá hạn) và tổng nợ
// ---------------------------------------------------------------------
$sap_den_han = lay_nhieu($conn,
    "SELECT r.id, r.ten, r.so_tien, r.ngay_den_han
     FROM recurring r JOIN wallets w ON w.id = r.wallet_id
     WHERE w.user_id = ? AND r.ngay_den_han <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
     ORDER BY r.ngay_den_han",
    'i', [$user_id]);

$tong_no = lay_mot($conn,
    "SELECT COALESCE(SUM(CASE WHEN loai = 'vay'     THEN so_tien END), 0) AS phai_tra,
            COALESCE(SUM(CASE WHEN loai = 'cho_vay' THEN so_tien END), 0) AS phai_thu
     FROM debts WHERE user_id = ? AND da_tra = 0",
    'i', [$user_id]);

$tieu_de = 'Tổng quan';
require 'includes/header.php';
?>

<!-- Thẻ tổng số dư -->
<section class="balance-card mb-3">
    <div class="small opacity-75">Tổng số dư</div>
    <div class="display-6 fw-bold"><?= format_tien($tong_so_du) ?></div>
    <div class="small opacity-75"><?= count($danh_sach) ?> ví</div>
</section>

<!-- Chọn tháng -->
<div class="d-flex align-items-center justify-content-between mb-2">
    <a href="?thang=<?= $thang_truoc ?>" class="btn btn-sm btn-light"><i class="bi bi-chevron-left"></i></a>
    <span class="fw-semibold">Tháng <?= date('m/Y', strtotime($dau_thang)) ?></span>
    <a href="?thang=<?= $thang_sau ?>" class="btn btn-sm btn-light"><i class="bi bi-chevron-right"></i></a>
</div>

<!-- Thu / chi / chênh lệch trong tháng -->
<div class="row g-2 mb-3 text-center">
    <div class="col-4"><div class="stat-box"><div class="small text-secondary">Thu</div><div class="fw-semibold text-thu"><?= format_tien($tong['thu']) ?></div></div></div>
    <div class="col-4"><div class="stat-box"><div class="small text-secondary">Chi</div><div class="fw-semibold text-chi"><?= format_tien($tong['chi']) ?></div></div></div>
    <div class="col-4"><div class="stat-box"><div class="small text-secondary">Còn lại</div><div class="fw-semibold"><?= format_tien($tong['thu'] - $tong['chi']) ?></div></div></div>
</div>

<!-- Sắp đến hạn (Giai đoạn 2) -->
<?php if ($sap_den_han): ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-baseline mb-2">
                <h2 class="h6 mb-0"><i class="bi bi-bell text-warning"></i> Sắp đến hạn</h2>
                <a href="recurring.php" class="small text-decoration-none">Xem tất cả</a>
            </div>
            <?php foreach ($sap_den_han as $kd): ?>
                <div class="d-flex justify-content-between align-items-center py-1">
                    <span><?= e($kd['ten']) ?> <?= nhan_han($kd['ngay_den_han']) ?></span>
                    <span class="fw-semibold text-nowrap"><?= format_tien($kd['so_tien']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Tổng nợ (Giai đoạn 2) -->
<a href="debts.php" class="row g-2 mb-3 text-center text-decoration-none text-reset">
    <div class="col-6"><div class="stat-box"><div class="small text-secondary">Còn phải trả</div><div class="fw-semibold text-chi"><?= format_tien($tong_no['phai_tra']) ?></div></div></div>
    <div class="col-6"><div class="stat-box"><div class="small text-secondary">Còn phải thu</div><div class="fw-semibold text-thu"><?= format_tien($tong_no['phai_thu']) ?></div></div></div>
</a>

<!-- Biểu đồ tròn: chi theo danh mục -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h6 mb-3">Chi theo danh mục</h2>
        <?php if (empty($chi_theo_dm)): ?>
            <p class="text-secondary small mb-0">Tháng này chưa có khoản chi nào.</p>
        <?php else: ?>
            <div class="chart-box"><canvas id="bieuDoTron"></canvas></div>
        <?php endif; ?>
    </div>
</div>

<!-- Biểu đồ cột: 6 tháng -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <h2 class="h6 mb-3">Thu và chi 6 tháng</h2>
        <div class="chart-box"><canvas id="bieuDoCot"></canvas></div>
    </div>
</div>

<!-- Số dư từng ví -->
<div class="d-flex justify-content-between align-items-baseline mb-2">
    <h2 class="h6 text-secondary mb-0">Ví của tôi</h2>
    <a href="wallets.php" class="small text-decoration-none">Quản lý ví</a>
</div>
<div class="list-group shadow-sm mb-3">
    <?php foreach ($danh_sach as $vi): ?>
        <div class="list-group-item d-flex align-items-center gap-3 py-2">
            <span class="icon-circle"><i class="bi <?= $bieu_tuong[$vi['loai_vi']] ?? 'bi-wallet2' ?>"></i></span>
            <div class="flex-grow-1">
                <div class="fw-semibold"><?= e($vi['ten_vi']) ?></div>
                <div class="small text-secondary"><?= e($vi['loai_vi']) ?></div>
            </div>
            <div class="fw-semibold <?= $vi['so_du'] < 0 ? 'text-danger' : '' ?>"><?= format_tien($vi['so_du']) ?></div>
        </div>
    <?php endforeach; ?>
    <?php if (empty($danh_sach)): ?>
        <div class="list-group-item text-secondary py-3">Chưa có ví nào.</div>
    <?php endif; ?>
</div>

<!-- Giao dịch gần đây -->
<div class="d-flex justify-content-between align-items-baseline mb-2">
    <h2 class="h6 text-secondary mb-0">Giao dịch gần đây</h2>
    <a href="transactions.php" class="small text-decoration-none">Xem tất cả</a>
</div>
<div class="list-group shadow-sm mb-3">
    <?php foreach ($gan_day as $gd): ?>
        <a href="transaction_form.php?id=<?= $gd['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-2">
            <span class="icon-circle icon-sm <?= $gd['loai'] === 'thu' ? 'text-thu' : 'text-chi' ?>">
                <i class="bi <?= $gd['loai'] === 'thu' ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?>"></i>
            </span>
            <div class="flex-grow-1" style="min-width:0">
                <div class="fw-semibold"><?= e($gd['danh_muc']) ?></div>
                <div class="small text-secondary text-truncate"><?= date('d/m', strtotime($gd['ngay'])) ?> · <?= e($gd['ten_vi']) ?></div>
            </div>
            <div class="fw-semibold text-nowrap <?= $gd['loai'] === 'thu' ? 'text-thu' : 'text-chi' ?>">
                <?= $gd['loai'] === 'thu' ? '+' : '−' ?><?= format_tien($gd['so_tien']) ?>
            </div>
        </a>
    <?php endforeach; ?>
    <?php if (empty($gan_day)): ?>
        <div class="list-group-item text-secondary py-3">Chưa có giao dịch. Bấm nút + để ghi khoản đầu tiên.</div>
    <?php endif; ?>
</div>

<!-- Chart.js: tải sẵn trong assets/vendor -->
<script src="assets/vendor/chartjs/chart.umd.js"></script>
<script>
    // Dữ liệu từ PHP chuyển sang JavaScript bằng json_encode
    const tenDanhMuc = <?= json_encode(array_column($chi_theo_dm, 'ten')) ?>;
    const tienDanhMuc = <?= json_encode(array_map('floatval', array_column($chi_theo_dm, 'tong'))) ?>;
    const nhanThang  = <?= json_encode($nhan_thang) ?>;
    const cotThu     = <?= json_encode($cot_thu) ?>;
    const cotChi     = <?= json_encode($cot_chi) ?>;

    // Hiển thị số tiền kiểu Việt Nam: 1.500.000 ₫
    const dinhDangTien = (so) => so.toLocaleString('vi-VN') + ' ₫';

    // Biểu đồ tròn (doughnut)
    if (document.getElementById('bieuDoTron')) {
        new Chart(document.getElementById('bieuDoTron'), {
            type: 'doughnut',
            data: {
                labels: tenDanhMuc,
                datasets: [{
                    data: tienDanhMuc,
                    backgroundColor: ['#0f766e', '#f59e0b', '#3b82f6', '#ef4444', '#8b5cf6', '#ec4899', '#10b981', '#6b7280', '#84cc16', '#f97316'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12 } },
                    tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + dinhDangTien(ctx.raw) } }
                }
            }
        });
    }

    // Biểu đồ cột: thu (xanh) và chi (đỏ) theo tháng
    new Chart(document.getElementById('bieuDoCot'), {
        type: 'bar',
        data: {
            labels: nhanThang,
            datasets: [
                { label: 'Thu', data: cotThu, backgroundColor: '#16a34a', borderRadius: 4 },
                { label: 'Chi', data: cotChi, backgroundColor: '#dc2626', borderRadius: 4 }
            ]
        },
        options: {
            maintainAspectRatio: false,
            scales: {
                y: { ticks: { callback: (v) => (v / 1000000) + 'tr' }, grid: { color: '#eef0f2' } },
                x: { grid: { display: false } }
            },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12 } },
                tooltip: { callbacks: { label: (ctx) => ctx.dataset.label + ': ' + dinhDangTien(ctx.raw) } }
            }
        }
    });
</script>

<?php require 'includes/footer.php'; ?>
