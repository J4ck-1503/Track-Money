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

// Chuyển sang trang khác rồi dừng chạy code phía sau
function chuyen_trang($url)
{
    header('Location: ' . $url);
    exit;
}

// ---------------------------------------------------------------------
//  ĐĂNG NHẬP
// ---------------------------------------------------------------------

// Lấy id người dùng đang đăng nhập (lưu trong session lúc đăng nhập)
function user_id_hien_tai()
{
    return $_SESSION['user_id'] ?? null;
}

// Đặt ở đầu các trang cần đăng nhập. Chưa đăng nhập thì đưa về trang login.
function bat_buoc_dang_nhap()
{
    if (user_id_hien_tai() === null) {
        chuyen_trang('login.php');
    }
}

// ---------------------------------------------------------------------
//  THÔNG BÁO NGẮN (flash message)
//  Lưu 1 câu thông báo vào session, hiện ở trang kế tiếp rồi tự xoá.
//  Ví dụ: sau khi thêm ví xong, chuyển về danh sách ví và báo "Đã thêm ví".
// ---------------------------------------------------------------------
function dat_thong_bao($noi_dung, $loai = 'success')
{
    $_SESSION['thong_bao'] = ['noi_dung' => $noi_dung, 'loai' => $loai];
}

function hien_thong_bao()
{
    if (empty($_SESSION['thong_bao'])) {
        return;
    }
    $tb = $_SESSION['thong_bao'];
    unset($_SESSION['thong_bao']);
    echo '<div class="alert alert-' . e($tb['loai']) . ' py-2">' . e($tb['noi_dung']) . '</div>';
}

// ---------------------------------------------------------------------
//  TRUY VẤN DÙNG CHUNG
// ---------------------------------------------------------------------

// Chạy 1 câu SQL có dấu ? và trả về kết quả.
//   $kieu: chuỗi kiểu dữ liệu cho từng dấu ?, 'i' = số nguyên, 's' = chuỗi, 'd' = số thực
//   Ví dụ: chay_sql($conn, "SELECT * FROM wallets WHERE id = ? AND user_id = ?", 'ii', [$id, $user_id]);
// Dùng "prepared statement" để chống lỗi bảo mật SQL Injection.
function chay_sql($conn, $sql, $kieu = '', $tham_so = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($kieu !== '') {
        mysqli_stmt_bind_param($stmt, $kieu, ...$tham_so);
    }
    mysqli_stmt_execute($stmt);
    return $stmt;
}

// Lấy NHIỀU dòng (mảng các dòng)
function lay_nhieu($conn, $sql, $kieu = '', $tham_so = [])
{
    $stmt = chay_sql($conn, $sql, $kieu, $tham_so);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}

// Lấy MỘT dòng (hoặc null nếu không có)
function lay_mot($conn, $sql, $kieu = '', $tham_so = [])
{
    $stmt = chay_sql($conn, $sql, $kieu, $tham_so);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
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
                   ), 0) AS so_du,
                   COUNT(t.id) AS so_giao_dich
            FROM wallets w
            LEFT JOIN transactions t ON t.wallet_id = w.id
            LEFT JOIN categories  c ON c.id = t.category_id
            WHERE w.user_id = ?
            GROUP BY w.id, w.ten_vi, w.loai_vi, w.so_du_ban_dau
            ORDER BY w.id";

    return lay_nhieu($conn, $sql, 'i', [$user_id]);
}

// Các loại ví và biểu tượng tương ứng (dùng ở trang Ví và Tổng quan)
function cac_loai_vi()
{
    return [
        'Tiền mặt'     => 'bi-cash-stack',
        'Ngân hàng'    => 'bi-bank',
        'Ví điện tử'   => 'bi-phone',
        'Thẻ tín dụng' => 'bi-credit-card',
        'Khác'         => 'bi-wallet2',
    ];
}

// Khi đăng ký tài khoản mới: tự tạo sẵn danh mục mặc định và 1 ví "Tiền mặt"
// để người dùng ghi chép được ngay.
function tao_du_lieu_mac_dinh($conn, $user_id)
{
    $danh_muc = [
        ['Lương', 'thu'], ['Thưởng', 'thu'], ['Thu khác', 'thu'],
        ['Ăn uống', 'chi'], ['Đi lại', 'chi'], ['Mua sắm', 'chi'], ['Học tập', 'chi'],
        ['Giải trí', 'chi'], ['Hoá đơn', 'chi'], ['Chi khác', 'chi'],
    ];
    foreach ($danh_muc as $dm) {
        chay_sql($conn, "INSERT INTO categories (user_id, ten, loai) VALUES (?, ?, ?)",
            'iss', [$user_id, $dm[0], $dm[1]]);
    }

    chay_sql($conn, "INSERT INTO wallets (user_id, ten_vi, loai_vi, so_du_ban_dau) VALUES (?, 'Tiền mặt', 'Tiền mặt', 0)",
        'i', [$user_id]);
}

// Đọc số tiền người dùng gõ: "1.500.000" hoặc "1500000" -> 1500000
function doc_so_tien($chuoi)
{
    $chi_so = preg_replace('/[^0-9\-]/', '', (string) $chuoi);
    return $chi_so === '' || $chi_so === '-' ? null : (int) $chi_so;
}

// ---------------------------------------------------------------------
//  GIAI ĐOẠN 2: KHOẢN ĐỊNH KỲ
// ---------------------------------------------------------------------

// Tên hiển thị của từng chu kỳ
function cac_chu_ky()
{
    return ['tuan' => 'Hằng tuần', 'thang' => 'Hằng tháng', 'nam' => 'Hằng năm'];
}

// Cộng thêm 1 chu kỳ vào một ngày: '2026-12-05' + 'thang' -> '2027-01-05'
function cong_chu_ky($ngay, $chu_ky)
{
    $them = ['tuan' => '+1 week', 'thang' => '+1 month', 'nam' => '+1 year'];
    return date('Y-m-d', strtotime($ngay . ' ' . $them[$chu_ky]));
}

// Số ngày từ hôm nay tới một ngày (âm = đã quá hạn)
function so_ngay_con_lai($ngay)
{
    $hom_nay = new DateTime(date('Y-m-d'));
    $den     = new DateTime($ngay);
    return (int) $hom_nay->diff($den)->format('%r%a');
}

// Nhãn màu cho hạn: "Quá hạn 2 ngày", "Hôm nay", "Còn 3 ngày"
function nhan_han($ngay)
{
    $n = so_ngay_con_lai($ngay);
    if ($n < 0) {
        return '<span class="badge text-bg-danger">Quá hạn ' . (-$n) . ' ngày</span>';
    }
    if ($n === 0) {
        return '<span class="badge text-bg-warning">Hôm nay</span>';
    }
    if ($n <= 7) {
        return '<span class="badge text-bg-warning">Còn ' . $n . ' ngày</span>';
    }
    return '<span class="badge text-bg-light">' . date('d/m/Y', strtotime($ngay)) . '</span>';
}
