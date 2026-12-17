# Thời Gian – Watch Store

Dự án website bán đồng hồ chính hãng bằng PHP thuần + MySQL, chạy trên XAMPP.

---

## Cài đặt nhanh

1. Copy thư mục `Website DONG HO` vào `htdocs/`
2. Khởi động Apache + MySQL trong XAMPP Control Panel
3. Khi cài mới, nhập `database.sql` trong phpMyAdmin. Nếu đã có `watch_store`, hãy làm theo hướng dẫn chuyển dữ liệu bên dưới trước khi nhập SQL.
4. Truy cập: `http://localhost/Website%20DONG%20HO/`

---

## Cơ sở dữ liệu và use case

Xem [sơ đồ quan hệ, dữ liệu và use case theo từng màn hình](CSDL-USECASE.md). Cấu hình PHP sử dụng `cua_hang_dong_ho`. Khi cài mới, dữ liệu mẫu chỉ được nạp nếu cả bốn bảng đều trống.

### Chuyển dữ liệu từ watch_store trên XAMPP

Nếu đã chuyển xong, không cần chạy lại. Trên máy còn dùng CSDL cũ, sao lưu CSDL cùng thư mục ảnh và tạm dừng thao tác ghi. Giữ MySQL chạy. Mở PowerShell trong thư mục chứa `database.sql` và chạy lệnh sau.

```powershell
C:\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 --abort-source-on-error -e "source chuyen_du_lieu.sql"
```

Thêm `-p` nếu MySQL yêu cầu mật khẩu. Tệp chuyển dữ liệu dùng lệnh `SOURCE` của trình dòng lệnh MariaDB, tự nạp cấu trúc và bỏ qua dữ liệu mẫu. Nếu một trong các bảng đích đã có dữ liệu, thao tác sao chép sẽ được bỏ qua. Kiểm tra số bản ghi trước khi mở lại website. CSDL cũ được giữ nguyên. Hai CSDL không tự đồng bộ sau khi chuyển.

## Tài khoản demo

| Vai trò | Email | Mật khẩu | Quyền hạn |
|---------|-------|-----------|-----------|
| 👑 Admin | `admin@thoigian.vn` | `password` | Toàn quyền: sản phẩm, đơn hàng, tài khoản, phân quyền |
| 🧑‍💼 Nhân viên | `staff@thoigian.vn` | `password` | Dashboard, quản lý đơn hàng (xem + cập nhật trạng thái) |
| 🛍 Khách hàng | `khach@example.com` | `password` | Mua sắm, giỏ hàng, đặt/hủy đơn, xem lịch sử |

---

## Phân quyền chi tiết

| Chức năng | Admin | Nhân viên | Khách hàng |
|-----------|:-----:|:---------:|:----------:|
| Dashboard & thống kê | ✅ | ✅ | — |
| Quản lý đơn hàng (cập nhật trạng thái) | ✅ | ✅ | — |
| Quản lý sản phẩm (thêm/sửa/ẩn/hiện) | ✅ | — | — |
| Quản lý tài khoản & phân quyền | ✅ | — | — |
| Khóa/mở khóa tài khoản | ✅ | — | — |
| Mua sắm, giỏ hàng, đặt hàng | ✅ | ✅ | ✅ |
| Xem lịch sử đơn hàng cá nhân | ✅ | ✅ | ✅ |
| Hủy đơn cá nhân đang chờ trong trang chi tiết | — | — | ✅ |
| Hủy đơn chưa kết thúc trong quản lý đơn hàng | ✅ | ✅ | — |

---

## Cấu trúc dự án

```
watch-store/
├── index.php          # Trang chủ + lọc theo danh mục (nam/nu/unisex) + tìm kiếm
├── product.php        # Chi tiết sản phẩm + sản phẩm liên quan
├── cart.php           # Giỏ hàng (session-based)
├── checkout.php       # Đặt hàng (yêu cầu đăng nhập)
├── order.php          # Chi tiết đơn hàng + hủy đơn
├── account.php        # Lịch sử đơn hàng
├── login.php          # Đăng nhập (có hint tài khoản demo)
├── register.php       # Đăng ký khách hàng
├── logout.php         # Đăng xuất
├── config.php         # Cấu hình DB, session, BASE_URL
├── functions.php      # Hàm tiện ích: CSRF, flash, role, money...
├── database.sql       # Schema + seed data (12 sản phẩm, 3 tài khoản, 2 đơn mẫu)
│
├── admin/
│   ├── index.php      # Dashboard (admin + staff)
│   ├── orders.php     # Quản lý đơn hàng + filter theo trạng thái
│   ├── products.php   # Quản lý sản phẩm + filter + restore
│   ├── product-form.php  # Thêm/sửa sản phẩm (có trường danh mục)
│   └── users.php      # Phân quyền + tạo tài khoản + khóa/mở khóa
│
├── includes/
│   ├── header.php     # HTML head + nav (active link, role-aware)
│   └── footer.php     # Footer 4 cột
│
└── assets/
    ├── style.css      # Design system hoàn chỉnh
    └── watch-placeholder.svg
```

---

## Tính năng nổi bật

- **Filter danh mục**: Nam / Nữ / Unisex — URL `/index.php?cat=nam`
- **Sản phẩm liên quan** trên trang chi tiết (cùng thương hiệu hoặc danh mục)
- **Timeline trạng thái** trực quan trên trang đơn hàng
- **Restore sản phẩm** bị ẩn từ admin (không chỉ ẩn một chiều)
- **Khóa/mở khóa tài khoản** từ admin/users.php
- **Thay đổi vai trò** trực tiếp từ bảng danh sách tài khoản
- **Filter đơn hàng** theo trạng thái trong admin/orders.php
- **Phí vận chuyển tự động**: miễn phí đơn ≥ 2 triệu
- **Hint tài khoản demo** hiển thị ngay trên trang đăng nhập

---

## Hạn chế đã biết

- Không có cổng thanh toán online (chỉ COD)
- Khi thêm hoặc sửa sản phẩm, Admin có thể chọn ảnh JPG, PNG hoặc WebP tối đa 5 MB. Ảnh được lưu trong `assets/products/`, đường dẫn được ghi vào `san_pham.hinh_anh`. Nếu không chọn tệp, biểu mẫu dùng đường dẫn hiện có hoặc URL HTTPS đã nhập. Khi sao lưu, hãy sao chép cả thư mục ảnh và database.
- Không có email xác nhận đơn hàng
- Không có phân trang (toàn bộ dữ liệu load một lần)
- Không có đặt lại mật khẩu
