# Bàn giao ba nhiệm vụ GĐ1

Ngày thực hiện: 01/12/2026. Phụ trách theo bảng: Kỳ Anh.

## 1. CSDL MySQL và dữ liệu mẫu

Schema có 8 bảng, 58 cột; PK đơn/ghép, UK email/mã/danh mục, FK theo ERD. `database/setup.php` tạo DB dùng cho ứng dụng và seed sản phẩm/tài khoản Admin/mã giảm khi chưa có. `database/db.json` là dữ liệu giả đầy đủ 8 bảng, gồm khách mẫu, giỏ, hai đơn và đánh giá của đơn hoàn tất. `database/import-json.php` nhập JSON vào CSDL demo riêng, dùng prepared statements và transaction; từ chối ghi đè dữ liệu, giữ nguyên cấu hình web.

Đã nhập demo vào `chillora_demo_du_an_01`. Web trên máy vẫn dùng `chillora_du_an_01`. Khi cần xem dữ liệu mẫu trên web, đổi `dbname` trong `app/config.php` theo hướng dẫn.

## 2. Giao diện User, layout chung cho MVC

Entry `index.php` → `ShopController` → `BaseController` → `app/Views/shop/`. Head/header/footer/dialog đã tách file riêng, giữ logo và giao diện Chillora. `shop.js` quản lý nội dung trang bên trong `#app`. Product đọc qua ProductController/ProductModel; chi tiết, danh mục, từ khóa, số người và thời gian đều lấy kết quả máy chủ.

## 3. Giao diện Admin, layout chung cho MVC

Entry `admin.php` → `AdminController` → `app/Views/admin/`. Sidebar/topbar/dialog đã tách; danh sách tab truyền từ PHP vào template. `admin.js` dùng lại template khi đổi tab, dữ liệu lấy từ API kiểm tra vai trò Admin. Có view sản phẩm, danh mục, người dùng, đơn, mã giảm và tổng quan.

## Kiểm chứng và giới hạn

Đã kiểm tra API/MySQL và trình duyệt: đăng ký/đăng nhập, lưu giỏ, áp mã, chốt đơn, cập nhật trạng thái Admin, tạo/sửa đánh giá sau mua; tìm kiếm, giao diện nhỏ và ảnh không báo lỗi JS. Có test đi kèm cho layout/Product MVC và importer JSON. Các lần test nghiệp vụ chỉ dọn dữ liệu QA do chính lần kiểm tra tạo.

Ba nhiệm vụ GĐ1 trên đã thực hiện. Bảng 19 nhiệm vụ GĐ2 là phân công bàn giao, chưa xác nhận hoàn thành toàn bộ. User/Cart/Order chưa tách đủ Model/Controller riêng; Product Admin đang nhận đường dẫn ảnh, chưa xử lý upload/xóa file ảnh. Bản backup hai người có cùng phạm vi chức năng này.

Bản dự phòng trước khi tách MVC và bản hai người nằm trong `backups/` trên máy, bị loại khỏi Git. Bản chính là ba người. Không tự dùng bản hai người thay cho main vì chưa có thông báo Tuấn Kiệt trễ.
