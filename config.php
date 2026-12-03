<?php
// =====================================================================
//  config.php - Kết nối cơ sở dữ liệu + bật session
//  Mọi trang đều gọi file này ở dòng đầu tiên: require 'config.php';
// =====================================================================

// Thông tin kết nối MySQL. Mặc định của XAMPP: user "root", không có mật khẩu.
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'track_money');

// Kết nối tới MySQL bằng mysqli
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die('Không kết nối được cơ sở dữ liệu: ' . mysqli_connect_error()
        . '<br>Hãy kiểm tra: đã bật MySQL trong XAMPP chưa, đã import file database/track_money.sql chưa.');
}

// Dùng utf8mb4 để lưu và hiển thị tiếng Việt có dấu đúng
mysqli_set_charset($conn, 'utf8mb4');

// Session dùng để "nhớ" người đang đăng nhập (làm ở Bước 2)
session_start();

// Các hàm dùng chung
require __DIR__ . '/includes/functions.php';
