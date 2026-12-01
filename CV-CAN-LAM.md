# CV CẦN LÀM — CHILLORA

Nguồn mới nhất: **WD21302 (1).xlsx → BeeStore**, cột **E: Phụ trách chính**, **F: Trạng thái**. Các ô trạng thái trống được xem là chưa làm. Dòng “cả nhóm” là việc chung. Trạng thái ở đây ghi theo sheet, chưa thay thế việc kiểm tra mã nguồn/triển khai.

Bản hiện có đã được đưa lên `main` của `KyAnh2508/wd201302_Chillora`, loại sơ đồ/backup/cấu hình máy. Bốn View GĐ 2 đã được hoàn thiện và kiểm tra trên nhánh `pr/ky-anh-gd2`; xem [bàn giao GĐ 2](docs/BAN-GIAO-GD2-KY-ANH.md). File Excel và snapshot nguồn giữ nguyên trạng thái ban đầu; các dấu tích bốn View dưới đây ghi kết quả thực hiện sau đó.

> Phạm vi thực hiện hiện tại: **chỉ GĐ 2**. Các việc Kỳ Anh nhận từ ô trống là dòng **32, 33, 34, 35** (View trang chủ, chi tiết, Admin, sản phẩm). GĐ 3 giữ trong tài liệu để tham khảo, chưa triển khai ở lượt này.

## Kỳ Anh

### GĐ 2

- [x] **Dòng 20 — Tạo repo, khung MVC, .gitignore, .htaccess; push main** — Hoàn thành
- [x] **Dòng 21 — Viết class Database kết nối PDO** — Hoàn thành
- [x] **Dòng 22 — Kéo main, tạo branch** — Hoàn thành
- [x] **Dòng 32 — View trang chủ** — Đã kiểm tra trên trình duyệt
- [x] **Dòng 33 — View trang chi tiết** — Đã kiểm tra trên trình duyệt
- [x] **Dòng 34 — View trang Admin** — Đã kiểm tra trên trình duyệt
- [x] **Dòng 35 — View trang sản phẩm** — Đã kiểm tra trên trình duyệt

### GĐ 3

- [ ] **Dòng 50 — Hiển thị sản phẩm, thông tin người đặt**
- [ ] **Dòng 51 — View giỏ hàng**
- [ ] **Dòng 54 — Hiển thị lịch sử đơn ở User**
- [ ] **Dòng 55 — Hiển thị thông tin đơn ở Admin**
- [ ] **Dòng 58 — Kiểm thử trang User**
- [ ] **Dòng 59 — Kiểm thử trang Admin**
- [ ] **Dòng 60 — Triển khai hosting**

## Võ Dũng

### GĐ 2

- [ ] **Dòng 23 — Viết Model, Controller cho Product**
- [ ] **Dòng 24 — Viết Model, Controller cho Category**
- [ ] **Dòng 26 — Viết Model, Controller cho Cart**
- [ ] **Dòng 27 — Viết Model, Controller cho Order**
- [ ] **Dòng 30 — Lấy chi tiết, lấy theo danh mục**
- [ ] **Dòng 31 — Tìm kiếm, lọc sản phẩm**
- [ ] **Dòng 36 — Thêm Product, xử lý file ảnh**
- [ ] **Dòng 37 — Thêm Category**
- [ ] **Dòng 39 — Xóa/ẩn Product, xử lý file ảnh**
- [ ] **Dòng 40 — Xóa Category**
- [ ] **Dòng 41 — Sửa Product, xử lý file ảnh**
- [ ] **Dòng 42 — Sửa Category**

### GĐ 3

- [ ] **Dòng 53 — Tạo đơn hàng, kiểm tra điều kiện**
- [ ] **Dòng 56 — Xác nhận, hoàn tất, hủy đơn**
- [ ] **Dòng 62 — Làm slide báo cáo**

## Tuấn Kiệt

### GĐ 2

- [ ] **Dòng 25 — Viết Model, Controller cho User**
- [ ] **Dòng 28 — Viết Model, Controller cho mã giảm giá**
- [ ] **Dòng 29 — Viết Model, Controller cho đánh giá**
- [ ] **Dòng 38 — Đăng ký**
- [ ] **Dòng 43 — Đăng nhập, phân quyền**
- [ ] **Dòng 44 — Đăng xuất**
- [ ] **Dòng 45 — Xem, khóa/mở tài khoản**

### GĐ 3

- [ ] **Dòng 46 — Thêm sản phẩm vào giỏ**
- [ ] **Dòng 47 — Tăng/giảm số lượng, xóa sản phẩm**
- [ ] **Dòng 48 — Lưu, gộp giỏ khi đăng nhập**
- [ ] **Dòng 52 — Áp mã, kiểm tra và quản lý mã**
- [ ] **Dòng 57 — Đánh giá, sửa đánh giá sau mua**

## Cả nhóm

- [ ] **Dòng 61 — Viết document chương 4, 5, 6**. Kỳ Anh cung cấp phần giao diện/kiểm thử của mình, hai bạn cung cấp phần backend tương ứng.

## Dòng chưa có người phụ trách

- Dòng 49: View giỏ hàng. Giữ nguyên việc chưa phân công; không tự gán cho Kỳ Anh.

Dòng 49 và 51 cùng ghi View giỏ hàng; dòng 51 đã giao Kỳ Anh. Khi triển khai chỉ tạo một chức năng, không nhân đôi giao diện.

## Vị trí triển khai phần Kỳ Anh

- Trang chủ, sản phẩm, chi tiết, giỏ, đặt hàng, lịch sử: `shop.js`, `app/Views/shop/`, `style.css`; nhận dữ liệu qua `api-client.js` và API PHP.
- View Admin và xem đơn: `admin.js`, `app/Views/admin/`; quyền và nghiệp vụ vẫn kiểm tra ở máy chủ.
- Kiểm thử: `tests/` và các luồng User/Admin trong trình duyệt.
- Hosting: theo dòng 60 của bản mới; cần môi trường hỗ trợ PHP/MySQL và cấu hình triển khai phù hợp.
- Document chương 4–6: làm phần giao diện, tích hợp, kiểm thử và triển khai thuộc trách nhiệm của mình.

Các file chi tiết trong `docs/ke-hoach/` trước bản mới được giữ làm tham khảo. Bản phân công trong file này và snapshot BeeStore mới là nguồn hiện hành.
