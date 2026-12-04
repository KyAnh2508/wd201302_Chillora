# Các PR của Kỳ Anh — GĐ 2 và GĐ 3

Theo file phân công **2 người** người dùng gửi ngày 04/12/2026. Trong phạm vi từ buổi 8 đến hết GĐ 3, phần Kỳ Anh là 4 View GĐ 2, View giỏ/đặt hàng/lịch sử/xem đơn Admin, kiểm thử User và đóng gói XAMPP. Document chương 4–6 và slide được hoãn. Backend và kiểm thử Admin vẫn theo phần Võ Dũng; không đổi người phụ trách trong sheet.

| PR | Tính năng | Nhánh | Base lúc mở | Dòng sheet |
|---|---|---|---|---|
| [#30](https://github.com/KyAnh2508/wd201302_Chillora/pull/30) | View trang chủ | `ky-anh-view-trang-chu` | `main` | 18 |
| [#31](https://github.com/KyAnh2508/wd201302_Chillora/pull/31) | View trang chi tiết | `ky-anh-view-trang-chi-tiet` | `ky-anh-view-trang-chu` | 19 |
| [#32](https://github.com/KyAnh2508/wd201302_Chillora/pull/32) | View trang Admin | `ky-anh-view-trang-admin` | `ky-anh-view-trang-chi-tiet` | 20 |
| [#33](https://github.com/KyAnh2508/wd201302_Chillora/pull/33) | View trang sản phẩm | `ky-anh-view-trang-san-pham` | `ky-anh-view-trang-admin` | 21 |
| [#34](https://github.com/KyAnh2508/wd201302_Chillora/pull/34) | View giỏ hàng | `ky-anh-view-gio-hang` | `ky-anh-view-trang-san-pham` | 35 |
| [#35](https://github.com/KyAnh2508/wd201302_Chillora/pull/35) | Trang đặt hàng — thông tin người đặt | `ky-anh-trang-dat-hang` | `ky-anh-view-gio-hang` | 36 |
| [#36](https://github.com/KyAnh2508/wd201302_Chillora/pull/36) | Hiển thị lịch sử đơn ở User | `ky-anh-lich-su-don-hang` | `ky-anh-trang-dat-hang` | 39 |
| [#37](https://github.com/KyAnh2508/wd201302_Chillora/pull/37) | Hiển thị thông tin đơn ở Admin | `ky-anh-xem-don-admin` | `ky-anh-lich-su-don-hang` | 40 |
| [#38](https://github.com/KyAnh2508/wd201302_Chillora/pull/38) | Kiểm thử trang User | `ky-anh-kiem-thu-user` | `ky-anh-xem-don-admin` | 43 |
| [#39](https://github.com/KyAnh2508/wd201302_Chillora/pull/39) | Đóng gói chạy XAMPP | `ky-anh-dong-goi-xampp` | `ky-anh-kiem-thu-user` | 45 |

Mỗi PR chỉ có diff của tính năng đó so với nhánh ngay trước, theo cách các PR backend của Dũng đang nối với nhau. Không gộp chúng vào một PR lớn. PR #1 gộp bốn View trước đây đã được thay bằng #30–#33; giữ lại nhánh cũ để đối chiếu.

## Cách merge chuỗi vào main

1. Review/merge #30 vào main bằng **Create a merge commit** để giữ ancestry của chuỗi.
2. Với #31, sau khi #30 đã vào main, đổi **base** từ nhánh View trang chủ sang **main**, kiểm tra diff còn riêng View chi tiết rồi merge.
3. Tiếp tục như vậy cho #32 → #39: chỉ đổi base PR tiếp theo về main khi PR đứng trước đã merge. Không bấm merge một PR vào nhánh tính năng cũ rồi tưởng rằng nó đã vào main. Không squash/rebase chuỗi khi chưa đồng bộ lại các nhánh phụ thuộc.
4. Các PR của Võ Dũng có phụ thuộc riêng; xem [báo cáo backend](KIEM-TRA-BACKEND-VO-DUNG.md) trước khi ghép. Có hai vùng xung đột đã xác định và đã giải quyết trong bản thử local. Không có backend nào được tự merge lên GitHub.

## Kiểm tra và bàn giao

- Frontend hoàn chỉnh: kiểm tra trình duyệt desktop/mobile và luồng ghi dữ liệu demo đã đạt.
- Frontend + 28 PR backend ghép local: cùng bộ test đã đạt các ca chính, không phát sinh lỗi JavaScript.
- ZIP: giải nén vào thư mục mới, kiểm SHA-256, seed DB riêng, chạy Apache/PHP XAMPP với .htaccess thực và kiểm tra View/API/URL cũ/thư mục riêng; đạt.
- Một lỗi backend đã xác nhận: thay ảnh upload chưa dọn ảnh cũ. Chi tiết tái hiện và hướng sửa trong báo cáo backend; chưa sửa đè code của Dũng.

Từng tính năng có file hướng dẫn ở [features/](features/). File Excel nguồn, sơ đồ, cấu hình máy và backup không đưa vào các PR mới. Các checklist/phân công cũ trong repo giữ làm nguồn tham khảo; bảng này ghi kết quả thực hiện của lượt mới theo sheet hai người.
