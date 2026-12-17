-- Cửa hàng đồng hồ • MySQL / MariaDB
-- Cài mới bằng cách nhập tệp này. Chuyển dữ liệu cũ theo hướng dẫn trong README.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS cua_hang_dong_ho
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cua_hang_dong_ho;

CREATE TABLE IF NOT EXISTS tai_khoan (
    ma_tai_khoan INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ho_ten VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    so_dien_thoai VARCHAR(30) NULL,
    dia_chi VARCHAR(500) NULL,
    mat_khau_bam VARCHAR(255) NOT NULL,
    vai_tro ENUM('admin', 'staff', 'customer') NOT NULL DEFAULT 'customer',
    dang_hoat_dong TINYINT(1) NOT NULL DEFAULT 1,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS san_pham (
    ma_san_pham INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ten_san_pham VARCHAR(180) NOT NULL,
    thuong_hieu VARCHAR(100) NOT NULL,
    danh_muc ENUM('nam', 'nu', 'unisex') NOT NULL DEFAULT 'unisex',
    gia_ban DECIMAL(12,2) NOT NULL CHECK (gia_ban > 0),
    so_luong_ton INT UNSIGNED NOT NULL DEFAULT 0,
    mo_ta TEXT NULL,
    hinh_anh VARCHAR(500) NULL,
    dang_hien_thi TINYINT(1) NOT NULL DEFAULT 1,
    ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_hien_thi_ngay (dang_hien_thi, ngay_tao),
    INDEX idx_thuong_hieu (thuong_hieu),
    INDEX idx_danh_muc (danh_muc, dang_hien_thi, ngay_tao)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS don_hang (
    ma_don_hang INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_tai_khoan INT UNSIGNED NOT NULL,
    ten_nguoi_nhan VARCHAR(120) NOT NULL,
    so_dien_thoai VARCHAR(30) NOT NULL,
    dia_chi_giao_hang VARCHAR(500) NOT NULL,
    ghi_chu TEXT NULL,
    tong_tien DECIMAL(16,2) NOT NULL CHECK (tong_tien >= 0),
    trang_thai ENUM('pending', 'confirmed', 'shipping', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    ngay_dat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ngay_cap_nhat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_lich_su (ma_tai_khoan, ngay_dat),
    CONSTRAINT fk_don_tai_khoan FOREIGN KEY (ma_tai_khoan) REFERENCES tai_khoan(ma_tai_khoan),
    INDEX idx_trang_thai_ngay (trang_thai, ngay_dat)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chi_tiet_don_hang (
    ma_chi_tiet INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ma_don_hang INT UNSIGNED NOT NULL,
    ma_san_pham INT UNSIGNED NULL,
    ten_san_pham VARCHAR(180) NOT NULL,
    don_gia DECIMAL(12,2) NOT NULL CHECK (don_gia > 0),
    so_luong INT UNSIGNED NOT NULL CHECK (so_luong > 0),
    CONSTRAINT fk_chi_tiet_don FOREIGN KEY (ma_don_hang) REFERENCES don_hang(ma_don_hang) ON DELETE CASCADE,
    CONSTRAINT fk_chi_tiet_san_pham FOREIGN KEY (ma_san_pham) REFERENCES san_pham(ma_san_pham) ON DELETE SET NULL,
    INDEX idx_chi_tiet_don (ma_don_hang)
) ENGINE=InnoDB;

-- Các view một bảng cho phép PHP đọc, thêm và cập nhật trực tiếp.
-- Không nhân đôi dữ liệu. Quyền truy cập theo tài khoản đang kết nối.
CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW users AS
SELECT
    ma_tai_khoan AS id,
    ho_ten AS name,
    email,
    so_dien_thoai AS phone,
    dia_chi AS address,
    mat_khau_bam AS password,
    vai_tro AS role,
    dang_hoat_dong AS is_active,
    ngay_tao AS created_at
FROM tai_khoan;

CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW products AS
SELECT
    ma_san_pham AS id,
    ten_san_pham AS name,
    thuong_hieu AS brand,
    danh_muc AS category,
    gia_ban AS price,
    so_luong_ton AS stock,
    mo_ta AS description,
    hinh_anh AS image,
    dang_hien_thi AS is_active,
    ngay_tao AS created_at,
    ngay_cap_nhat AS updated_at
FROM san_pham;

CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW orders AS
SELECT
    ma_don_hang AS id,
    ma_tai_khoan AS user_id,
    ten_nguoi_nhan AS customer_name,
    so_dien_thoai AS phone,
    dia_chi_giao_hang AS address,
    ghi_chu AS note,
    tong_tien AS total,
    trang_thai AS status,
    ngay_dat AS created_at,
    ngay_cap_nhat AS updated_at
FROM don_hang;

CREATE OR REPLACE ALGORITHM=MERGE SQL SECURITY INVOKER VIEW order_items AS
SELECT
    ma_chi_tiet AS id,
    ma_don_hang AS order_id,
    ma_san_pham AS product_id,
    ten_san_pham AS product_name,
    don_gia AS price,
    so_luong AS quantity
FROM chi_tiet_don_hang;

-- Chỉ tạo dữ liệu mẫu khi cả bốn bảng trống và chưa chọn chế độ chuyển dữ liệu.
SET @nap_mau = COALESCE(@bo_qua_mau, 0) = 0
    AND NOT EXISTS (SELECT 1 FROM tai_khoan)
    AND NOT EXISTS (SELECT 1 FROM san_pham)
    AND NOT EXISTS (SELECT 1 FROM don_hang)
    AND NOT EXISTS (SELECT 1 FROM chi_tiet_don_hang);
SET @bo_qua_mau = NULL;
START TRANSACTION;

-- ============================================================
-- TÀI KHOẢN MẪU (password cho cả 3 là: password)
-- bcrypt hash của "password"
-- ============================================================

-- Admin: admin@thoigian.vn / password
INSERT INTO tai_khoan (ho_ten, email, so_dien_thoai, dia_chi, mat_khau_bam, vai_tro, dang_hoat_dong)
SELECT 'Quản Trị', 'admin@thoigian.vn',
       '0901 234 567', '123 Lê Lợi, Quận 1, TP.HCM',
       '$2y$10$QjpaOR4uFgCdJtg9dWDDfOKGUXxrA3G30b6Xv/mRV.IZ8sBbFj50i',
       'admin', 1
WHERE @nap_mau;

-- Staff: staff@thoigian.vn / password
INSERT INTO tai_khoan (ho_ten, email, so_dien_thoai, dia_chi, mat_khau_bam, vai_tro, dang_hoat_dong)
SELECT 'Nhân Viên', 'staff@thoigian.vn',
       '0912 345 678', '456 Nguyễn Huệ, Quận 1, TP.HCM',
       '$2y$10$8QNAoZxP.1Prp.fQd9CYUOwndZf2.6gHepE5/vL8O33MypKleOO16',
       'staff', 1
WHERE @nap_mau;

-- Customer: khach@example.com / password
INSERT INTO tai_khoan (ho_ten, email, so_dien_thoai, dia_chi, mat_khau_bam, vai_tro, dang_hoat_dong)
SELECT 'Khách Hàng', 'khach@example.com',
       '0923 456 789', '789 Trần Hưng Đạo, Quận 5, TP.HCM',
       '$2y$10$.gp04zrJSGhPmH6/pTy3ieipNtV1xebUvZNkoIeeqMlulKpbRwMe6',
       'customer', 1
WHERE @nap_mau;

-- ============================================================
-- SẢN PHẨM MẪU (12 đồng hồ với ảnh minh họa)
-- ============================================================

-- Đồng hồ Nam
INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Seiko Presage SPB143J1', 'Seiko', 'nam', 8990000, 5,
'Đồng hồ cơ Seiko Presage với mặt số men trắng tinh tế, chống nước 100m. Bộ máy tự động 6R35 với dự trữ cót 70 giờ. Dây thép không gỉ cao cấp, đường kính 40.5mm. Phù hợp cả công sở lẫn dịp đặc biệt.',
'https://images.unsplash.com/photo-1587836374828-4dbafa94cf0e?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Orient Bambino FAC0000AB0', 'Orient', 'nam', 4290000, 8,
'Đồng hồ cơ Orient Bambino với thiết kế vintage thanh lịch, mặt số đen sang trọng. Bộ máy F6724 tự lên cót, chống nước 30m. Dây da thật màu nâu, đường kính 40.5mm. Lý tưởng cho phong cách công sở.',
'https://images.unsplash.com/photo-1524592094714-0f0654e20314?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Casio Edifice EFR-S107D', 'Casio', 'nam', 3590000, 12,
'Đồng hồ thể thao Casio Edifice với chronograph và chỉ báo ngày tháng. Chống nước 100m, kính khoáng chống trầy. Dây thép không gỉ, đường kính 44mm. Thiết kế khỏe khoắn cho nhịp sống năng động.',
'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Tissot T-Classic PR100', 'Tissot', 'nam', 9800000, 4,
'Đồng hồ Thụy Sĩ Tissot T-Classic với mặt số trắng tinh tế và kim vàng. Chống nước 100m, kính sapphire không trầy. Bộ máy ETA quartz chính xác cao. Dây thép không gỉ, đường kính 40mm.',
'https://images.unsplash.com/photo-1612817288484-6f916006741a?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Citizen Eco-Drive BM7355', 'Citizen', 'nam', 5490000, 7,
'Đồng hồ năng lượng mặt trời Citizen Eco-Drive, không cần thay pin suốt đời. Chống nước 100m, kính khoáng. Chỉ báo ngày và lịch. Dây thép bóng mờ kết hợp, đường kính 40mm. Bền bỉ, thân thiện môi trường.',
'https://images.unsplash.com/photo-1547996160-81dfa63595aa?w=600&q=80'
WHERE @nap_mau;

-- Đồng hồ Nữ
INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Seiko SUR659P1 Lady', 'Seiko', 'nu', 3290000, 10,
'Đồng hồ nữ Seiko với mặt số trắng ngọc trai lấp lánh, đính đá Swarovski. Dây thép không gỉ màu hồng vàng quyến rũ. Chống nước 50m, đường kính 28mm. Món quà hoàn hảo cho người phụ nữ tinh tế.',
'https://images.unsplash.com/photo-1508057198894-247b23fe5ade?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Fossil ES4341 Jacqueline', 'Fossil', 'nu', 2890000, 9,
'Đồng hồ Fossil Jacqueline với thiết kế tối giản nữ tính. Mặt số vàng hồng với chỉ số Roman. Dây da thật màu nâu kem sang trọng. Chống nước 30m, đường kính 36mm. Phong cách thời trang, đa dạng outfit.',
'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Michael Kors MK3747', 'Michael Kors', 'nu', 6490000, 6,
'Đồng hồ Michael Kors với mặt số đính đá lấp lánh, dây thép vàng hồng sang trọng. Thiết kế glamorous cho buổi tiệc và dạo phố. Chống nước 50m, kính khoáng, đường kính 38mm. Biểu tượng thời trang Mỹ.',
'https://images.unsplash.com/photo-1573243113456-b7e3e45bfe38?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Tissot T-Lady T050', 'Tissot', 'nu', 7990000, 3,
'Đồng hồ nữ Tissot Thụy Sĩ với kính sapphire chống trầy, mặt số trắng tinh khôi. Dây thép không gỉ cao cấp. Chống nước 50m, bộ máy quartz chính xác. Đường kính 29.5mm. Chuẩn mực của sự thanh lịch.',
'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&q=80'
WHERE @nap_mau;

-- Đồng hồ Unisex
INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Casio A168WA-1 Retro', 'Casio', 'unisex', 890000, 20,
'Đồng hồ Casio digital retro biểu tượng A168WA với màn hình LED đèn nền xanh. Dây và vỏ thép không gỉ, chống nước 30m. Chức năng giờ kép, báo thức, bấm giờ. Đường kính 36mm. Trend thời trang bất diệt.',
'https://images.unsplash.com/photo-1495704907664-81f74a7efd9b?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Daniel Wellington Classic 36mm', 'Daniel Wellington', 'unisex', 3790000, 11,
'Đồng hồ Daniel Wellington Classic với thiết kế Scandinavian tối giản. Mặt số trắng sạch với chỉ số vạch thanh. Dây NATO vải dệt thay được đa phong cách. Chống nước 30m, đường kính 36mm. Phong cách trẻ trung, năng động.',
'https://images.unsplash.com/photo-1434056886845-dac89ffe9b56?w=600&q=80'
WHERE @nap_mau;

INSERT INTO san_pham (ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh)
SELECT 'Swatch Irony Big Bold', 'Swatch', 'unisex', 2190000, 15,
'Đồng hồ Swatch Big Bold với thiết kế to bản nổi bật, màu sắc trẻ trung. Vỏ nhôm siêu nhẹ 47mm, kính Mineral. Chống nước 30m, dây silicone êm ái. Tinh thần Thụy Sĩ theo cách riêng. Phụ kiện thời trang đắc lực.',
'https://images.unsplash.com/photo-1619134778706-7015533a6150?w=600&q=80'
WHERE @nap_mau;

-- ============================================================
-- ĐƠN HÀNG MẪU cho tài khoản khách hàng
-- ============================================================

-- Lấy mã tài khoản của khách hàng mẫu
SET @ma_khach = (SELECT ma_tai_khoan FROM tai_khoan WHERE email = 'khach@example.com' LIMIT 1);

-- Lấy mã sản phẩm mẫu
SET @ma_sp_1 = (SELECT ma_san_pham FROM san_pham WHERE ten_san_pham = 'Seiko Presage SPB143J1' LIMIT 1);
SET @ma_sp_2 = (SELECT ma_san_pham FROM san_pham WHERE ten_san_pham = 'Daniel Wellington Classic 36mm' LIMIT 1);

-- Đơn hàng 1: đã hoàn thành
INSERT INTO don_hang (ma_tai_khoan, ten_nguoi_nhan, so_dien_thoai, dia_chi_giao_hang, tong_tien, trang_thai, ngay_dat)
SELECT @ma_khach, 'Lê Văn Khách', '0923 456 789', '789 Trần Hưng Đạo, Quận 5, TP.HCM', 8990000, 'completed', DATE_SUB(NOW(), INTERVAL 10 DAY)
WHERE @nap_mau;

SET @ma_don_1 = (SELECT ma_don_hang FROM don_hang WHERE ma_tai_khoan = @ma_khach AND tong_tien = 8990000 LIMIT 1);

INSERT INTO chi_tiet_don_hang (ma_don_hang, ma_san_pham, ten_san_pham, don_gia, so_luong)
SELECT @ma_don_1, @ma_sp_1, 'Seiko Presage SPB143J1', 8990000, 1
WHERE @nap_mau;

-- Đơn hàng 2: đang giao
INSERT INTO don_hang (ma_tai_khoan, ten_nguoi_nhan, so_dien_thoai, dia_chi_giao_hang, tong_tien, trang_thai, ngay_dat)
SELECT @ma_khach, 'Lê Văn Khách', '0923 456 789', '789 Trần Hưng Đạo, Quận 5, TP.HCM', 3790000, 'shipping', DATE_SUB(NOW(), INTERVAL 2 DAY)
WHERE @nap_mau;

SET @ma_don_2 = (SELECT ma_don_hang FROM don_hang WHERE ma_tai_khoan = @ma_khach AND tong_tien = 3790000 LIMIT 1);

INSERT INTO chi_tiet_don_hang (ma_don_hang, ma_san_pham, ten_san_pham, don_gia, so_luong)
SELECT @ma_don_2, @ma_sp_2, 'Daniel Wellington Classic 36mm', 3790000, 1
WHERE @nap_mau;

COMMIT;
