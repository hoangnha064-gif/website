-- CHAY FILE NAY MOT LAN neu bang orders da duoc tao tu phien ban cu (migration_orders.sql cu / schema cu).
-- Them cot luu giam gia, ma giam gia va phuong thuc van chuyen cho don hang.
-- Yeu cau MariaDB (XAMPP) - cu phap ADD COLUMN IF NOT EXISTS. Chay lai nhieu lan van an toan.
USE shop_db;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(12,0) NOT NULL DEFAULT 0 AFTER shipping_fee,
    ADD COLUMN IF NOT EXISTS coupon_code VARCHAR(50) NULL AFTER discount_amount,
    ADD COLUMN IF NOT EXISTS shipping_method ENUM('standard','express') NOT NULL DEFAULT 'standard' AFTER coupon_code;
