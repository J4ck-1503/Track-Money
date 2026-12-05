-- =====================================================================
--  TRACK MONEY - Cơ sở dữ liệu (Giai đoạn 1)
--  Cách dùng: mở phpMyAdmin > tab "Nhập" (Import) > chọn file này > Thực hiện.
--  File sẽ tự tạo database "track_money", 4 bảng và dữ liệu mẫu.
-- =====================================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS track_money;
CREATE DATABASE track_money CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE track_money;

-- ---------------------------------------------------------------------
-- 1. users: tài khoản người dùng
--    - email UNIQUE: không cho 2 tài khoản trùng email
--    - mat_khau lưu chuỗi đã mã hoá bằng password_hash() của PHP (dài ~60 ký tự)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    ho_ten    VARCHAR(100) NOT NULL,
    email     VARCHAR(150) NOT NULL UNIQUE,
    mat_khau  VARCHAR(255) NOT NULL,
    ngay_tao  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. wallets: ví tiền (tiền mặt, ngân hàng, ví điện tử...)
--    - KHÔNG có cột "số dư hiện tại". Số dư được TÍNH bằng SQL:
--      số dư = so_du_ban_dau + tổng thu - tổng chi
--    - Xoá người dùng thì xoá luôn ví của họ (ON DELETE CASCADE)
-- ---------------------------------------------------------------------
CREATE TABLE wallets (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    ten_vi         VARCHAR(100) NOT NULL,
    loai_vi        VARCHAR(30)  NOT NULL DEFAULT 'Tiền mặt',
    so_du_ban_dau  DECIMAL(15,0) NOT NULL DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. categories: danh mục thu / chi
--    - loai chỉ nhận 'thu' hoặc 'chi'. Danh mục quyết định giao dịch là thu hay chi.
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id  INT NOT NULL,
    ten      VARCHAR(100) NOT NULL,
    loai     ENUM('thu', 'chi') NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. transactions: từng khoản thu / chi
--    - Mỗi giao dịch thuộc 1 ví và 1 danh mục
--    - Xoá ví thì xoá luôn giao dịch của ví đó
--    - Không cho xoá danh mục đang có giao dịch (RESTRICT) để tránh mất dữ liệu
-- ---------------------------------------------------------------------
CREATE TABLE transactions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    wallet_id    INT NOT NULL,
    category_id  INT NOT NULL,
    so_tien      DECIMAL(15,0) NOT NULL,
    ngay         DATE NOT NULL,
    ghi_chu      VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (wallet_id)   REFERENCES wallets(id)    ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =====================================================================
--  DỮ LIỆU MẪU (để demo)
--  Tài khoản demo: email demo@trackmoney.vn  /  mật khẩu 123456
-- =====================================================================
INSERT INTO users (id, ho_ten, email, mat_khau) VALUES
(1, 'Người dùng Demo', 'demo@trackmoney.vn',
 '$2y$10$KlyCbMoYjlYO4wBpPCLOaulkFnAVc0wAgtS1xeUFYBHUKD0Rr8BCi');

INSERT INTO wallets (id, user_id, ten_vi, loai_vi, so_du_ban_dau) VALUES
(1, 1, 'Tiền mặt',      'Tiền mặt',    500000),
(2, 1, 'Vietcombank',   'Ngân hàng',   3000000),
(3, 1, 'MoMo',          'Ví điện tử',  200000);

INSERT INTO categories (id, user_id, ten, loai) VALUES
(1, 1, 'Lương',        'thu'),
(2, 1, 'Thưởng',       'thu'),
(3, 1, 'Thu khác',     'thu'),
(4, 1, 'Ăn uống',      'chi'),
(5, 1, 'Đi lại',       'chi'),
(6, 1, 'Mua sắm',      'chi'),
(7, 1, 'Học tập',      'chi'),
(8, 1, 'Giải trí',     'chi'),
(9, 1, 'Hoá đơn',      'chi'),
(10, 1, 'Chi khác',    'chi');

INSERT INTO transactions (wallet_id, category_id, so_tien, ngay, ghi_chu) VALUES
(2, 1, 6000000, '2026-12-01', 'Lương làm thêm tháng 11'),
(1, 4,   35000, '2026-12-01', 'Phở sáng'),
(3, 5,   25000, '2026-12-01', 'Grab đi học'),
(1, 4,   45000, '2026-12-02', 'Cơm trưa'),
(2, 9,  250000, '2026-12-02', 'Tiền điện'),
(3, 8,   80000, '2026-12-02', 'Xem phim'),
(1, 4,   30000, '2026-12-03', 'Cà phê'),
(2, 7,  150000, '2026-12-03', 'Mua giáo trình'),
(2, 6,  320000, '2026-11-25', 'Áo khoác'),
(1, 4,   40000, '2026-11-26', 'Bún chả'),
(2, 2,  500000, '2026-11-20', 'Thưởng học tập'),
-- Các tháng trước (để biểu đồ 6 tháng có dữ liệu)
(2, 1, 5500000, '2026-11-01', 'Lương làm thêm tháng 10'),
(2, 9,  230000, '2026-11-05', 'Tiền điện'),
(2, 4, 1450000, '2026-11-15', 'Ăn uống cả tháng'),
(2, 5,  320000, '2026-11-18', 'Grab'),
(2, 1, 5500000, '2026-10-01', 'Lương làm thêm tháng 9'),
(2, 4, 1600000, '2026-10-15', 'Ăn uống cả tháng'),
(2, 6,  900000, '2026-10-20', 'Giày'),
(2, 8,  250000, '2026-10-25', 'Ca nhạc'),
(2, 1, 5000000, '2026-09-01', 'Lương làm thêm tháng 8'),
(2, 4, 1500000, '2026-09-15', 'Ăn uống cả tháng'),
(2, 7, 1200000, '2026-09-05', 'Học phí khoá tiếng Anh'),
(2, 1, 5000000, '2026-08-01', 'Lương làm thêm tháng 7'),
(2, 4, 1700000, '2026-08-15', 'Ăn uống cả tháng'),
(2, 8,  600000, '2026-08-20', 'Du lịch'),
(2, 1, 4500000, '2026-07-01', 'Lương làm thêm tháng 6'),
(2, 4, 1400000, '2026-07-15', 'Ăn uống cả tháng'),
(2, 9,  280000, '2026-07-05', 'Tiền điện');
