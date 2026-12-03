<?php
// =====================================================================
//  account.php - Tài khoản: xem thông tin, đổi mật khẩu, đăng xuất
// =====================================================================
require 'config.php';
bat_buoc_dang_nhap();

$user_id = user_id_hien_tai();
$user = lay_mot($conn, "SELECT ho_ten, email, mat_khau FROM users WHERE id = ?", 'i', [$user_id]);
$loi = [];

// Xử lý form đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mat_khau_cu  = $_POST['mat_khau_cu'] ?? '';
    $mat_khau_moi = $_POST['mat_khau_moi'] ?? '';
    $nhap_lai     = $_POST['nhap_lai'] ?? '';

    if (!password_verify($mat_khau_cu, $user['mat_khau'])) {
        $loi[] = 'Mật khẩu hiện tại không đúng.';
    }
    if (strlen($mat_khau_moi) < 6) {
        $loi[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    }
    if ($mat_khau_moi !== $nhap_lai) {
        $loi[] = 'Hai lần nhập mật khẩu mới không giống nhau.';
    }

    if (empty($loi)) {
        chay_sql($conn, "UPDATE users SET mat_khau = ? WHERE id = ?",
            'si', [password_hash($mat_khau_moi, PASSWORD_DEFAULT), $user_id]);
        dat_thong_bao('Đã đổi mật khẩu.');
        chuyen_trang('account.php');
    }
}

$tieu_de = 'Tài khoản';
require 'includes/header.php';
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body d-flex align-items-center gap-3">
        <span class="icon-circle icon-lg"><i class="bi bi-person"></i></span>
        <div>
            <div class="fw-semibold"><?= e($user['ho_ten']) ?></div>
            <div class="small text-secondary"><?= e($user['email']) ?></div>
        </div>
    </div>
</div>

<h2 class="h6 text-secondary mb-2">Đổi mật khẩu</h2>
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <?php foreach ($loi as $l): ?>
            <div class="alert alert-danger py-2"><?= e($l) ?></div>
        <?php endforeach; ?>

        <form method="post">
            <div class="mb-3">
                <label class="form-label">Mật khẩu hiện tại</label>
                <input type="password" name="mat_khau_cu" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Mật khẩu mới</label>
                <input type="password" name="mat_khau_moi" class="form-control" minlength="6" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nhập lại mật khẩu mới</label>
                <input type="password" name="nhap_lai" class="form-control" minlength="6" required>
            </div>
            <button class="btn btn-primary w-100">Lưu mật khẩu mới</button>
        </form>
    </div>
</div>

<a href="logout.php" class="btn btn-outline-danger w-100"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a>

<?php require 'includes/footer.php'; ?>
