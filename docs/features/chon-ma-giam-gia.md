# Chọn voucher và giới hạn theo tài khoản

Phụ trách: Kỳ Anh. Giỏ hàng giữ tiêu đề **Đơn hàng**; chỉ hiện một dòng **Mã giảm giá / Chọn mã giảm giá**. Bấm vào mới mở bảng voucher; trên điện thoại bảng mở ở dưới màn hình.

- `shop.js`: `couponPanel()` tạo dòng chọn mã. `openCoupons()` mở hộp thoại, `loadCouponOptions()` tải mã, `paintCouponChoices()` vẽ thẻ voucher và radio. `couponDraft` là lựa chọn nháp; chỉ bấm **Áp dụng** mới kiểm tra và cập nhật mã/tổng tiền. **Hủy**, nút đóng hoặc Escape giữ mã cũ. Có lựa chọn **Không dùng mã giảm giá**; đổi số lượng giỏ kiểm tra lại mã đã áp.
- `app/Controllers/ApiController.php`: `POST /api/coupons/available` tính giá từ MySQL qua `pricedItems()`, truyền ID tài khoản trong phiên tới `AvailableCoupons::forCart()`. ID do trình duyệt gửi không được dùng để tính lượt.
- `app/Support/AvailableCoupons.php`: đọc mã và lượt dùng của **tài khoản hiện tại**; gọi chung `discount()` với bước áp mã/tạo đơn. Mã dùng được xếp trước, mức giảm cao hơn xếp trên. Mã chưa đủ điều kiện được tách nhóm, nêu lý do, khóa radio; mã tắt/hết hạn không hiện.
- `app/Support/api_helpers.php`: `gioi_han_luot` là giới hạn trên **mỗi tài khoản**. Đếm đơn cùng `id_ma_giam_gia` và `id_nguoi_dung`, bỏ `da_huy`. Ví dụ mã giới hạn 1: A dùng 1 lần thì A hết lượt, B vẫn dùng được 1 lần. Tạo đơn kiểm tra lại dưới transaction/khóa hiện có; hủy đơn trả lượt về tài khoản đó.
- Khách chưa đăng nhập xem/chọn trước mã và giới hạn mỗi tài khoản; lượt đã dùng chỉ hiện sau đăng nhập. Đặt hàng luôn cần đăng nhập và kiểm tra lại lượt của tài khoản. Danh sách không giữ chỗ lượt.
- `admin.js`: trường **Lượt mỗi tài khoản**, mặc định mã mới là 1; nhập 0 tương ứng không giới hạn. Thống kê tổng lượt tách rõ với mức mỗi tài khoản. Khi sửa mã, backend đối chiếu số lượt cao nhất của một tài khoản, không dùng tổng lượt mọi người để chặn sửa.
- `style.css`: thẻ voucher, radio, bảng chọn cuộn, chân bảng giữ nút áp dụng, bảng dưới màn hình điện thoại. Không trải danh sách mã dài trên giỏ/đặt hàng.

Không đổi cấu trúc bảng hay reset DB. Giá trị cũ trong `gioi_han_luot` được giữ và có nghĩa theo từng tài khoản; ví dụ 100 là 100 lượt/tài khoản. Admin có thể sửa mức phù hợp, như 1 lượt/tài khoản. Bảng `don_hang` đã có đủ quan hệ để đếm, không cần bảng lưu mã riêng.

Kiểm thử:

- `tests/check-coupon-options.php`: tạo/dọn DB tên ngẫu nhiên; điều kiện, hạn/lượt, hai tài khoản độc lập, hủy đơn trả lượt, mức giảm tối đa.
- `tests/check-coupons.cjs`: giỏ gọn, mở bảng, chọn nháp/áp dụng/hủy/đổi/bỏ mã, phản hồi chậm, thiếu điều kiện, lỗi/rỗng/tải lại và mobile; dùng catalog mẫu với UNO, CHILL10/CHILL50.
- `tests/check-coupon-accounts.cjs`: chỉ chạy với `CHILLORA_WRITE_TESTS=1` trên DB demo riêng. Qua API thật: A/B cùng dùng mã giới hạn 1, chặn A dùng lần hai/giả ID, sửa mức theo tài khoản dù tổng lượt lớn hơn, hủy đơn A không trả nhầm lượt B.
- `tests/check-user.cjs`: kiểm tra bảng mã trong luồng giỏ → đăng ký → đặt hàng → Admin hoàn tất → đánh giá. Các bài có ghi dữ liệu chỉ chạy trên DB thử riêng.
