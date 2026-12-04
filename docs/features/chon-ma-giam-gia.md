# Chọn mã giảm giá trong giỏ hàng

Phụ trách: Kỳ Anh. Trang giỏ đổi tiêu đề phần tổng tiền thành **Đơn hàng**. Giỏ và trang đặt hàng dùng cùng danh sách mã để chọn trực tiếp, không nhập mã thủ công.

- `shop.js`: `couponPanel()` tạo vùng mã; `bindCoupon()` tải danh sách; `paintCouponChoices()` hiện điều kiện và nút chọn. Chọn/đổi/bỏ mã cập nhật tổng tiền; đổi số lượng kiểm tra lại mã đang chọn.
- `app/Controllers/ApiController.php`: `POST /api/coupons/available` nhận ID/số lượng, gọi `pricedItems()` tính giá từ MySQL, rồi gọi `app/Support/AvailableCoupons.php`.
- `AvailableCoupons::forCart()`: đọc `ma_giam_gia`, gọi chung `discount()` với bước áp mã/chốt đơn. Chỉ công khai mã đang bật và chưa hết hạn; mã chưa đến giờ, chưa đạt đơn tối thiểu hoặc hết lượt hiện lý do và khóa nút chọn. Ưu tiên mã dùng được, giảm nhiều hơn.
- Số lần sử dụng tính **tổng trên toàn mã**, bằng số đơn có mã và trạng thái khác `da_huy`. Hiện “Đã dùng X/Y lượt · Còn Z lượt”; nếu không đặt giới hạn thì hiện số đã dùng và “Không giới hạn”. Không thêm giới hạn riêng theo tài khoản.
- `POST /api/coupons/check` và bước tạo đơn vẫn kiểm tra lại điều kiện/giá/lượt tại thời điểm gửi. Danh sách chỉ để lựa chọn, không giữ chỗ lượt sử dụng. Admin tiếp tục thêm/sửa mã và số lượt theo tính năng có sẵn.
- `style.css`: thẻ mã, trạng thái được chọn/chưa đủ điều kiện, vùng cuộn khi nhiều mã; dùng chung giỏ và đặt hàng.

Không cần đổi schema, tạo mã khuyến mãi mới hoặc cập nhật dữ liệu cũ.

Kiểm thử: `tests/check-coupon-options.php` dùng DB tên ngẫu nhiên, kiểm tra thời gian, mức đơn, số lượt, đơn hủy, mã tắt/hết hạn và giới hạn giảm. `tests/check-coupons.cjs` dùng demo `CHILL10`/`CHILL50` và UNO để kiểm tra chọn/đổi/bỏ mã, giỏ giảm dưới điều kiện, bỏ mã khi phản hồi chậm, lỗi/tải lại và mobile. `tests/check-user.cjs` dùng nút chọn mã trong luồng đặt hàng.
