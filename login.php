<?php
// =====================================================================
//  login.php - Đăng nhập
//  Luồng: tìm user theo email -> so mật khẩu bằng password_verify()
//         -> đúng thì lưu user_id vào session -> về trang Giao dịch
// =====================================================================
require 'config.php';

// Đã đăng nhập rồi thì vào thẳng trang Giao dịch
if (user_id_hien_tai() !== null) {
    chuyen_trang('transactions.php');
}

$loi = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $mat_khau = $_POST['mat_khau'] ?? '';

    $user = lay_mot($conn, "SELECT id, ho_ten, mat_khau FROM users WHERE email = ?", 's', [$email]);

    // password_verify() so mật khẩu gõ vào với chuỗi đã mã hoá trong CSDL
    if ($user && password_verify($mat_khau, $user['mat_khau'])) {
        session_regenerate_id(true);          // tạo mã phiên mới cho an toàn
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['ho_ten']  = $user['ho_ten'];
        chuyen_trang('transactions.php');
    }

    // Không nói rõ sai email hay sai mật khẩu, để kẻ xấu khó đoán
    $loi = 'Email hoặc mật khẩu không đúng.';
}

$tieu_de = 'Đăng nhập';
$an_menu = true;
require 'includes/header.php';
?>

<div class="auth-box">
    <div class="text-center mb-4">
        <span class="icon-circle icon-lg mb-3"><i class="bi bi-wallet2"></i></span>
        <h1 class="h4 fw-bold mb-1">Đăng nhập</h1>
        <p class="text-secondary mb-0">Luôn biết mình đang có bao nhiêu tiền.</p>
    </div>

    <?php if ($loi): ?>
        <div class="alert alert-danger py-2"><?= e($loi) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label">Mật khẩu</label>
            <input type="password" name="mat_khau" class="form-control" required>
        </div>
        <button class="btn btn-primary w-100 py-2">Đăng nhập</button>
    </form>

    <p class="text-center mt-4 mb-1">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
    <p class="text-center small text-secondary">Tài khoản demo: demo@trackmoney.vn / 123456</p>
</div>

<?php require 'includes/footer.php'; ?>
