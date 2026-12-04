# Bộ 50 sản phẩm Chillora

`database/db.json` hiện có **50 sản phẩm**, giữ 5 món ban đầu và bổ sung 45 món mới. Các dòng đơn, chi tiết đơn, giỏ và đánh giá mẫu cũ giữ nguyên PK/FK; schema hiện có 9 bảng/68 cột sau khi bổ sung ví mã.

| Danh mục | Số sản phẩm |
|---|---:|
| Chiến thuật | 8 |
| Thẻ bài | 8 |
| Hội nhóm | 8 |
| Gia đình | 9 |
| Hợp tác | 8 |
| Bản mở rộng | 9 |
| Tổng | 50 |

Có các sản phẩm chơi hai người, nhóm đông, hợp tác, suy luận, xếp gạch, quản lý tài nguyên và đánh bài. Các bản mở rộng ghi rõ game gốc cần dùng trong mô tả; game gốc tương ứng cũng có trong bộ mẫu. Giá và thông số phục vụ kiểm thử, cần kiểm tra phiên bản thực tế trước khi dùng làm catalog bán hàng.

Cả 50 sản phẩm dùng link HTTPS ảnh hộp game thật từ nhà phát hành hoặc cửa hàng Board Game. `database/product-images.json` ghi URL, trang nguồn, tên phiên bản ảnh và kích thước gốc đã kiểm tra (cạnh dài 1.000–3.003 px). Ví dụ CATAN 2.000 × 2.000, UNO 3.000 × 3.000, Sky Team 2.176 × 3.003. Một số ảnh là bản tái bản/phiên bản khu vực; xem `source_product_title` khi đối chiếu sản phẩm thực tế. Không tải file ảnh về dự án. Cần Internet để tải ảnh; giao diện có ảnh dự phòng khi nguồn ngoài lỗi. SVG cũ giữ lại để DB chưa cập nhật vẫn hiển thị.

## Đưa dữ liệu vào MySQL

- Máy mới: `php database/setup.php` tạo schema và bổ sung catalog tới 50, sau đó tạo Admin/mã mẫu nếu còn thiếu.
- Web đã có DB/schema: `php database/seed-products.php` chỉ bổ sung các tên còn thiếu cho tới khi tổng số dòng sản phẩm là 50. Không ghi đè giá/ảnh/mô tả/ID của sản phẩm đã có; không thay tài khoản, giỏ, đơn hoặc đánh giá. Chạy lại không thêm trùng.
- Đổi ảnh mẫu cũ: `php database/update-product-images.php` chỉ cập nhật `anh_dai_dien` theo tên và đường dẫn ảnh mẫu cũ. Giữ giá, mô tả, PK/FK, đơn và ảnh do Admin tự thay. Chạy lại không đổi thêm. Máy mới seed/import JSON đã nhận URL ảnh mới sẵn.
- `php database/import-json.php` nhập bộ fixture 50 sản phẩm kèm đơn/đánh giá vào DB demo riêng như trước; từ chối ghi đè DB đã có dữ liệu.

Dùng PHP của XAMPP theo CHAY-XAMPP.txt. Các lệnh dùng CSDL trong `app/config.php` (hoặc config.example.php nếu chưa có file riêng). Seeder ánh xạ danh mục theo **tên**, không giả định DB hiện tại phải có đúng ID 1–6. Nếu DB đã có ít nhất 50 sản phẩm thì không thêm, không xóa để ép số lượng; sản phẩm bị ẩn cũng được tính vào tổng dòng.

Đã áp dụng trên bản local đang mở: thêm 45 từ tổng 5 lên **50**, đủ 6 danh mục và 9 mở rộng. File JSON và tài liệu được cập nhật trong nguồn để lần cài sau vẫn có bộ mẫu này. Sheet phân công không đổi.

## Kiểm tra

`tests/check-catalog.php` tạo DB test tên riêng rồi dọn đúng DB đó: 50 sản phẩm, 9 mở rộng; seed/đổi ảnh lặp an toàn; giữ giá, mô tả, ID, đơn và ảnh Admin tự sửa; ánh xạ theo tên dù ID khác. `tests/check-fixture.php` kiểm tra fixture 67 dòng qua 9 bảng và tính toàn vẹn dữ liệu. `tests/check-mvc.php`/trình duyệt kiểm tra catalog, tìm/lọc, ảnh và chi tiết sản phẩm mới.

Tham khảo quan hệ game gốc/bản mở rộng: [CATAN Seafarers](https://www.catan.com/seafarers), [CATAN Cities & Knights](https://www.catan.com/cities-knights), [Europa 1912](https://www.daysofwonder.com/game/ticket-to-ride-europa-1912/), [Wingspan European Expansion](https://europe.stonemaiergames.com/collections/wingspan/products/wingspan-european-expansion). Những nguồn này không phải nguồn giá mẫu trong dự án.
