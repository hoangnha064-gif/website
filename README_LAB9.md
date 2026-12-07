# Buổi 9 – Quản lý đơn hàng, thanh toán và giao hàng

## Cài đặt trên XAMPP
- Sao lưu thư mục website và database `shop_db` trước khi cập nhật.
- Import duy nhất `database/schema.sql` trong phpMyAdmin. File tự tạo shop_db, tạo lại các bảng và nạp dữ liệu mẫu cùng ảnh. CẢNH BÁO: xóa dữ liệu cũ trong các bảng của website; sao lưu trước khi import.
- Kiểm tra `config/config.php`: giữ cấu hình gốc MySQL port 3307, đổi sang 3306 nếu máy dùng cổng mặc định.
- Truy cập `http://localhost/websitethuongmai/public/`.

## Kiểm tra
- Khách: đặt hàng, vào Đơn hàng của tôi, chi tiết, hủy đơn PENDING, giả lập thanh toán thành công/thất bại.
- Admin/staff: Đơn hàng, lọc, cập nhật trạng thái, vận chuyển, lịch sử thanh toán và trạng thái.
- Admin: hủy CONFIRMED và đánh dấu hoàn tiền cho đơn CANCELLED đã PAID.
- Thanh toán chỉ là mô phỏng, không kết nối cổng thanh toán thật.
- Đã kiểm tra cú pháp PHP và bảng chuyển trạng thái; chưa kiểm tra tích hợp MySQL/XAMPP.

## Git
Giữ thư mục .git của repository đang dùng khi sao chép mã nguồn vào dự án cũ. ZIP này không chứa .git hay bản website lồng cũ.
