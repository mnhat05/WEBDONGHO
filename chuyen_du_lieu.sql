-- Chạy trong thư mục chứa database.sql bằng mysql --abort-source-on-error.
-- Dừng ghi đơn hàng trong lúc sao chép. Chỉ dùng cho CSDL đích mới, trống.
SET @bo_qua_mau = 1;
SOURCE database.sql;
START TRANSACTION WITH CONSISTENT SNAPSHOT;
SET @dich_trong = NOT EXISTS (SELECT 1 FROM tai_khoan)
    AND NOT EXISTS (SELECT 1 FROM san_pham)
    AND NOT EXISTS (SELECT 1 FROM don_hang)
    AND NOT EXISTS (SELECT 1 FROM chi_tiet_don_hang);

INSERT INTO tai_khoan (ma_tai_khoan, ho_ten, email, so_dien_thoai, dia_chi, mat_khau_bam, vai_tro, dang_hoat_dong, ngay_tao)
SELECT id, name, email, phone, address, password, role, is_active, created_at
FROM watch_store.users
WHERE @dich_trong;

INSERT INTO san_pham (ma_san_pham, ten_san_pham, thuong_hieu, danh_muc, gia_ban, so_luong_ton, mo_ta, hinh_anh, dang_hien_thi, ngay_tao, ngay_cap_nhat)
SELECT id, name, brand, category, price, stock, description, image, is_active, created_at, updated_at
FROM watch_store.products
WHERE @dich_trong;

INSERT INTO don_hang (ma_don_hang, ma_tai_khoan, ten_nguoi_nhan, so_dien_thoai, dia_chi_giao_hang, ghi_chu, tong_tien, trang_thai, ngay_dat, ngay_cap_nhat)
SELECT id, user_id, customer_name, phone, address, note, total, status, created_at, updated_at
FROM watch_store.orders
WHERE @dich_trong;

INSERT INTO chi_tiet_don_hang (ma_chi_tiet, ma_don_hang, ma_san_pham, ten_san_pham, don_gia, so_luong)
SELECT id, order_id, product_id, product_name, price, quantity
FROM watch_store.order_items
WHERE @dich_trong;

COMMIT;
SELECT IF(@dich_trong, 'Đã sao chép dữ liệu', 'Bỏ qua vì CSDL đích đã có dữ liệu') AS ket_qua;
