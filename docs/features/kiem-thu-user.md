# Kiểm thử User — Kỳ Anh

Sheet 2 người dòng 43. Test ở `tests/check-user.cjs`, dùng Playwright và Chrome/Chromium; PHP website vẫn chạy bình thường không cần Node.

```sh
npm install --prefix /tmp/chillora-browser-qa playwright-core
NODE_PATH=/tmp/chillora-browser-qa/node_modules CHILLORA_TEST_URL=http://127.0.0.1:38942 CHILLORA_CHROME_PATH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" node tests/check-user.cjs
```

Mặc định chỉ kiểm tra View. Để chạy luồng đăng ký/giỏ/đặt đơn/Admin hoàn tất/đánh giá, dùng bản website trỏ tới **CSDL demo riêng**, seed bằng `database/import-json.php`, rồi thêm `CHILLORA_WRITE_TESTS=1`. Luồng này tạo tài khoản `userqa…@chillora.test`, đơn và đánh giá giả; không chạy trên dữ liệu dùng thật. `CHILLORA_SCREENSHOTS` chỉ thư mục lưu ảnh, mặc định không xuất ảnh.

Đã đạt trên môi trường riêng ngày 04/12/2026: tìm/lọc/sắp xếp, rỗng/ID sai, chuyển trang trong lúc API chậm; giỏ tăng/giảm, đăng ký, áp mã, nhập liên hệ sai; giá thay đổi 409 giữ form và yêu cầu xác nhận lại; bấm xác nhận hai lần chỉ tạo một đơn; lịch sử, Admin hoàn tất, đánh giá sau mua; nội dung được escape; desktop 1440px/mobile 390px không tràn toàn trang hoặc lỗi JavaScript.

Kiểm thử API và PHP: `tests/check-mvc.php`, `tests/check-admin.php` (PR #16 của Võ Dũng), PHP lint các module mới. Khi dùng PHP server kiểm thử thay Apache, có router riêng mô phỏng các URL cũ và chặn thư mục riêng; kết quả này không thay kiểm tra cấu hình Apache `.htaccess` trên máy nộp bài.
