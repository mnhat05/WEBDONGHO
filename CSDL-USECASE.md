# Thời Gian • Cơ sở dữ liệu và ca sử dụng

Tài liệu mô tả các màn hình PHP của cửa hàng đồng hồ. Xem [cách cài đặt và chuyển dữ liệu](README.md) và [cấu trúc SQL](database.sql). Mở bản xem trước Markdown có hỗ trợ Mermaid để xem sơ đồ.

## 1. Sơ đồ quan hệ của cua_hang_dong_ho

```mermaid
erDiagram
    TAI_KHOAN ||--o{ DON_HANG : "đặt"
    DON_HANG ||--|{ CHI_TIET_DON_HANG : "gồm"
    SAN_PHAM o|--o{ CHI_TIET_DON_HANG : "được mua"
    TAI_KHOAN {
        int ma_tai_khoan PK
        varchar ho_ten
        varchar email UK
        varchar so_dien_thoai
        varchar dia_chi
        varchar mat_khau_bam
        enum vai_tro
        boolean dang_hoat_dong
        timestamp ngay_tao
    }
    SAN_PHAM {
        int ma_san_pham PK
        varchar ten_san_pham
        varchar thuong_hieu
        enum danh_muc
        decimal gia_ban
        int so_luong_ton
        text mo_ta
        varchar hinh_anh
        boolean dang_hien_thi
        timestamp ngay_tao
        timestamp ngay_cap_nhat
    }
    DON_HANG {
        int ma_don_hang PK
        int ma_tai_khoan FK
        varchar ten_nguoi_nhan
        varchar so_dien_thoai
        varchar dia_chi_giao_hang
        text ghi_chu
        decimal tong_tien
        enum trang_thai
        timestamp ngay_dat
        timestamp ngay_cap_nhat
    }
    CHI_TIET_DON_HANG {
        int ma_chi_tiet PK
        int ma_don_hang FK
        int ma_san_pham FK
        varchar ten_san_pham
        decimal don_gia
        int so_luong
    }
```

Tên bảng thực tế viết thường. PK là khóa chính, FK là khóa ngoại và UK là khóa duy nhất. Một đơn hợp lệ có ít nhất một dòng hàng. PHP kiểm tra điều kiện này khi đặt đơn.

| Bảng lưu dữ liệu | View mà PHP truy vấn | Quy tắc |
|---|---|---|
| `tai_khoan` | `users` | Email duy nhất. Mật khẩu được băm. Vai trò gồm `customer`, `staff`, `admin`. Tài khoản bị khóa không thể đăng nhập mới. |
| `san_pham` | `products` | Giá bán dương, tồn kho không âm. Danh mục gồm `nam`, `nu`, `unisex`. Ảnh là đường dẫn hoặc URL. |
| `don_hang` | `orders` | Mỗi đơn gắn với tài khoản đặt hàng. Thông tin người nhận được lưu riêng cho từng đơn. |
| `chi_tiet_don_hang` | `order_items` | Giữ tên, đơn giá lúc mua và số lượng dương. Nếu xóa vật lý sản phẩm, mã sản phẩm chuyển thành NULL. Xóa đơn sẽ xóa các dòng của đơn. |

Bốn view cập nhật trực tiếp bảng gốc. Không cần nhập dữ liệu hai lần. Giỏ hàng lưu mã sản phẩm và số lượng trong `$_SESSION['cart']`. Đăng xuất xóa phiên. Thương hiệu là trường văn bản vì biểu mẫu cho nhập trực tiếp. Cửa hàng chỉ hỗ trợ thanh toán khi nhận hàng (COD).

## 2. Sơ đồ ca sử dụng theo vai trò

Mở [sơ đồ UML đầy đủ gồm 14 ca sử dụng](usecase.puml) bằng PlantUML. Sơ đồ Mermaid bên dưới nhóm các ca sử dụng để xem nhanh trong Markdown.

```mermaid
flowchart LR
    G[Khách vãng lai]
    K[Khách hàng]
    N[Nhân viên]
    A[Quản trị viên]
    subgraph Web["Website Thời Gian"]
        X([Xem, tìm, lọc và quản lý giỏ])
        D([Đăng ký và đăng nhập])
        M([Đặt hàng, xem đơn cá nhân và đăng xuất])
        H([Hủy đơn cá nhân đang chờ])
        T([Xem thống kê và quản lý đơn])
        P([Quản lý sản phẩm và ảnh])
        U([Quản lý tài khoản và phân quyền])
    end
    G --- X
    G --- D
    K --- X
    K --- M
    K --- H
    N --- X
    N --- M
    N --- T
    A --- X
    A --- M
    A --- T
    A --- P
    A --- U
```

Trước khi đăng nhập, mọi người đều có thể sử dụng các chức năng của khách vãng lai. Bảng dưới đây dùng **thành viên** cho cả ba vai trò đã đăng nhập và **quản lý** cho nhân viên cùng quản trị viên.

| Mã | Tác nhân | Ca sử dụng và màn hình | Điều kiện, kết quả và ngoại lệ |
|---|---|---|---|
| UC01 | Mọi người | Tìm kiếm, lọc ở `index.php` | Chỉ hiện sản phẩm đang bán. Từ khóa tìm theo tên, thương hiệu hoặc mô tả và được ưu tiên khi có cả danh mục. |
| UC02 | Mọi người | Xem sản phẩm ở `product.php` | Hiện giá, mô tả, tồn kho và tối đa bốn mẫu cùng hãng hoặc danh mục. Mã sai hoặc sản phẩm ẩn trả về 404. |
| UC03 | Mọi người | Thêm, sửa số lượng, xóa trong `cart.php` | Thêm từ trang chi tiết. Giới hạn theo tồn kho. Khi cập nhật, số lượng dưới một hoặc sản phẩm ngừng bán bị loại khỏi giỏ. |
| UC04 | Khách vãng lai | Đăng ký ở `register.php` | Nhập họ tên, email, điện thoại, mật khẩu và xác nhận. Kiểm tra email trùng, mật khẩu tối thiểu 8 ký tự và xác nhận khớp. Tạo tài khoản khách hàng. |
| UC05 | Khách vãng lai | Đăng nhập ở `login.php` | Xác minh mật khẩu và trạng thái tài khoản. Khách vào trang cá nhân, nhân viên và quản trị viên vào bảng điều khiển. |
| UC06 | Thành viên | Đặt hàng ở `checkout.php` | Cần giỏ có hàng và thông tin nhận hợp lệ. Tạo đơn chờ xác nhận, lưu chi tiết, trừ kho và xóa giỏ sau khi thành công. |
| UC07 | Thành viên | Xem lịch sử và chi tiết ở `account.php`, `order.php` | Lịch sử lọc theo tài khoản. Khách chỉ xem được đơn mình đặt. Quản lý xem được đơn của người khác. |
| UC08 | Khách hàng | Hủy đơn ở `order.php` | Chỉ hủy đơn của mình ở trạng thái chờ xác nhận. Hoàn kho và chuyển đơn sang đã hủy. |
| UC09 | Thành viên | Đăng xuất ở `logout.php` | Kết thúc phiên và quay về trang chủ. |
| UC10 | Quản lý | Xem thống kê ở `admin/index.php` | Đếm sản phẩm đang bán, khách hàng và đơn hàng. Doanh thu chỉ tính đơn hoàn thành. Hiện năm đơn gần nhất. |
| UC11 | Quản lý | Lọc, xem và đổi trạng thái ở `admin/orders.php` | Chọn trạng thái và lưu. Không sửa đơn đã hủy hoặc hoàn thành. Hủy đơn sẽ hoàn kho. |
| UC12 | Quản trị viên | Thêm và sửa ở `admin/product-form.php` | Nhập tên, hãng, danh mục, giá, tồn kho, mô tả và ảnh. Chấp nhận JPG, PNG, WebP tối đa 5 MB hoặc đường dẫn. Tệp được lưu vào `assets/products/`. |
| UC13 | Quản trị viên | Lọc, ẩn hoặc hiện sản phẩm ở `admin/products.php` | Thay đổi cờ hiển thị. Đơn cũ vẫn giữ tên và giá đã mua. |
| UC14 | Quản trị viên | Quản lý tài khoản ở `admin/users.php` | Tạo nhân viên hoặc quản trị viên, đổi vai trò, khóa hoặc mở khóa tài khoản. Không được tự khóa hoặc tự đổi vai trò. |

## 3. Luồng đặt đơn và hoàn kho

1. Thành viên nhập tên người nhận, số điện thoại, địa chỉ và ghi chú tùy chọn. Nếu chưa đăng nhập, website chuyển tới trang đăng nhập.
2. Khi xác nhận, PHP mở giao dịch và khóa các sản phẩm trong giỏ bằng `FOR UPDATE`. Nếu sản phẩm bị ẩn hoặc thiếu hàng, giao dịch được hoàn tác và giỏ được giữ lại.
3. Hệ thống tính lại giá từ CSDL, tạo đơn và các dòng hàng, rồi giảm tồn kho. Chỉ sau khi lưu thành công, PHP mới xóa giỏ và mở trang chi tiết.
4. Khi hủy, hệ thống khóa đơn, kiểm tra quyền và trạng thái rồi hoàn kho cho các sản phẩm còn tồn tại. Trạng thái cuối ngăn thao tác hoàn kho lần thứ hai.

| Mã trạng thái | Hiển thị | Thao tác |
|---|---|---|
| `pending` | Chờ xác nhận | Trạng thái ban đầu. Khách sở hữu đơn có thể hủy. |
| `confirmed` | Đã xác nhận | Quản lý tiếp tục xử lý. |
| `shipping` | Đang giao | Quản lý tiếp tục xử lý. |
| `completed` | Hoàn thành | Kết thúc và tính doanh thu. |
| `cancelled` | Đã hủy | Kết thúc và hoàn kho. |

Trang quản lý cho phép chọn trực tiếp trạng thái của đơn chưa kết thúc. Giao diện không bắt buộc đi qua từng bước trung gian.

**Lưu ý về phí giao hàng.** Giỏ và trang đặt hàng hiển thị phí 30.000 đồng cho đơn dưới 2 triệu đồng. Mã hiện tại chỉ lưu tổng tiền hàng vào `tong_tien`. Không có cột phí riêng trong dữ liệu cũ. Cần thống nhất cách tính phí trước khi dùng số liệu này để đối soát.

## 4. Truy vấn kiểm tra trong phpMyAdmin

Liệt kê đơn theo thời gian và so sánh tổng đã lưu với tổng các dòng hàng.

```sql
USE cua_hang_dong_ho;
SELECT d.ma_don_hang, d.ngay_dat, t.ho_ten, d.trang_thai,
       d.tong_tien, COALESCE(SUM(c.don_gia * c.so_luong), 0) AS tien_hang
FROM don_hang AS d
JOIN tai_khoan AS t ON t.ma_tai_khoan = d.ma_tai_khoan
LEFT JOIN chi_tiet_don_hang AS c ON c.ma_don_hang = d.ma_don_hang
GROUP BY d.ma_don_hang, d.ngay_dat, t.ho_ten, d.trang_thai, d.tong_tien
ORDER BY d.ngay_dat DESC;
```
