# Phân trang Shop

Kỳ Anh: mỗi trang tối đa 9 sản phẩm, phân sau tìm kiếm/lọc/sắp xếp và lọc yêu thích. `shop.js::shop()` tính số trang và cắt danh sách; `shopPagination()` tạo liên kết Trước/Sau/số trang. URL `#shop?page=2` giữ bộ lọc và dùng được khi tải lại/Back. Đổi bộ lọc hoặc sắp xếp về trang đầu; trang vượt giới hạn tự về trang cuối hợp lệ. Trang rỗng không có điều hướng.

Chỉ đổi View; không thay API, DB hoặc bố cục trang chủ. CSS Shop giữ 3 cột trên desktop để thành lưới 3 × 3; điện thoại giữ bố cục hiện có. Kiểm tra bằng `tests/check-shop-pagination.cjs` với CHILLORA_TEST_URL và Playwright Core, chỉ đọc dữ liệu.
