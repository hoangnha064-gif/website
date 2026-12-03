-- Chay MOT LAN tren database Buoi 7 hien co. Sao luu truoc khi chay.
USE shop_db;
ALTER TABLE orders ADD COLUMN code VARCHAR(20) NULL, ADD COLUMN coupon_id INT NULL;
UPDATE orders SET code = CONCAT('DH', DATE_FORMAT(created_at,'%Y%m%d'), '-', LPAD(id, GREATEST(4, LENGTH(id)), '0')) WHERE code IS NULL;
UPDATE orders o JOIN coupons c ON c.code=o.coupon_code SET o.coupon_id=c.id;
ALTER TABLE orders MODIFY code VARCHAR(20) NOT NULL, ADD UNIQUE KEY uq_orders_code(code), ADD CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id);
ALTER TABLE order_items DROP FOREIGN KEY fk_order_items_product;
ALTER TABLE order_items ADD CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT;
