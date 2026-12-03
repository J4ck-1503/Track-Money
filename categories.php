<?php
// =====================================================================
//  categories.php - Danh mục thu / chi: danh sách, thêm, sửa, xoá (cùng 1 trang)
//    categories.php?loai=chi        -> xem danh mục chi (mặc định)
//    categories.php?loai=thu        -> xem danh mục thu
//    categories.php?loai=chi&sua=5  -> đang sửa danh mục id 5
//  Mở từ trang "Thêm" (more.php)
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();
$user_id = user_id_hien_tai();

$loai = ($_GET['loai'] ?? 'chi') === 'thu' ? 'thu' : 'chi';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hanh_dong = $_POST['hanh_dong'] ?? '';

    // --- Thêm danh mục ---
    if ($hanh_dong === 'them') {
        $ten = trim($_POST['ten'] ?? '');
        if ($ten !== '') {
            chay_sql($conn, "INSERT INTO categories (user_id, ten, loai) VALUES (?, ?, ?)", 'iss', [$user_id, $ten, $loai]);
            dat_thong_bao('Đã thêm danh mục "' . $ten . '".');
        }
    }

    // --- Sửa tên danh mục ---
    if ($hanh_dong === 'sua') {
        $ten = trim($_POST['ten'] ?? '');
        if ($ten !== '') {
            chay_sql($conn, "UPDATE categories SET ten = ? WHERE id = ? AND user_id = ?",
                'sii', [$ten, (int) $_POST['id'], $user_id]);
            dat_thong_bao('Đã đổi tên danh mục.');
        }
    }

    // --- Xoá danh mục: chỉ xoá được khi chưa có giao dịch nào dùng nó ---
    if ($hanh_dong === 'xoa') {
        $id = (int) $_POST['id'];
        $dem    = lay_mot($conn, "SELECT COUNT(*) AS so FROM transactions WHERE category_id = ?", 'i', [$id]);
        $dem_dk = lay_mot($conn, "SELECT COUNT(*) AS so FROM recurring WHERE category_id = ?", 'i', [$id]);
        if ($dem['so'] > 0) {
            dat_thong_bao('Không xoá được: danh mục đang có ' . $dem['so'] . ' giao dịch.', 'warning');
        } elseif ($dem_dk['so'] > 0) {
            dat_thong_bao('Không xoá được: danh mục đang dùng cho ' . $dem_dk['so'] . ' khoản định kỳ.', 'warning');
        } else {
            chay_sql($conn, "DELETE FROM categories WHERE id = ? AND user_id = ?", 'ii', [$id, $user_id]);
            dat_thong_bao('Đã xoá danh mục.');
        }
    }

    chuyen_trang('categories.php?loai=' . $loai);
}

// Lấy danh mục theo loại, kèm số giao dịch đang dùng
$danh_sach = lay_nhieu($conn,
    "SELECT c.id, c.ten, COUNT(t.id) AS so_giao_dich
     FROM categories c
     LEFT JOIN transactions t ON t.category_id = c.id
     WHERE c.user_id = ? AND c.loai = ?
     GROUP BY c.id, c.ten
     ORDER BY c.ten",
    'is', [$user_id, $loai]);

$dang_sua = (int) ($_GET['sua'] ?? 0);

$tieu_de = 'Danh mục';
require 'includes/header.php';
?>

<a href="more.php" class="text-decoration-none small d-inline-block mb-2"><i class="bi bi-chevron-left"></i> Thêm</a>

<!-- Hai tab: Chi / Thu -->
<ul class="nav nav-pills nav-fill mb-3 bg-white rounded shadow-sm p-1">
    <li class="nav-item"><a class="nav-link <?= $loai === 'chi' ? 'active' : '' ?>" href="?loai=chi">Khoản chi</a></li>
    <li class="nav-item"><a class="nav-link <?= $loai === 'thu' ? 'active' : '' ?>" href="?loai=thu">Khoản thu</a></li>
</ul>

<!-- Form thêm nhanh -->
<form method="post" class="input-group mb-3 shadow-sm">
    <input type="hidden" name="hanh_dong" value="them">
    <input type="text" name="ten" class="form-control" placeholder="Tên danh mục <?= $loai ?> mới" required>
    <button class="btn btn-primary"><i class="bi bi-plus-lg"></i> Thêm</button>
</form>

<div class="list-group shadow-sm">
    <?php foreach ($danh_sach as $dm): ?>
        <div class="list-group-item py-2">
            <?php if ($dang_sua === (int) $dm['id']): ?>
                <!-- Dòng đang sửa: hiện ô nhập -->
                <form method="post" class="d-flex gap-2">
                    <input type="hidden" name="hanh_dong" value="sua">
                    <input type="hidden" name="id" value="<?= $dm['id'] ?>">
                    <input type="text" name="ten" class="form-control form-control-sm" value="<?= e($dm['ten']) ?>" required autofocus>
                    <button class="btn btn-sm btn-primary">Lưu</button>
                    <a href="?loai=<?= $loai ?>" class="btn btn-sm btn-light">Huỷ</a>
                </form>
            <?php else: ?>
                <div class="d-flex align-items-center gap-3">
                    <span class="icon-circle icon-sm <?= $loai === 'thu' ? 'text-thu' : 'text-chi' ?>">
                        <i class="bi <?= $loai === 'thu' ? 'bi-arrow-down-left' : 'bi-arrow-up-right' ?>"></i>
                    </span>
                    <div class="flex-grow-1">
                        <div><?= e($dm['ten']) ?></div>
                        <div class="small text-secondary"><?= $dm['so_giao_dich'] ?> giao dịch</div>
                    </div>
                    <a href="?loai=<?= $loai ?>&sua=<?= $dm['id'] ?>" class="btn btn-sm btn-light" title="Sửa"><i class="bi bi-pencil"></i></a>
                    <form method="post" onsubmit="return confirm('Xoá danh mục này?');">
                        <input type="hidden" name="hanh_dong" value="xoa">
                        <input type="hidden" name="id" value="<?= $dm['id'] ?>">
                        <button class="btn btn-sm btn-light text-danger" title="Xoá"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if (empty($danh_sach)): ?>
        <div class="list-group-item text-secondary py-4 text-center">Chưa có danh mục nào.</div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
