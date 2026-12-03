# Lab 8 – Đặt hàng và quản lý tồn kho

## Cài đặt
- Sao lưu database shop_db. Với database Lab 7 đang dùng: import `database/buoi8_upgrade.sql` đúng một lần trong phpMyAdmin. Nếu database cũ chưa có bảng orders/order_items hoặc các cột khuyến mãi, chạy migration_orders.sql và migration_orders_pricing.sql trước (cần bảng coupons của Lab 7).
- Với database mới: import `database/schema.sql` (có DROP TABLE, không dùng trên database cần giữ dữ liệu).
- Giữ cấu hình kết nối ở config/config.php (port gốc 3307; chỉnh theo MySQL của máy nếu cần).
- Mở website như các buổi trước, đăng nhập, thêm sản phẩm và tiến hành thanh toán. Quản trị > Tồn kho để lọc dưới 5 và nhập thêm.

## Tích hợp
Giữ giao diện và tên cột sẵn có của project (customer_name, customer_phone, shipping_address, discount_amount, unit_price, status chữ thường), thêm code, coupon_id và FK RESTRICT. Đơn mới bắt buộc đăng nhập; các đơn khách vãng lai cũ vẫn được giữ trong CSDL. Mã đơn dạng DHyyyyMMdd-0001; nếu trùng trong giao dịch đồng thời, UNIQUE khiến giao dịch rollback và có thể thử lại. Các placeholder PDO dùng tên riêng. Bài tập mở rộng không nằm trong bản này.

## Kiểm tra
- Đăng xuất rồi bấm thanh toán: yêu cầu đăng nhập.
- Đăng nhập, kiểm tra thông tin nhận hàng và tổng tiền; đổi phương thức vận chuyển.
- Đặt hàng: kiểm tra mã, ảnh, tổng tiền, giỏ trống, stock giảm, sold_count tăng, coupon used_count tăng.
- Hai tài khoản cùng mua sản phẩm còn 1: chỉ một đơn thành công; lỗi phải rollback.
- Thử xem đơn người khác: 404. Thử xóa sản phẩm đã bán: bị chặn.
- Tồn kho: lọc dưới 5, nhập số nguyên dương, kiểm tra cộng dồn.

Đã kiểm tra cú pháp PHP và bộ test PricingService Lab 7; chưa chạy thử với MySQL thực tế.
