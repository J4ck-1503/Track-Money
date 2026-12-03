# Track Money – Website quản lý tài chính cá nhân

Đề tài Project 1 (học kỳ 2026.1): website mô phỏng [Track Money Online](https://trackmoneyonline.com/), giúp ghi thu chi nhanh và luôn biết mình đang có bao nhiêu tiền.

**Công nghệ:** PHP thuần, MySQL, XAMPP, Bootstrap 5, Chart.js.

## Cách chạy trên máy (XAMPP)

1. Cài [XAMPP](https://www.apachefriends.org/), mở **XAMPP Control Panel**, bấm **Start** ở hai dòng **Apache** và **MySQL**.
2. Chép cả thư mục `Track-Money` vào `C:\xampp\htdocs\` (Windows) hoặc `/Applications/XAMPP/htdocs/` (macOS).
3. Mở trình duyệt vào `http://localhost/phpmyadmin`, chọn tab **Nhập** (Import), chọn file `database/track_money.sql`, bấm **Thực hiện** (Go).
   File này tự tạo database `track_money`, các bảng và dữ liệu mẫu.
4. Mở `http://localhost/Track-Money/` để xem website.

Tài khoản demo: `demo@trackmoney.vn` / `123456`. Hoặc bấm **Đăng ký** để tạo tài khoản mới.

Nếu báo lỗi "Không kết nối được cơ sở dữ liệu": kiểm tra MySQL đã Start chưa và đã import file SQL chưa. Nếu MySQL của bạn có mật khẩu, sửa `DB_PASS` trong `config.php`.

## Cấu trúc thư mục

```
Track-Money/
├── config.php              Kết nối CSDL, bật session (trang nào cũng gọi file này)
├── index.php               Trang tổng quan
├── login.php               Đăng nhập
├── register.php            Đăng ký (tự tạo danh mục mặc định + ví Tiền mặt)
├── logout.php              Đăng xuất
├── account.php             Thông tin tài khoản, đổi mật khẩu
├── wallets.php             Danh sách ví, xoá ví
├── wallet_form.php         Thêm / sửa ví
├── categories.php          Danh mục thu/chi: xem, thêm, đổi tên, xoá
├── transactions.php        Lịch sử giao dịch: lọc theo ngày, ví, danh mục; tìm kiếm; xoá
├── transaction_form.php    Thêm / sửa giao dịch
├── debts.php               Khoản nợ: đi vay, cho vay, đánh dấu đã trả, xoá
├── debt_form.php           Thêm / sửa khoản nợ
├── recurring.php           Khoản định kỳ: sắp đến hạn, "Đã trả kỳ này", xoá
├── recurring_form.php      Thêm / sửa khoản định kỳ
├── more.php                Trang "Thêm": Khoản định kỳ, Danh mục, Tài khoản
├── includes/
│   ├── functions.php       Hàm dùng chung: e(), format_tien(), lay_nhieu(), lay_mot(), bat_buoc_dang_nhap()...
│   ├── header.php          Phần đầu trang + thanh trên cùng
│   └── footer.php          Thanh điều hướng dưới đáy + nút "+"
├── assets/
│   ├── css/style.css       Giao diện riêng (ưu tiên điện thoại)
│   └── vendor/             Bootstrap, Bootstrap Icons, Chart.js tải sẵn (chạy được khi không có mạng)
└── database/
    └── track_money.sql     Tạo CSDL, bảng và dữ liệu mẫu
```

## Tiến độ

- [x] **Bước 1 – Nền móng:** cấu trúc thư mục, CSDL, khung giao diện, trang tổng quan hiển thị số dư từng ví.
- [x] **Bước 2 – Tài khoản, ví, danh mục:** đăng ký, đăng nhập, đăng xuất, đổi mật khẩu; thêm, sửa, xoá ví và danh mục.
- [x] **Bước 3 – Giao dịch và tổng quan:** thêm, sửa, xoá, lọc, tìm kiếm giao dịch; thu chi tháng; biểu đồ Chart.js.
- [x] **Bước 4 – Giai đoạn 2:** khoản nợ, khoản định kỳ.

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

## Giải thích Bước 2

**1. Đăng ký và đăng nhập hoạt động thế nào?**
- *Đăng ký* (`register.php`): kiểm tra dữ liệu (email hợp lệ, mật khẩu ≥ 6 ký tự, nhập lại khớp, email chưa ai dùng) → mã hoá mật khẩu bằng `password_hash()` → lưu vào `users` → tự tạo 10 danh mục mặc định và 1 ví "Tiền mặt" (hàm `tao_du_lieu_mac_dinh()`) → đăng nhập luôn.
- *Đăng nhập* (`login.php`): tìm người dùng theo email → so mật khẩu bằng `password_verify()` → đúng thì lưu `user_id` vào `$_SESSION`. Session là "trí nhớ" của server: các trang sau đọc `$_SESSION['user_id']` để biết ai đang dùng.
- Sai email hay sai mật khẩu đều báo chung "Email hoặc mật khẩu không đúng" để kẻ xấu không dò được email nào đã đăng ký.
- *Đăng xuất* (`logout.php`): xoá session.

**2. Bảo vệ trang.**
Mọi trang cần đăng nhập đều gọi `bat_buoc_dang_nhap()` ở đầu. Chưa đăng nhập thì bị chuyển về `login.php`.

**3. Mỗi người chỉ thấy dữ liệu của mình.**
Mọi câu SQL đọc, sửa, xoá ví và danh mục đều có thêm điều kiện `AND user_id = ?`. Dù ai đó tự gõ `wallet_form.php?id=2` để mở ví người khác, câu SQL cũng không tìm thấy gì.

**4. Một mẫu chung cho thêm / sửa / xoá (CRUD).**
- *Thêm và sửa dùng chung một form* (`wallet_form.php`): có `?id=` trên đường dẫn là sửa (`UPDATE`), không có là thêm (`INSERT`).
- *Xoá* dùng form `POST` (không dùng link) và hỏi xác nhận trước khi xoá.
- Xoá ví thì giao dịch của ví bị xoá theo (`ON DELETE CASCADE`). Danh mục đang có giao dịch thì không cho xoá, để không mất dữ liệu.
- Sau khi lưu, trang chuyển hướng (`chuyen_trang()`) và hiện thông báo ngắn ("Đã thêm ví") bằng `dat_thong_bao()`. Chuyển hướng giúp bấm F5 không bị gửi form lần nữa.

**5. Hàm truy vấn dùng chung.**
`lay_nhieu()`, `lay_mot()`, `chay_sql()` gói gọn 4 dòng prepared statement thành 1 dòng, nên code ở các trang ngắn và dễ đọc.

## Giải thích Bước 3

**1. Ghi giao dịch** (`transaction_form.php`)
Chọn tab Khoản chi / Khoản thu → nhập số tiền → bấm chọn danh mục → chọn ví, ngày (mặc định hôm nay) → Lưu. Danh mục chỉ hiện đúng loại đang chọn, nên không thể ghi nhầm "Lương" thành khoản chi. Trước khi lưu, code kiểm tra số tiền > 0, ngày hợp lệ, và ví, danh mục phải là của chính người dùng. Thêm và sửa dùng chung một form, giống trang ví ở Bước 2.

**2. Lọc và tìm kiếm** (`transactions.php`)
Bộ lọc gửi bằng `GET` (hiện trên thanh địa chỉ), nên có thể lưu hoặc gửi link kết quả lọc. Câu SQL được ghép dần: mỗi bộ lọc người dùng chọn thì thêm một đoạn `AND ...` và một tham số `?`. Tìm kiếm dùng `LIKE '%từ khoá%'` trên ghi chú và tên danh mục. Kết quả được nhóm theo ngày và có tổng thu, chi, chênh lệch.

**3. Báo cáo trên trang tổng quan** (`index.php`)
- *Thu, chi trong tháng:* một câu SQL dùng `SUM(CASE WHEN c.loai = 'thu' THEN ... END)` để cộng riêng thu và chi.
- *Chi theo danh mục:* `GROUP BY` danh mục, vẽ biểu đồ tròn.
- *Thu và chi 6 tháng:* `GROUP BY DATE_FORMAT(ngay, '%Y-%m')`, vẽ biểu đồ cột. Tháng không có giao dịch thì PHP tự điền 0.
- Nút ‹ › để xem tháng trước, tháng sau (`?thang=2026-11`).

**4. Đưa dữ liệu từ PHP sang biểu đồ.**
PHP tính số liệu, rồi in ra JavaScript bằng `json_encode()`. Chart.js đọc các mảng đó và vẽ biểu đồ. Chart.js được tải sẵn trong `assets/vendor/chartjs`.

**5. Số dư luôn đúng.**
Thêm, sửa hay xoá giao dịch đều không phải cập nhật số dư, vì số dư được tính lại bằng SQL mỗi lần hiển thị (xem Bước 1).

## Giải thích Bước 4 (Giai đoạn 2)

**1. Hai bảng mới** (cuối file `database/track_money.sql`)
- `debts`: khoản nợ, cột `loai` là `'vay'` (mình phải trả) hoặc `'cho_vay'` (mình sẽ thu), cột `da_tra` = 1 khi đã xong.
- `recurring`: khoản định kỳ, có `chu_ky` (tuần / tháng / năm) và `ngay_den_han` là lần trả tiếp theo. So với slide, bảng này có thêm cột `category_id` để biết khi trả thì ghi vào danh mục chi nào.

**2. Khoản nợ** (`debts.php`)
Ba tab: Đi vay, Cho vay, Đã xong. Trên cùng là tổng *còn phải trả* và *còn phải thu*, tính bằng `SUM(CASE WHEN ...)` giống trang tổng quan. Nút "Đã trả" / "Đã thu" chỉ đổi `da_tra` bằng `UPDATE debts SET da_tra = 1 - da_tra` (bấm lại thì đổi ngược). Khoản nợ chỉ để theo dõi, không làm thay đổi số dư ví.

**3. Khoản định kỳ** (`recurring.php`)
- Sắp xếp theo hạn gần nhất. Nhãn màu: đỏ "Quá hạn", vàng "Còn n ngày" (trong 7 ngày), xám là ngày đến hạn.
- Nút **"Đã trả kỳ này"** làm 2 việc: ghi một giao dịch chi (ví, danh mục, số tiền của khoản đó, ngày hôm nay), rồi lùi `ngay_den_han` thêm một chu kỳ (hàm `cong_chu_ky()`). Vì vậy số dư ví và báo cáo tự cập nhật.

**4. Nhắc sắp đến hạn**
Trang tổng quan có khung "Sắp đến hạn" lấy các khoản có `ngay_den_han <= CURDATE() + 7 ngày` (gồm cả khoản đã quá hạn), và hai ô tổng nợ.

**5. Thanh điều hướng**
Thanh dưới có 5 mục: Tổng quan, Giao dịch, Ví, Khoản nợ, Thêm. Trang "Thêm" chứa Khoản định kỳ, Danh mục và Tài khoản.
