# Bộ 50 sản phẩm Chillora

`database/db.json` hiện có **50 sản phẩm**, giữ 5 món ban đầu và bổ sung 45 món mới. Các dòng đơn, chi tiết đơn, giỏ và đánh giá mẫu cũ giữ nguyên PK/FK; schema vẫn 8 bảng/58 cột.

| Danh mục | Số sản phẩm |
|---|---:|
| Chiến thuật | 8 |
| Thẻ bài | 8 |
| Hội nhóm | 8 |
| Gia đình | 9 |
| Hợp tác | 8 |
| Bản mở rộng | 9 |
| Tổng | 50 |

Có các sản phẩm chơi hai người, nhóm đông, hợp tác, suy luận, xếp gạch, quản lý tài nguyên và đánh bài. Các bản mở rộng ghi rõ game gốc cần dùng trong mô tả; game gốc tương ứng cũng có trong bộ mẫu. Giá và thông số phục vụ kiểm thử, cần kiểm tra phiên bản thực tế trước khi dùng làm catalog bán hàng. 45 ảnh mới ở `assets/demo-products/` là SVG minh họa tự dựng có tên riêng, không phải ảnh hộp thương mại.

## Đưa dữ liệu vào MySQL

- Máy mới: `php database/setup.php` tạo schema và bổ sung catalog tới 50, sau đó tạo Admin/mã mẫu nếu còn thiếu.
- Web đã có DB/schema: `php database/seed-products.php` chỉ bổ sung các tên còn thiếu cho tới khi tổng số dòng sản phẩm là 50. Không ghi đè giá/ảnh/mô tả/ID của sản phẩm đã có; không thay tài khoản, giỏ, đơn hoặc đánh giá. Chạy lại không thêm trùng.
- `php database/import-json.php` nhập bộ fixture 50 sản phẩm kèm đơn/đánh giá vào DB demo riêng như trước; từ chối ghi đè DB đã có dữ liệu.

Dùng PHP của XAMPP theo CHAY-XAMPP.txt. Các lệnh dùng CSDL trong `app/config.php` (hoặc config.example.php nếu chưa có file riêng). Seeder ánh xạ danh mục theo **tên**, không giả định DB hiện tại phải có đúng ID 1–6. Nếu DB đã có ít nhất 50 sản phẩm thì không thêm, không xóa để ép số lượng; sản phẩm bị ẩn cũng được tính vào tổng dòng.

Đã áp dụng trên bản local đang mở: thêm 45 từ tổng 5 lên **50**, đủ 6 danh mục và 9 mở rộng. File JSON và tài liệu được cập nhật trong nguồn để lần cài sau vẫn có bộ mẫu này. Sheet phân công không đổi.

## Kiểm tra

`tests/check-catalog.php` tạo DB test tên riêng rồi dọn đúng DB đó: 50 sản phẩm, 9 mở rộng; chạy seed lặp không đổi dữ liệu; giữ sản phẩm/đơn đã có; danh mục có ID khác vẫn nối đúng. `tests/check-fixture.php` kiểm tra fixture 67 dòng qua 8 bảng và tính toàn vẹn dữ liệu. `tests/check-mvc.php`/trình duyệt kiểm tra catalog, tìm/lọc, ảnh và chi tiết sản phẩm mới.

Tham khảo quan hệ game gốc/bản mở rộng: [CATAN Seafarers](https://www.catan.com/seafarers), [CATAN Cities & Knights](https://www.catan.com/cities-knights), [Europa 1912](https://www.daysofwonder.com/game/ticket-to-ride-europa-1912/), [Wingspan European Expansion](https://europe.stonemaiergames.com/collections/wingspan/products/wingspan-european-expansion). Những nguồn này không phải nguồn giá mẫu trong dự án.
