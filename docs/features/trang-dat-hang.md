# Trang đặt hàng — Kỳ Anh

Sheet 2 người dòng 36. View nhận sản phẩm/giá từ catalog, người đặt từ /me. Form giữ dữ liệu khi API lỗi, kiểm tra liên hệ, khóa nút khi gửi; API nhận ID/số lượng/mã và expected_total để tự tính giá. Khi 409, tải lại báo giá và yêu cầu người dùng xác nhận lại, không tự gửi đơn lần hai. Chuyển trang khi đang gửi không bị màn hình thành công cũ ghi đè. Áp/bỏ mã chỉ cập nhật phần tóm tắt.
