CREATE DATABASE IF NOT EXISTS watch_store
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE watch_store;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    address VARCHAR(500) NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff', 'customer') NOT NULL DEFAULT 'customer',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    category ENUM('nam', 'nu', 'unisex') NOT NULL DEFAULT 'unisex',
    price DECIMAL(12,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    description TEXT NULL,
    image VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_products_active (is_active),
    INDEX idx_products_brand (brand),
    INDEX idx_products_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address VARCHAR(500) NOT NULL,
    note TEXT NULL,
    total DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'shipping', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id),
    INDEX idx_orders_status_created (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(180) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
    INDEX idx_order_items_order (order_id)
) ENGINE=InnoDB;

-- ============================================================
-- TÀI KHOẢN MẪU (password cho cả 3 là: password)
-- bcrypt hash của "password"
-- ============================================================

-- Admin: admin@thoigian.vn / password
INSERT INTO users (name, email, phone, address, password, role, is_active)
SELECT 'Quản Trị', 'admin@thoigian.vn',
       '0901 234 567', '123 Lê Lợi, Quận 1, TP.HCM',
       '$2y$10$QjpaOR4uFgCdJtg9dWDDfOKGUXxrA3G30b6Xv/mRV.IZ8sBbFj50i',
       'admin', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'admin@thoigian.vn');

-- Staff: staff@thoigian.vn / password
INSERT INTO users (name, email, phone, address, password, role, is_active)
SELECT 'Nhân Viên', 'staff@thoigian.vn',
       '0912 345 678', '456 Nguyễn Huệ, Quận 1, TP.HCM',
       '$2y$10$8QNAoZxP.1Prp.fQd9CYUOwndZf2.6gHepE5/vL8O33MypKleOO16',
       'staff', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'staff@thoigian.vn');

-- Customer: khach@example.com / password
INSERT INTO users (name, email, phone, address, password, role, is_active)
SELECT 'Khách Hàng', 'khach@example.com',
       '0923 456 789', '789 Trần Hưng Đạo, Quận 5, TP.HCM',
       '$2y$10$.gp04zrJSGhPmH6/pTy3ieipNtV1xebUvZNkoIeeqMlulKpbRwMe6',
       'customer', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE email = 'khach@example.com');

-- ============================================================
-- SẢN PHẨM MẪU (12 đồng hồ thực tế với ảnh Unsplash)
-- ============================================================

-- Đồng hồ Nam
INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Seiko Presage SPB143J1', 'Seiko', 'nam', 8990000, 5,
'Đồng hồ cơ Seiko Presage với mặt số men trắng tinh tế, chống nước 100m. Bộ máy tự động 6R35 với dự trữ cót 70 giờ. Dây thép không gỉ cao cấp, đường kính 40.5mm. Phù hợp cả công sở lẫn dịp đặc biệt.',
'https://images.unsplash.com/photo-1587836374828-4dbafa94cf0e?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Seiko Presage SPB143J1');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Orient Bambino FAC0000AB0', 'Orient', 'nam', 4290000, 8,
'Đồng hồ cơ Orient Bambino với thiết kế vintage thanh lịch, mặt số đen sang trọng. Bộ máy F6724 tự lên cót, chống nước 30m. Dây da thật màu nâu, đường kính 40.5mm. Lý tưởng cho phong cách công sở.',
'https://images.unsplash.com/photo-1524592094714-0f0654e20314?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Orient Bambino FAC0000AB0');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Casio Edifice EFR-S107D', 'Casio', 'nam', 3590000, 12,
'Đồng hồ thể thao Casio Edifice với chronograph và chỉ báo ngày tháng. Chống nước 100m, kính khoáng chống trầy. Dây thép không gỉ, đường kính 44mm. Thiết kế khỏe khoắn cho nhịp sống năng động.',
'https://images.unsplash.com/photo-1522312346375-d1a52e2b99b3?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Casio Edifice EFR-S107D');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Tissot T-Classic PR100', 'Tissot', 'nam', 9800000, 4,
'Đồng hồ Thụy Sĩ Tissot T-Classic với mặt số trắng tinh tế và kim vàng. Chống nước 100m, kính sapphire không trầy. Bộ máy ETA quartz chính xác cao. Dây thép không gỉ, đường kính 40mm.',
'https://images.unsplash.com/photo-1612817288484-6f916006741a?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Tissot T-Classic PR100');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Citizen Eco-Drive BM7355', 'Citizen', 'nam', 5490000, 7,
'Đồng hồ năng lượng mặt trời Citizen Eco-Drive, không cần thay pin suốt đời. Chống nước 100m, kính khoáng. Chỉ báo ngày và lịch. Dây thép bóng mờ kết hợp, đường kính 40mm. Bền bỉ, thân thiện môi trường.',
'https://images.unsplash.com/photo-1547996160-81dfa63595aa?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Citizen Eco-Drive BM7355');

-- Đồng hồ Nữ
INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Seiko SUR659P1 Lady', 'Seiko', 'nu', 3290000, 10,
'Đồng hồ nữ Seiko với mặt số trắng ngọc trai lấp lánh, đính đá Swarovski. Dây thép không gỉ màu hồng vàng quyến rũ. Chống nước 50m, đường kính 28mm. Món quà hoàn hảo cho người phụ nữ tinh tế.',
'https://images.unsplash.com/photo-1508057198894-247b23fe5ade?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Seiko SUR659P1 Lady');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Fossil ES4341 Jacqueline', 'Fossil', 'nu', 2890000, 9,
'Đồng hồ Fossil Jacqueline với thiết kế tối giản nữ tính. Mặt số vàng hồng với chỉ số Roman. Dây da thật màu nâu kem sang trọng. Chống nước 30m, đường kính 36mm. Phong cách thời trang, đa dạng outfit.',
'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Fossil ES4341 Jacqueline');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Michael Kors MK3747', 'Michael Kors', 'nu', 6490000, 6,
'Đồng hồ Michael Kors với mặt số đính đá lấp lánh, dây thép vàng hồng sang trọng. Thiết kế glamorous cho buổi tiệc và dạo phố. Chống nước 50m, kính khoáng, đường kính 38mm. Biểu tượng thời trang Mỹ.',
'https://images.unsplash.com/photo-1573243113456-b7e3e45bfe38?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Michael Kors MK3747');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Tissot T-Lady T050', 'Tissot', 'nu', 7990000, 3,
'Đồng hồ nữ Tissot Thụy Sĩ với kính sapphire chống trầy, mặt số trắng tinh khôi. Dây thép không gỉ cao cấp. Chống nước 50m, bộ máy quartz chính xác. Đường kính 29.5mm. Chuẩn mực của sự thanh lịch.',
'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Tissot T-Lady T050');

-- Đồng hồ Unisex
INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Casio A168WA-1 Retro', 'Casio', 'unisex', 890000, 20,
'Đồng hồ Casio digital retro biểu tượng A168WA với màn hình LED đèn nền xanh. Dây và vỏ thép không gỉ, chống nước 30m. Chức năng giờ kép, báo thức, bấm giờ. Đường kính 36mm. Trend thời trang bất diệt.',
'https://images.unsplash.com/photo-1495704907664-81f74a7efd9b?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Casio A168WA-1 Retro');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Daniel Wellington Classic 36mm', 'Daniel Wellington', 'unisex', 3790000, 11,
'Đồng hồ Daniel Wellington Classic với thiết kế Scandinavian tối giản. Mặt số trắng sạch với chỉ số vạch thanh. Dây NATO vải dệt thay được đa phong cách. Chống nước 30m, đường kính 36mm. Phong cách trẻ trung, năng động.',
'https://images.unsplash.com/photo-1434056886845-dac89ffe9b56?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Daniel Wellington Classic 36mm');

INSERT INTO products (name, brand, category, price, stock, description, image)
SELECT 'Swatch Irony Big Bold', 'Swatch', 'unisex', 2190000, 15,
'Đồng hồ Swatch Big Bold với thiết kế to bản nổi bật, màu sắc trẻ trung. Vỏ nhôm siêu nhẹ 47mm, kính Mineral. Chống nước 30m, dây silicone êm ái. Tinh thần Thụy Sĩ theo cách riêng. Phụ kiện thời trang đắc lực.',
'https://images.unsplash.com/photo-1619134778706-7015533a6150?w=600&q=80'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Swatch Irony Big Bold');

-- ============================================================
-- ĐƠN HÀNG MẪU cho tài khoản khách hàng
-- ============================================================

-- Lấy user_id của khách hàng mẫu
SET @customer_id = (SELECT id FROM users WHERE email = 'khach@example.com' LIMIT 1);

-- Lấy id sản phẩm mẫu
SET @p1_id = (SELECT id FROM products WHERE name = 'Seiko Presage SPB143J1' LIMIT 1);
SET @p2_id = (SELECT id FROM products WHERE name = 'Daniel Wellington Classic 36mm' LIMIT 1);

-- Đơn hàng 1: đã hoàn thành
INSERT INTO orders (user_id, customer_name, phone, address, total, status, created_at)
SELECT @customer_id, 'Lê Văn Khách', '0923 456 789', '789 Trần Hưng Đạo, Quận 5, TP.HCM', 8990000, 'completed', DATE_SUB(NOW(), INTERVAL 10 DAY)
WHERE @customer_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM orders WHERE user_id = @customer_id AND total = 8990000);

SET @order1_id = (SELECT id FROM orders WHERE user_id = @customer_id AND total = 8990000 LIMIT 1);

INSERT INTO order_items (order_id, product_id, product_name, price, quantity)
SELECT @order1_id, @p1_id, 'Seiko Presage SPB143J1', 8990000, 1
WHERE @order1_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM order_items WHERE order_id = @order1_id);

-- Đơn hàng 2: đang giao
INSERT INTO orders (user_id, customer_name, phone, address, total, status, created_at)
SELECT @customer_id, 'Lê Văn Khách', '0923 456 789', '789 Trần Hưng Đạo, Quận 5, TP.HCM', 3790000, 'shipping', DATE_SUB(NOW(), INTERVAL 2 DAY)
WHERE @customer_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM orders WHERE user_id = @customer_id AND total = 3790000);

SET @order2_id = (SELECT id FROM orders WHERE user_id = @customer_id AND total = 3790000 LIMIT 1);

INSERT INTO order_items (order_id, product_id, product_name, price, quantity)
SELECT @order2_id, @p2_id, 'Daniel Wellington Classic 36mm', 3790000, 1
WHERE @order2_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM order_items WHERE order_id = @order2_id);
