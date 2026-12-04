# Chọn voucher

Phụ trách: Kỳ Anh. Giỏ hàng đổi “Tóm tắt” thành **Đơn hàng** và chỉ hiện dòng **Mã giảm giá / Chọn mã giảm giá**. Bấm vào mở hộp thoại voucher; điện thoại mở bảng ở dưới màn hình.

`shop.js`: `couponPanel()` tạo dòng chọn; `openCoupons()` mở bảng; `loadCouponOptions()` tải mã; `paintCouponChoices()` vẽ thẻ/radio. `couponDraft` chỉ là lựa chọn nháp. Bấm **Áp dụng** mới kiểm tra và đổi mã/tổng tiền; **Hủy**, đóng hoặc Escape giữ mã cũ. Có lựa chọn Không dùng mã; đổi số lượng giỏ kiểm tra lại mã đang áp.

Mỗi thẻ ghi mức giảm, đơn tối thiểu, hạn, **số lượt trong ví** và **cách nhận thêm**. Mã dùng được xếp trước; mã thiếu điều kiện/số dư hiện lý do và khóa lựa chọn. API tính giá thật từ DB, không tin tổng tiền/ID tài khoản do trình duyệt tự gửi. Lúc tạo đơn vẫn kiểm tra lại số dư và điều kiện.

Số lượt nay là số mã đang sở hữu, có thể nhận thêm qua các đơn hoàn tất đủ điều kiện. Xem [ví mã giảm giá](vi-ma-giam-gia.md) để nâng cấp DB, cài quy tắc trong Admin và theo dõi cộng/trừ/hoàn lượt. Cách giới hạn lượt suốt đời đã được thay bằng ví mã.

Kiểm tra: `tests/check-coupons.cjs` kiểm tra giỏ gọn, chọn nháp/áp dụng/hủy/đổi/bỏ mã, phản hồi chậm, lỗi/rỗng/tải lại và mobile. `tests/check-user.cjs` kiểm tra bảng chọn trong toàn luồng mua; các bài ghi dữ liệu chỉ dùng DB demo riêng.
