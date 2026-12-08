# Bảng kiểm thử Buổi 10

Chưa chạy tích hợp MySQL/XAMPP; không đánh dấu đạt khi chưa kiểm thử.

| Mã | Chức năng | Đầu vào | Mong đợi | Thực tế | Đạt/Không đạt |
|---|---|---|---|---|---|
| TC01 | Đăng ký | Email trùng | Báo lỗi | Chưa chạy | — |
| TC02 | Đăng nhập | Sai mật khẩu | Không đăng nhập | Chưa chạy | — |
| TC03 | Tìm kiếm | Chuỗi ký tự SQL đặc biệt | Không lỗi SQL hoặc trả toàn bộ | Chưa chạy | — |
| TC04 | Giỏ hàng | Giá phía trình duyệt khác CSDL | Dùng giá CSDL | Chưa chạy | — |
| TC05 | Đặt hàng | Vượt tồn kho | Từ chối | Chưa chạy | — |
| TC06 | Đặt hàng đồng thời | Hai đơn cho một sản phẩm còn 1 | Chỉ một đơn thành công | Chưa chạy | — |
| TC07 | Hủy đơn | SHIPPING | Từ chối | Chưa chạy | — |
| TC08 | Quyền xem đơn | Đơn của tài khoản khác trong môi trường test | 404 | Chưa chạy | — |
| TC09 | Thanh toán mô phỏng | transaction_ref trùng | Không tạo thanh toán trùng | Chưa chạy | — |
| TC10 | Đánh giá | Chưa mua | Từ chối | Chưa chạy | — |
| TC11 | Ảnh | Không có ảnh | Ảnh mặc định | Chưa chạy | — |
| TC12 | Ảnh | Xóa ảnh đại diện còn ảnh khác | Chọn ảnh đại diện mới | Chưa chạy | — |
| TC13 | Ảnh | Đổi đại diện | Chỉ một ảnh đại diện | Chưa chạy | — |
| TC14 | Ảnh | Tệp không phải ảnh | Từ chối | Chưa chạy | — |
| TC15 | Ảnh | Tệp mẫu bị thiếu | Rà soát phát hiện | Chưa chạy | — |
| TC16 | Phân quyền | Staff hủy CONFIRMED | Từ chối | Chưa chạy | — |
| TC17 | Coupon | Hết lượt | Từ chối | Chưa chạy | — |
| TC18 | Danh mục | Còn sản phẩm | Không xóa cứng | Chưa chạy | — |
| TC19 | Sản phẩm | Có lịch sử đơn | Không xóa cứng | Chưa chạy | — |
| TC20 | Doanh thu | Đơn CANCELLED | Không tính doanh thu | Chưa chạy | — |
| TC21 | Đánh giá | Đã DELIVERED | Gửi thành công | Chưa chạy | — |
| TC22 | Đánh giá | Gửi lần thứ hai | Từ chối | Chưa chạy | — |
| TC23 | Đánh giá | Sao ngoài 1–5 | Từ chối | Chưa chạy | — |
| TC24 | Khách hàng | Đơn đã giao và đã hủy | Chi tiêu chỉ tính đơn đã giao | Chưa chạy | — |
