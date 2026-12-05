<?php
// =====================================================================
//  register.php - Đăng ký tài khoản
//  Luồng: hiện form -> người dùng bấm "Đăng ký" (gửi POST) -> kiểm tra dữ liệu
//         -> lưu vào bảng users (mật khẩu mã hoá) -> tạo dữ liệu mặc định -> đăng nhập luôn
// =====================================================================
require 'config.php';

$loi = [];                       // danh sách lỗi để hiện cho người dùng
$ho_ten = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ho_ten   = trim($_POST['ho_ten'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $mat_khau = $_POST['mat_khau'] ?? '';
    $nhap_lai = $_POST['nhap_lai'] ?? '';

    // 1. Kiểm tra dữ liệu nhập
    if ($ho_ten === '') {
        $loi[] = 'Vui lòng nhập họ tên.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loi[] = 'Email không hợp lệ.';
    }
    if (strlen($mat_khau) < 6) {
        $loi[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }
    if ($mat_khau !== $nhap_lai) {
        $loi[] = 'Hai lần nhập mật khẩu không giống nhau.';
    }

    // 2. Kiểm tra email đã có người dùng chưa
    if (empty($loi) && lay_mot($conn, "SELECT id FROM users WHERE email = ?", 's', [$email])) {
        $loi[] = 'Email này đã được đăng ký.';
    }

    // 3. Không có lỗi thì lưu tài khoản
    if (empty($loi)) {
        $ma_hoa = password_hash($mat_khau, PASSWORD_DEFAULT);   // mã hoá mật khẩu
        chay_sql($conn, "INSERT INTO users (ho_ten, email, mat_khau) VALUES (?, ?, ?)",
            'sss', [$ho_ten, $email, $ma_hoa]);
        $user_id = mysqli_insert_id($conn);                      // id vừa tạo

        tao_du_lieu_mac_dinh($conn, $user_id);                   // danh mục + ví mặc định

        // Đăng nhập luôn
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user_id;
        $_SESSION['ho_ten']  = $ho_ten;
        dat_thong_bao('Chào mừng ' . $ho_ten . '! Tài khoản đã được tạo.');
        chuyen_trang('transactions.php');
    }
}

$tieu_de = 'Đăng ký';
$an_menu = true;
require 'includes/header.php';
?>

<div class="auth-box">
    <h1 class="h4 fw-bold mb-1">Tạo tài khoản</h1>
    <p class="text-secondary mb-4">Bắt đầu ghi chép thu chi chỉ trong vài giây.</p>

    <?php foreach ($loi as $l): ?>
        <div class="alert alert-danger py-2"><?= e($l) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <div class="mb-3">
            <label class="form-label">Họ tên</label>
            <input type="text" name="ho_ten" class="form-control" value="<?= e($ho_ten) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Mật khẩu (ít nhất 6 ký tự)</label>
            <input type="password" name="mat_khau" class="form-control" minlength="6" required>
        </div>
        <div class="mb-4">
            <label class="form-label">Nhập lại mật khẩu</label>
            <input type="password" name="nhap_lai" class="form-control" minlength="6" required>
        </div>
        <button class="btn btn-primary w-100 py-2">Đăng ký</button>
    </form>

    <p class="text-center mt-4 mb-0">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</div>

<?php require 'includes/footer.php'; ?>
