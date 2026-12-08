-- =====================================================================
-- database/schema.sql
-- CSDL shop_db - Website thuong mai dien tu
-- Gop Buoi 1-10: cau truc va du lieu mau day du
-- =====================================================================

CREATE DATABASE IF NOT EXISTS shop_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE shop_db;

-- Cho phep chay lai script nhieu lan: xoa bang cu (neu co) truoc khi tao lai
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS order_status_logs;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS contacts;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------
-- Bang users
-- ----------------------------------------------------------------
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    full_name  VARCHAR(150) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    phone      VARCHAR(20)  DEFAULT NULL,
    address    VARCHAR(255) DEFAULT NULL,
    role       ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
    status     ENUM('active','locked') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Bang categories
-- ----------------------------------------------------------------
CREATE TABLE categories (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    name   VARCHAR(150) NOT NULL,
    slug   VARCHAR(160) NOT NULL UNIQUE,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Bang products (KHONG co cot anh)
-- ----------------------------------------------------------------
CREATE TABLE products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    sku         VARCHAR(50)  NOT NULL UNIQUE,
    name        VARCHAR(200) NOT NULL,
    brand       VARCHAR(100) DEFAULT NULL,
    description TEXT,
    price       DECIMAL(12,0) NOT NULL,
    stock       INT NOT NULL DEFAULT 0,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sold_count  INT NOT NULL DEFAULT 0,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Bang product_images: 1 san pham - N anh
-- ----------------------------------------------------------------
CREATE TABLE product_images (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT NOT NULL,
    file_name     VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) DEFAULT NULL,
    alt_text      VARCHAR(255) DEFAULT NULL,
    is_primary    TINYINT(1) NOT NULL DEFAULT 0,
    sort_order    INT NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_images_product
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_sort (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Bang contacts (Buoi 4)
-- ----------------------------------------------------------------
CREATE TABLE contacts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    full_name  VARCHAR(150) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    message    TEXT NOT NULL,
    status     ENUM('new','resolved') NOT NULL DEFAULT 'new',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Buoi 6-7: don hang va chi tiet don hang
-- ----------------------------------------------------------------
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    coupon_id INT NULL,
    user_id INT NULL,
    customer_name VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    customer_email VARCHAR(150) NULL,
    shipping_address VARCHAR(255) NOT NULL,
    customer_note TEXT NULL,
    subtotal DECIMAL(12,0) NOT NULL DEFAULT 0,
    shipping_fee DECIMAL(12,0) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(12,0) NOT NULL DEFAULT 0,
    coupon_code VARCHAR(50) NULL,
    shipping_method ENUM('standard','express') NOT NULL DEFAULT 'standard',
    total DECIMAL(12,0) NOT NULL DEFAULT 0,
    payment_method ENUM('cod') NOT NULL DEFAULT 'cod',
    payment_status ENUM('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
    status ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_user_id (user_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_created_at (created_at),
    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(200) NOT NULL,
    unit_price DECIMAL(12,0) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(12,0) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_order_items_order_id (order_id),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------
-- Du lieu mau: 5 danh muc
-- ----------------------------------------------------------------
INSERT INTO categories (name, slug, status) VALUES
('Điện thoại - Máy tính bảng', 'dien-thoai-may-tinh-bang', 'active'),
('Thời trang nam', 'thoi-trang-nam', 'active'),
('Thời trang nữ', 'thoi-trang-nu', 'active'),
('Giày dép', 'giay-dep', 'active'),
('Đồ gia dụng', 'do-gia-dung', 'active');

-- ----------------------------------------------------------------
-- Du lieu mau: 20 san pham (chua co anh - gan anh bang database/import_product_images.php)
-- ----------------------------------------------------------------
INSERT INTO products (category_id, sku, name, brand, description, price, stock, is_featured, status) VALUES
(1,'SP0001','Điện thoại Smart X10','SmartTech','Màn hình 6.5 inch, pin 5000mAh, camera 50MP.',4990000,50,1,'active'),
(1,'SP0002','Điện thoại Smart X10 Pro','SmartTech','Bản nâng cấp RAM 8GB, bộ nhớ 256GB.',7990000,30,1,'active'),
(1,'SP0003','Máy tính bảng TabOne 10','TabCo','Màn hình 10.1 inch Full HD, hỗ trợ bút cảm ứng.',3590000,25,0,'active'),
(1,'SP0004','Điện thoại Mini S','SmartTech','Thiết kế nhỏ gọn, phù hợp học sinh sinh viên.',2290000,60,0,'active'),
(1,'SP0005','Máy tính bảng TabOne Lite','TabCo','Phiên bản phổ thông, giá tốt, phù hợp giải trí.',2890000,40,0,'active'),
(2,'SP0006','Áo sơ mi nam dài tay','FashionMen','Chất liệu cotton thoáng mát, form slimfit.',259000,100,1,'active'),
(2,'SP0007','Quần tây nam công sở','FashionMen','Vải kaki co giãn nhẹ, không nhăn.',329000,80,0,'active'),
(2,'SP0008','Áo thun nam cổ tròn','FashionMen','Cotton 100%, nhiều màu lựa chọn.',159000,150,1,'active'),
(2,'SP0009','Áo khoác nam chống nước','FashionMen','Chống thấm nước nhẹ, phù hợp đi xe máy.',459000,45,0,'active'),
(3,'SP0010','Váy liền thân nữ','FashionWomen','Thiết kế trẻ trung, phù hợp đi làm và dạo phố.',389000,70,1,'active'),
(3,'SP0011','Áo kiểu nữ tay phồng','FashionWomen','Chất liệu lụa mềm mại, form rộng rãi.',279000,90,0,'active'),
(3,'SP0012','Chân váy xếp ly','FashionWomen','Phong cách công sở thanh lịch.',249000,65,0,'active'),
(3,'SP0013','Áo len nữ cổ lọ','FashionWomen','Giữ ấm tốt, chất len mềm không xù lông.',319000,55,0,'active'),
(4,'SP0014','Giày sneaker thể thao nam','SportFeet','Đế cao su chống trượt, đệm êm chân.',589000,60,1,'active'),
(4,'SP0015','Giày cao gót nữ 7cm','StyleWalk','Thiết kế mũi nhọn thanh lịch, đế êm.',399000,40,0,'active'),
(4,'SP0016','Dép sandal nam quai ngang','SportFeet','Phù hợp đi biển, đi học, đi làm.',199000,85,0,'active'),
(4,'SP0017','Giày thể thao nữ dệt lưới','StyleWalk','Thoáng khí, trọng lượng nhẹ.',479000,50,0,'active'),
(5,'SP0018','Nồi cơm điện 1.8L','HomeLife','Lòng nồi chống dính, nấu nhanh tiết kiệm điện.',629000,35,1,'active'),
(5,'SP0019','Máy xay sinh tố đa năng','HomeLife','Công suất 500W, cối xay inox 304.',459000,45,0,'active'),
(5,'SP0020','Bộ nồi inox 5 món','HomeLife','Đáy từ 3 lớp, dùng được cho mọi loại bếp.',890000,20,0,'active');

-- ----------------------------------------------------------------
-- Buoi 2: 2 tai khoan quan tri mau
-- Mat khau goc: admin@shop.local / admin123 va staff@shop.local / staff123
-- Cot password luu chuoi hash bcrypt (tao boi password_hash()), khong phai mat khau that.
-- ----------------------------------------------------------------
INSERT INTO users (full_name, email, password, role, status) VALUES
('Quản trị viên', 'admin@shop.local',
 '$2y$10$3bcAYXYYxv7TuWI9KH3zOOSDGTT8Q7P/ptvLmboC/WyXdJRWkVYku', 'admin', 'active'),
('Nhân viên bán hàng', 'staff@shop.local',
 '$2y$10$Q2u2cILb1athiBr5Nz9njOJSvQwfjB333zsvP4omlakUD9rCTpBO2', 'staff', 'active');

-- ==================== BUOI 5 ====================
-- Them chi muc cho cac cot thuong dung trong WHERE / ORDER BY de tang toc do truy van.
-- category_id da duoc danh chi muc tu dong vi la khoa ngoai, khong can them.

ALTER TABLE products ADD INDEX idx_products_name (name);
ALTER TABLE products ADD INDEX idx_products_brand (brand);
ALTER TABLE products ADD INDEX idx_products_price (price);
ALTER TABLE products ADD INDEX idx_products_sold_count (sold_count);

-- ----------------------------------------------------------------
-- BUOI 7: coupons - ma giam gia
-- usage_limit = 0 nghia la khong gioi han luot dung
-- ----------------------------------------------------------------
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('percent','fixed') NOT NULL,
    value DECIMAL(12,2) NOT NULL,
    min_order DECIMAL(12,2) NOT NULL DEFAULT 0,
    max_discount DECIMAL(12,2) NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    usage_limit INT NOT NULL DEFAULT 0,
    used_count INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO coupons
(code, type, value, min_order, max_discount, start_date, end_date, usage_limit, used_count, status)
VALUES
('SALE10', 'percent', 10, 200000, 50000, '2026-01-01', '2026-12-31', 0, 0, 'active'),
('GIAM50K', 'fixed', 50000, 300000, NULL, '2026-01-01', '2026-12-31', 100, 0, 'active'),
('HETHAN2025', 'percent', 20, 0, NULL, '2025-01-01', '2025-12-31', 0, 0, 'active'),
('HETLUOT', 'fixed', 20000, 0, NULL, '2026-01-01', '2026-12-31', 5, 5, 'active');

-- BUOI 8
ALTER TABLE orders ADD CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id);

-- BUOI 9: run once on existing Lab 8 database; backup first.
ALTER TABLE orders MODIFY status VARCHAR(20) NOT NULL DEFAULT 'PENDING', MODIFY payment_status VARCHAR(20) NOT NULL DEFAULT 'UNPAID';
UPDATE orders SET status = CASE WHEN UPPER(status) = 'COMPLETED' THEN 'DELIVERED' ELSE UPPER(status) END, payment_status = UPPER(payment_status);
ALTER TABLE orders MODIFY status ENUM('PENDING','CONFIRMED','SHIPPING','DELIVERED','CANCELLED') NOT NULL DEFAULT 'PENDING', MODIFY payment_status ENUM('UNPAID','PAID','REFUNDED') NOT NULL DEFAULT 'UNPAID', MODIFY payment_method ENUM('cod','online') NOT NULL DEFAULT 'cod', ADD COLUMN shipping_carrier VARCHAR(100) NULL, ADD COLUMN tracking_code VARCHAR(100) NULL;
CREATE TABLE IF NOT EXISTS payments ( 
 id INT AUTO_INCREMENT PRIMARY KEY, 
 order_id INT NOT NULL, 
 method VARCHAR(20) NOT NULL, 
 amount DECIMAL(12,2) NOT NULL,
 transaction_ref VARCHAR(100) NOT NULL UNIQUE, 
 status ENUM('success','failed') NOT NULL, 
 paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  FOREIGN KEY (order_id) REFERENCES orders(id) 
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci; 
CREATE TABLE IF NOT EXISTS order_status_logs ( 
 id INT AUTO_INCREMENT PRIMARY KEY, 
 order_id INT NOT NULL, 
 old_status VARCHAR(20) NOT NULL, 
 new_status VARCHAR(20) NOT NULL, 
 changed_by INT NULL, 
 note VARCHAR(255) NULL, 
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  FOREIGN KEY (order_id) REFERENCES orders(id), 
 FOREIGN KEY (changed_by) REFERENCES users(id) 
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Anh dai dien san pham co san trong project
INSERT INTO product_images (product_id, file_name, original_name, alt_text, is_primary, sort_order)
SELECT id, CONCAT(sku, '.jpg'), CONCAT(sku, '.jpg'), name, 1, 0 FROM products
WHERE sku IN ('SP0001', 'SP0002', 'SP0003', 'SP0004', 'SP0005', 'SP0006', 'SP0007', 'SP0008', 'SP0009', 'SP0010', 'SP0011', 'SP0012', 'SP0013', 'SP0014', 'SP0015', 'SP0016', 'SP0017', 'SP0018', 'SP0019', 'SP0020');

-- BUOI 10
CREATE TABLE reviews ( 
 id INT AUTO_INCREMENT PRIMARY KEY, 
 user_id INT NOT NULL, 
 product_id INT NOT NULL, 
 rating TINYINT NOT NULL, 
 comment TEXT NULL, 
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  CHECK (rating BETWEEN 1 AND 5), 
 UNIQUE KEY uniq_user_product (user_id, product_id), 
 FOREIGN KEY (user_id) REFERENCES users(id), 
 FOREIGN KEY (product_id) REFERENCES products(id) 
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
