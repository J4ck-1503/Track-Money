<?php
// =====================================================================
//  functions.php - Các hàm nhỏ dùng ở nhiều trang
// =====================================================================

// Chống lỗi bảo mật XSS: luôn dùng e() khi in dữ liệu người dùng nhập ra HTML
function e($chuoi)
{
    return htmlspecialchars((string) $chuoi, ENT_QUOTES, 'UTF-8');
}

// Định dạng tiền Việt: 1500000 -> "1.500.000 ₫"
function format_tien($so)
{
    return number_format((float) $so, 0, ',', '.') . ' ₫';
}

// Lấy id người dùng đang đăng nhập.
// Bước 1 chưa có đăng nhập nên tạm dùng tài khoản demo (id = 1).
// Bước 2 sẽ thay bằng: bắt buộc đăng nhập, lấy id từ $_SESSION.
function user_id_hien_tai()
{
    return $_SESSION['user_id'] ?? 1;
}

// Lấy danh sách ví kèm SỐ DƯ HIỆN TẠI của một người dùng.
// Số dư không lưu trong bảng mà tính bằng 1 câu SQL:
//   số dư = số dư ban đầu + tổng các khoản thu - tổng các khoản chi
// Danh mục (categories.loai) cho biết giao dịch là 'thu' hay 'chi'.
function lay_danh_sach_vi($conn, $user_id)
{
    $sql = "SELECT w.id, w.ten_vi, w.loai_vi, w.so_du_ban_dau,
                   w.so_du_ban_dau + COALESCE(SUM(
                       CASE WHEN c.loai = 'thu' THEN t.so_tien ELSE -t.so_tien END
                   ), 0) AS so_du
            FROM wallets w
            LEFT JOIN transactions t ON t.wallet_id = w.id
            LEFT JOIN categories  c ON c.id = t.category_id
            WHERE w.user_id = ?
            GROUP BY w.id, w.ten_vi, w.loai_vi, w.so_du_ban_dau
            ORDER BY w.id";

    // Dùng "prepared statement" (dấu ?) để chống lỗi bảo mật SQL Injection
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $ket_qua = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_all($ket_qua, MYSQLI_ASSOC);
}
