# Track Money – Website quản lý tài chính cá nhân

Đề tài Project 1 (học kỳ 2026.1): website mô phỏng [Track Money Online](https://trackmoneyonline.com/), giúp ghi thu chi nhanh và luôn biết mình đang có bao nhiêu tiền.

**Công nghệ:** PHP thuần, MySQL, XAMPP, Bootstrap 5, Chart.js.

## Cách chạy trên máy (XAMPP)

1. Cài [XAMPP](https://www.apachefriends.org/), mở **XAMPP Control Panel**, bấm **Start** ở hai dòng **Apache** và **MySQL**.
2. Chép cả thư mục `Track-Money` vào `C:\xampp\htdocs\` (Windows) hoặc `/Applications/XAMPP/htdocs/` (macOS).
3. Mở trình duyệt vào `http://localhost/phpmyadmin`, chọn tab **Nhập** (Import), chọn file `database/track_money.sql`, bấm **Thực hiện** (Go).
   File này tự tạo database `track_money`, các bảng và dữ liệu mẫu.
4. Mở `http://localhost/Track-Money/` để xem website.

Tài khoản demo (dùng từ Bước 2): `demo@trackmoney.vn` / `123456`.

Nếu báo lỗi "Không kết nối được cơ sở dữ liệu": kiểm tra MySQL đã Start chưa và đã import file SQL chưa. Nếu MySQL của bạn có mật khẩu, sửa `DB_PASS` trong `config.php`.

## Cấu trúc thư mục

```
Track-Money/
├── config.php              Kết nối CSDL, bật session (trang nào cũng gọi file này)
├── index.php               Trang tổng quan
├── includes/
│   ├── functions.php       Hàm dùng chung: e(), format_tien(), lay_danh_sach_vi()
│   ├── header.php          Phần đầu trang + thanh trên cùng
│   └── footer.php          Thanh điều hướng dưới đáy + nút "+"
├── assets/
│   ├── css/style.css       Giao diện riêng (ưu tiên điện thoại)
│   └── vendor/             Bootstrap và Bootstrap Icons tải sẵn (chạy được khi không có mạng)
└── database/
    └── track_money.sql     Tạo CSDL, bảng và dữ liệu mẫu
```

## Tiến độ

- [x] **Bước 1 – Nền móng:** cấu trúc thư mục, CSDL, khung giao diện, trang tổng quan hiển thị số dư từng ví.
- [ ] **Bước 2 – Tài khoản, ví, danh mục:** đăng ký, đăng nhập, đăng xuất, đổi mật khẩu; thêm, sửa, xoá ví và danh mục.
- [ ] **Bước 3 – Giao dịch và tổng quan:** thêm, sửa, xoá, lọc, tìm kiếm giao dịch; thu chi tháng; biểu đồ Chart.js.
- [ ] **Bước 4 – Giai đoạn 2:** khoản nợ, khoản định kỳ.

## Giải thích Bước 1 (để trình bày khi bảo vệ)

**1. Một trang PHP chạy như thế nào?**
Mỗi trang (ví dụ `index.php`) làm 3 việc theo thứ tự: gọi `config.php` để kết nối CSDL → chạy câu SQL lấy dữ liệu → in ra HTML. Phần đầu và cuối trang giống nhau ở mọi trang nên được tách ra `header.php` và `footer.php`, trang nào cũng `require` lại, không phải viết lặp.

**2. Vì sao không lưu số dư ví?**
Bảng `wallets` chỉ lưu `so_du_ban_dau`. Số dư hiện tại được tính mỗi lần hiển thị bằng một câu SQL (hàm `lay_danh_sach_vi()` trong `includes/functions.php`):

```sql
số dư = so_du_ban_dau + SUM(thu) - SUM(chi)
```

Câu SQL nối (JOIN) ví với giao dịch và danh mục. Danh mục có `loai = 'thu'` thì cộng, `'chi'` thì trừ. `LEFT JOIN` + `COALESCE(..., 0)` để ví chưa có giao dịch nào vẫn hiện số dư ban đầu. Nhờ vậy khi sửa hay xoá giao dịch, số dư tự đúng mà không cần viết thêm code cập nhật.

Kiểm tra với dữ liệu mẫu: ví Tiền mặt = 500.000 − 35.000 − 45.000 − 30.000 − 40.000 = **350.000 ₫**, đúng với số trang web hiển thị.

**3. Thu hay chi do danh mục quyết định.**
Bảng `transactions` không có cột `loai`. Mỗi giao dịch thuộc một danh mục, và danh mục đã ghi là thu hay chi. Như vậy không bao giờ có chuyện giao dịch ghi "thu" mà danh mục lại là "Ăn uống".

**4. Bảo mật cơ bản đã áp dụng.**
- Mật khẩu lưu dạng mã hoá bằng `password_hash()` (cột `mat_khau`), không lưu mật khẩu gốc.
- `email` đặt `UNIQUE` để không có hai tài khoản trùng email.
- Câu SQL dùng *prepared statement* (dấu `?`) để chống SQL Injection.
- Dữ liệu in ra HTML đi qua hàm `e()` (`htmlspecialchars`) để chống XSS.

**5. Giao diện ưu tiên điện thoại.**
Nội dung nằm trong một cột rộng tối đa 480px, có thanh điều hướng dưới đáy và nút tròn "+" giống app Track Money. Trên máy tính, cột này nằm giữa màn hình.
