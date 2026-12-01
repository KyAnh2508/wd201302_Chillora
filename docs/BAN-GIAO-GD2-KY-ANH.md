# Bàn giao GĐ 2 — Kỳ Anh

Theo `WD21302 (1).xlsx`, tab BeeStore, bốn ô trạng thái trống của Kỳ Anh thuộc GĐ 2 là dòng 32–35. Bản nền được push lên `main` trước khi thực hiện phần hoàn thiện này; thay đổi ở nhánh `pr/ky-anh-gd2` để review qua PR vào `main`.

| Dòng | Việc | Kết quả trên nhánh |
|---|---|---|
| 32 | View trang chủ | Logo/giao diện Chillora, danh mục và sản phẩm nổi bật từ MySQL qua API; trạng thái tải/lỗi, menu đang chọn |
| 33 | View trang chi tiết | Tên, giá, ảnh, mô tả, thông số, vùng đánh giá và sản phẩm gợi ý; xử lý ID không tồn tại, ảnh lỗi, tiêu đề trang |
| 34 | View Admin | Layout/sidebar dùng chung; bảng/form sản phẩm, danh mục, khách hàng; tìm tên sản phẩm, tên/email khách; trạng thái chờ/lỗi/thử lại; bố cục điện thoại |
| 35 | View trang sản phẩm | Thẻ sản phẩm, danh mục/từ khóa/số người/thời gian/sắp xếp; giữ bộ lọc trên URL, kết quả rỗng, tải/lỗi/thử lại |

Các View đã có nền tảng từ giao diện được cung cấp; đợt này rà tích hợp và hoàn thiện việc hiển thị, không viết lại thiết kế. PHP cấp layout; `shop.js`/`admin.js` dựng nội dung từ API. Ví dụ: `#shop` → `shop()` → `api('/products?...')` → ProductController → ProductModel → JSON → `grid()` → `#app`. Giải thích từng file và comment phụ trách ở [hướng dẫn code](HUONG-DAN-CODE.md).

Thay đổi nằm ở `shop.js`, `admin.js`, `style.css`, các page/partial trong `app/Views/`. API, cấu trúc DB và dữ liệu nghiệp vụ không đổi. Giỏ, đặt hàng, mã giảm giá, đánh giá và tab đơn hàng vốn đã có trong bản nền; việc hoàn thiện backend của các bạn và việc GĐ 3 không được tự đánh dấu hoàn thành.

Đã kiểm tra:

- `php tests/check-mvc.php`: layout User/Admin, URL cũ, Product/API, bộ lọc, quyền đọc và thư mục riêng.
- `node --check shop.js`, `node --check admin.js`: cú pháp JavaScript.
- PHP lint các page/partial đã sửa.
- `tests/check-gd2-views.cjs`: mở bốn View ở 1440px/390px; tìm/lọc, danh mục, sắp xếp, kết quả rỗng, ID sai, ảnh dự phòng; giả lập lỗi API và thử lại; chuyển trang/tab khi phản hồi chậm; không có lỗi JavaScript hoặc tràn ngang toàn trang. Menu/bảng Admin có thể cuộn ngang trong vùng riêng trên điện thoại.
- Xem ảnh chụp trang chủ, sản phẩm, chi tiết, Admin để kiểm tra bố cục và logo. Test trình duyệt chỉ đọc dữ liệu và đăng nhập demo, không thêm/xóa đơn hay tài khoản.

Cách chạy test trình duyệt và biến cấu hình nằm ở mục 12 trong hướng dẫn code. Dữ liệu kiểm tra cần có sản phẩm/danh mục và tài khoản Admin demo hoặc tài khoản kiểm thử được cấu hình qua biến môi trường.

Excel và snapshot phân công nguồn không bị sửa. `CV-CAN-LAM.md` ghi dấu tích kết quả bốn View trên nhánh này để phân biệt với trạng thái lúc nhận sheet. Sơ đồ, bản backup hai người và cấu hình máy vẫn chỉ lưu local, không có trong Git.
