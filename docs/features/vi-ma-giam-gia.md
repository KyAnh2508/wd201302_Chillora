# Ví mã giảm giá và mã thưởng cho lần mua sau

Phụ trách: Kỳ Anh. Mỗi tài khoản có số lượng riêng cho từng mã. Không có trần 100 lượt toàn cửa hàng hoặc trần dùng suốt đời. Dùng một lần trừ một lượt; mua đủ điều kiện, hoàn tất đơn thì nhận thêm để dùng ở lần sau.

## Thiết lập trong Admin

Ở Mã giảm giá, mỗi mã có mức giảm, điều kiện áp mã, thời hạn và ba cấu hình ví:

- **Lượt ban đầu cho mỗi tài khoản**: cấp một lần khi tài khoản mở ví/gặp mã lần đầu. Có thể đặt 0 nếu mã chỉ nhận qua mua hàng. Thay mức này chỉ áp dụng ví chưa cấp, không tự cộng lại ví cũ.
- **Mức đơn hoàn tất để nhận thêm**: tính theo tổng tiền thực trả **sau giảm giá**, của một đơn; 0 là tắt chương trình nhận thêm.
- **Số lượt tặng mỗi đơn đủ điều kiện**: cộng một lần khi đơn chuyển sang Hoàn tất. Không nhân theo số lần vượt mức và không cộng khi chỉ đặt/xác nhận đơn.

Mẫu: CHILL10 giảm 10%, tối đa 100.000đ cho đơn từ 300.000đ; mỗi tài khoản nhận ban đầu 1 lượt. Đơn hoàn tất có tổng thực trả từ 500.000đ nhận thêm 1 lượt CHILL10. CHILL50 có 1 lượt ban đầu, chưa bật nhận thêm. Admin có thể đổi mức mua, mức giảm và số lượt tặng.

## Luồng và vị trí code

1. `shop.js` gọi `GET /api/coupons/wallet` để hiển thị số lượt và cách nhận thêm trong tài khoản. Giỏ/đặt hàng giữ bảng chọn voucher, lấy `POST /api/coupons/available`; không trải danh sách dài trên giỏ.
2. `AvailableCoupons.php` đọc cấu hình và `VoucherWallet::balance()` của đúng người đăng nhập. Khách chỉ xem trước điều kiện; đặt hàng cần đăng nhập và có lượt thật.
3. `CouponController::discount()` kiểm tra thời hạn, mức đơn và số dư ví qua `CouponModel` và `VoucherWallet`. Controller/Model tiếp nối phần mã giảm giá của Tuấn Kiệt (#55); helper không giữ bản validate thứ hai. Giá/ID chủ ví không lấy từ dữ liệu trình duyệt tự khai.
4. `ApiController.php` tạo đơn trong transaction, kiểm tra mã dưới khóa hiện có rồi gọi `VoucherWallet::spend()` sau khi có ID đơn. Nếu tạo đơn lỗi/rollback, không mất lượt.
5. Admin đổi trạng thái đơn gọi `VoucherWallet::onStatus()` cùng transaction. Hủy đơn hoàn đúng lượt đã trừ; hoàn tất đơn đủ mức nhận lượt thưởng. Khóa nguồn duy nhất ngăn cộng/trừ/hoàn trùng khi gửi lại yêu cầu.
6. `admin.js` quản lý chính sách ví; `style.css` hiển thị số lượng, cách nhận thêm và nút làm mới ví.

## Dữ liệu và nâng cấp

`ma_giam_gia` thêm `luot_ban_dau`, `nguong_nhan`, `luot_thuong`. Cột `gioi_han_luot` cũ giữ tương thích dữ liệu, không dùng để chặn mã nữa.

Bảng mới `bien_dong_ma` là sổ cộng/trừ: nguồn sự kiện (PK), tài khoản (FK), mã (FK), đơn nguồn (FK), loại, số lượt có dấu và ngày ghi. Số dư bằng tổng lượt ban đầu + thưởng + hoàn − đã dùng. Nguồn ban đầu duy nhất theo tài khoản/mã; nguồn dùng/hoàn/thưởng duy nhất theo đơn. Số lượt đã thưởng được lưu, không tính lại lịch sử khi Admin sửa quy tắc.

- Cài mới: `php database/setup.php`, hoặc import fixture bằng `database/import-json.php`, tự tạo đủ **9 bảng/68 cột** qua schema và migration ví.
- DB đang dùng: trước khi bật source mới, chạy `php database/migrate-voucher-wallet.php` bằng PHP XAMPP. Chạy lại an toàn, không đổi/xóa đơn, tài khoản, sản phẩm. Không tự thưởng hồi tố cho các đơn đã hoàn tất trước nâng cấp.
- Ví mới khởi đầu theo cấu hình mặc định 1 lượt; số 100 cũ không trở thành 100 mã. Những lượt đã dùng trước khi có sổ ví không bị trừ lại vào ví mới. Mã đã phát vào ví giữ lịch sử; dùng Tắt thay vì xóa.
- DB cũ chỉ bổ sung cấu trúc, không tự bật chiến dịch thưởng. Bản preview demo đã bật mẫu CHILL10 500.000đ/1 lượt; máy khác bật quy tắc trong Admin nếu cần.

Dùng PHP của XAMPP và cấu hình DB như CHAY-XAMPP.txt. Không đưa app/config.php hoặc backup lên Git. ERD cũ được giữ nguyên, không thêm file sơ đồ vào PR.

## Kiểm tra

- `check-voucher-wallet.cjs`: đơn chưa hoàn tất không nhận thưởng; nhận/thưởng dồn nhiều lần, chỉ chủ đơn được nhận; hủy hoàn lượt; không cộng/hoàn trùng; tạo đơn lỗi không mất lượt; tính mức theo tiền sau giảm; hai phiên không chi vượt ví. Chỉ chạy `CHILLORA_WRITE_TESTS=1` trên DB demo riêng.
- `check-voucher-migration.php`: nâng cấp DB cũ/lặp an toàn, giữ dữ liệu và không thưởng hồi tố, không biến số 100 cũ thành số dư.
- `check-coupon-options.php`, `check-coupon-accounts.cjs`, `check-coupons.cjs`, `check-user.cjs`: điều kiện/quyền, ví riêng, bảng chọn voucher và toàn luồng mua/đánh giá.
- `check-fixture.php`: fixture 9 bảng/68 cột, PK/FK, tổng tiền, rollback và chặn ghi đè.

Phần tích hợp 05/12: `AvailableCoupons`, API check/tạo đơn và Admin cùng gọi `CouponController`; cấu hình `initial/earn_min/earn_qty` lưu qua `CouponModel`. Sửa cùng nhánh `ky-anh-vi-ma-giam-gia`/PR #53.
