# Bản tham khảo trước WD21302 (1).xlsx

Phân công cũ, xem CV-CAN-LAM.md ở gốc repo để biết phân công mới nhất.

# CV CẦN LÀM — CHILLORA

Bản chính **Kỳ Anh + Võ Dũng + Tuấn Kiệt**. Sheet chỉ để tích nhanh; file này ghi chi tiết công việc và điều kiện bàn giao theo từng người.

[Mở sheet phân công](https://docs.google.com/spreadsheets/d/1bFsvukilszKqc2mA5bzLlkzaR7yYXvfYeM6lg_SGEc0/edit). Sheet giữ cấu trúc mẫu BeeStore và các mục bổ sung cần thiết; mã G2/G3 bên dưới dùng để tra chi tiết.

Phân công hiện tại: **Kỳ Anh 21**, **Võ Dũng 21**, **Tuấn Kiệt 16** việc bắt buộc. Đây là số đầu mục, không phải tỷ lệ công sức. Tuấn Kiệt nhận trọn backend mã giảm giá cùng User/Auth/Cart/Review; Võ Dũng giữ Core/Catalog/Order. Hosting là tùy chọn, không tính vào 58 việc bắt buộc.

Website chạy local bằng XAMPP và lưu dữ liệu trong MySQL. Không bổ sung kho, giao vận hoặc thu tiền trực tuyến. Các ô bên dưới chưa đánh dấu hoàn thành; có code sẵn thì rà lại và kiểm tra trước khi tích.

Đường dẫn dưới đây gồm file hiện có và file cần tạo/tách theo module; không có nghĩa mọi lớp đã được viết. BaseModel/BaseController xây dùng chung, không chép lại một bản cho mỗi bảng.

> Sheet bám theo mẫu BeeStore: giữ 34 mục gốc, bổ sung 9 mục còn thiếu (43 dòng). Các mã bên dưới là phần triển khai chi tiết cho các dòng trong sheet.

## Kỳ Anh — Frontend, tích hợp, báo cáo

### GĐ 2

- [ ] **G2-01 — GitHub + khung MVC**. Repository, .gitignore, .htaccess, cấu trúc app/Core/Models/Controllers/Views; push khung đã rà soát lên main. Loại config máy và backup khỏi Git.

  **Vị trí / liên quan:** Gốc repo: `.gitignore`, `.htaccess`, `README.md`; branch/PR trên GitHub.

- [ ] **G2-03 — Branch + quy trình Git**. Mỗi người pull main, tạo branch theo module, commit phần đã kiểm tra, mở PR và xử lý xung đột; không cùng sửa một module tùy tiện.

  **Vị trí / liên quan:** Gốc repo: `.gitignore`, `.htaccess`, `README.md`; branch/PR trên GitHub.

- [ ] **G2-16 — View trang chủ**. Header/footer/dialog dùng chung; hiển thị danh mục, sản phẩm và liên kết đúng trang. Dữ liệu lấy từ API, không viết mảng sản phẩm cố định.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G2-17 — View chi tiết sản phẩm**. Ảnh, giá, thông số board game, mô tả và thêm giỏ; chuẩn bị vùng hiển thị đánh giá. Xử lý tải dữ liệu/không tìm thấy.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G2-18 — View danh sách + bộ lọc**. Form gửi bộ lọc lên Product API, hiển thị kết quả/sắp xếp/trạng thái rỗng; không chỉ lọc một mảng dữ liệu viết cứng.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G2-19 — View Admin sản phẩm/danh mục**. Sidebar/topbar/dialog dùng chung; bảng, form thêm/sửa/xóa/ẩn và chọn ảnh; thông báo lỗi API rõ ràng.

  **Vị trí / liên quan:** `admin.js`, `app/Views/admin/`, `style.css`; nối API của chủ module tương ứng.

- [ ] **G2-20 — View Admin tài khoản**. Danh sách tài khoản, trạng thái và thao tác khóa/mở theo API; không hiển thị mật khẩu/hash. Backend thuộc module User của Tuấn Kiệt.

  **Vị trí / liên quan:** `admin.js`, `app/Views/admin/`, `style.css`; nối API của chủ module tương ứng.

- [ ] **G2-21 — View đăng ký/đăng nhập**. Form, kiểm tra dữ liệu cơ bản, thông báo lỗi, trạng thái tài khoản và điều hướng đúng vai trò; dùng API User chung.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G2-32 — Ghép giao diện + API**. Thống nhất tên field/URL/status lỗi giữa frontend và từng module; kiểm tra danh sách → chi tiết → form Admin → lưu → đọc lại. Chưa xác nhận xong nếu chỉ chạy riêng lẻ.

  **Vị trí / liên quan:** `api-client.js`, `api.php`, các Controller và `shop.js`/`admin.js`.

### GĐ 3

- [ ] **G3-04 — View giỏ hàng**. Danh sách, ảnh, số lượng, xóa, tiền tạm tính và trạng thái rỗng; nối Cart API/session, phản ánh lỗi và dữ liệu mới.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G3-05 — View xác nhận đặt hàng**. Hiển thị sản phẩm và thông tin liên hệ người đặt; lỗi nhập liệu, tổng tiền và xác nhận. Chỉ lưu đơn trên website, không tích hợp thanh toán hay giao vận.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G3-08 — View áp/bỏ mã giảm giá**. Mã là lựa chọn của khách, không bắt buộc để đặt đơn. Hiện tiền giảm/tổng cuối từ API, báo lỗi và giữ nguyên thông tin liên hệ khi áp mã.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G3-09 — View Admin mã giảm giá**. Bảng/form mã, loại giảm, điều kiện, thời hạn, giới hạn lượt và bật/tắt; nối API quản trị, hiển thị lý do không thể sửa/xóa.

  **Vị trí / liên quan:** `admin.js`, `app/Views/admin/`, `style.css`; nối API của chủ module tương ứng.

- [ ] **G3-13 — View lịch sử/chi tiết đơn**. Danh sách và chi tiết đơn, trạng thái, giá lúc mua, mã giảm đã dùng; nút đánh giá xuất hiện theo điều kiện do API cung cấp.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G3-15 — View Admin đơn hàng**. Bảng/chi tiết và điều khiển đổi trạng thái; hiển thị lỗi chuyển trạng thái, tiền chốt và tiền giảm; không thêm giao hàng/tồn kho.

  **Vị trí / liên quan:** `admin.js`, `app/Views/admin/`, `style.css`; nối API của chủ module tương ứng.

- [ ] **G3-19 — View đánh giá sau mua**. Form đánh giá/sửa từ đơn đã hoàn tất và danh sách sao/nội dung ở chi tiết Product; xử lý chưa đủ quyền, đã đánh giá, chưa có đánh giá.

  **Vị trí / liên quan:** `shop.js`, `app/Views/shop/`, `style.css`; dùng `api-client.js` để nhận dữ liệu thật.

- [ ] **G3-20 — Test giao diện User**. Responsive, menu, tìm kiếm/lọc, trang rỗng, giỏ, đặt hàng, mã, lịch sử và đánh giá; ghi bước tái hiện, kết quả mong đợi/thực tế, lỗi và ảnh.

  **Vị trí / liên quan:** `tests/`, giao diện User/Admin và API; lưu kết quả mong đợi/thực tế, lỗi và minh chứng theo module.

- [ ] **G3-23 — Test luồng mua hàng đầy đủ**. Mua → áp mã → tạo đơn → Admin hoàn tất → đánh giá; đồng thời dùng mã cuối, giá đổi, rollback lỗi DB, hủy trả lượt, chống gửi lại/nhầm chủ. Sửa rồi test lại.

  **Vị trí / liên quan:** `tests/`, giao diện User/Admin và API; lưu kết quả mong đợi/thực tế, lỗi và minh chứng theo module.

- [ ] **G3-24 — Đóng gói chạy XAMPP**. README, cấu hình mẫu, schema/seed, hướng dẫn import và chạy trên máy khác; không kèm config thật, session, dữ liệu thật hay backup nhầm phương án.

  **Vị trí / liên quan:** `README.md`, `app/config.example.php`, `database/`, gói source để chạy lại bằng XAMPP.

- [ ] **G3-25 — Document chương 4–6**. Kỳ Anh tổng hợp C4 thực hiện, C5 kiểm thử, C6 đóng gói; Võ Dũng cung cấp phần Core/Catalog/Order/DB; Tuấn Kiệt cung cấp User/Auth/Cart/Review/Coupon và bằng chứng test module mình.

  **Vị trí / liên quan:** Tài liệu báo cáo chương 4–6, ảnh/minh chứng và slide của nhóm; mỗi thành viên gửi nội dung phần mình.

- [ ] **G3-26 — Slide + kịch bản demo**. Tóm tắt phạm vi, ERD/use case, phân công, luồng demo và kết quả test; chia phần trình bày theo module và diễn tập trên XAMPP.

  **Vị trí / liên quan:** Tài liệu báo cáo chương 4–6, ảnh/minh chứng và slide của nhóm; mỗi thành viên gửi nội dung phần mình.

## Võ Dũng — Core/PDO, Product/Category, Order/OrderDetail

### GĐ 2

- [ ] **G2-02 — Kết nối PDO**. Kết nối theo config riêng; utf8mb4, exception, prepared statements; dùng chung kết nối khi chạy transaction.

  **Vị trí / liên quan:** `app/Core/Database.php`, `app/config.example.php`; cấu hình riêng `app/config.php` không đưa lên Git.

- [ ] **G2-04 — BaseModel + BaseController chung**. Chỉ viết lớp nền một lần. Model nghiệp vụ kế thừa BaseModel; controller dùng chung render/JSON/validate; xác định chỗ kiểm tra phiên, quyền và CSRF.

  **Vị trí / liên quan:** `app/Core/BaseModel.php`, `app/Core/BaseController.php`, `app/bootstrap.php`.

- [ ] **G2-05 — Rà ERD + dữ liệu mẫu**. Đối chiếu 8 bảng, PK/FK/UK, khóa ghép giỏ/chi tiết/đánh giá; db.json chỉ là fixture nhập MySQL, không thay nơi lưu dữ liệu thật.

  **Vị trí / liên quan:** `database/schema.sql`, `database/db.json`, `database/setup.php`, `database/import-json.php`.

- [ ] **G2-06 — ProductModel + Controller**. CRUD nền tảng và ánh xạ field API; tách truy vấn khỏi View; cửa hàng chỉ thấy sản phẩm đang hiển thị.

  **Vị trí / liên quan:** `app/Models/ProductModel.php`, `app/Controllers/ProductController.php`; CRUD Admin và xử lý upload tách theo module Product.

- [ ] **G2-07 — CategoryModel + Controller**. Đọc danh mục và CRUD nền tảng; Product tham chiếu id_danh_muc; API dùng tên field thống nhất.

  **Vị trí / liên quan:** `app/Models/CategoryModel.php`, `app/Controllers/CategoryController.php` (cần tạo nếu chưa có).

- [ ] **G2-10 — OrderModel + Controller**. Nền tảng đơn hàng, chủ đơn, liên hệ, tiền giảm, tổng tiền và trạng thái; giới hạn dữ liệu theo quyền.

  **Vị trí / liên quan:** `app/Models/OrderModel.php`, `app/Models/OrderDetailModel.php`, `app/Controllers/OrderController.php` (cần tách); bảng đơn/chi tiết.

- [ ] **G2-11 — OrderDetailModel**. Khóa ghép đơn/sản phẩm; lưu tên và đơn giá chốt lúc mua. Chi tiết đi cùng transaction của Order, không cần trang CRUD chi tiết độc lập.

  **Vị trí / liên quan:** `app/Models/OrderModel.php`, `app/Models/OrderDetailModel.php`, `app/Controllers/OrderController.php` (cần tách); bảng đơn/chi tiết.

- [ ] **G2-14 — API chi tiết + theo danh mục**. GET sản phẩm theo ID và id_danh_muc; truy vấn có tham số; ID không tồn tại hoặc sản phẩm ẩn trả thông báo đúng.

  **Vị trí / liên quan:** `app/Models/ProductModel.php`, `app/Controllers/ProductController.php`; CRUD Admin và xử lý upload tách theo module Product.

- [ ] **G2-15 — API tìm kiếm + lọc**. Từ khóa, danh mục, số người, thời gian và sắp xếp; kiểm tra điều kiện đầu vào, whitelist ORDER BY. Kỳ Anh làm bộ lọc UI ở G2-18.

  **Vị trí / liên quan:** `app/Models/ProductModel.php`, `app/Controllers/ProductController.php`; CRUD Admin và xử lý upload tách theo module Product.

- [ ] **G2-22 — Thêm sản phẩm + ảnh**. Kiểm tra dữ liệu, danh mục, số người/giá; kiểm tra loại/kích thước file, đặt tên riêng, lưu đường dẫn. Upload lỗi không tạo bản ghi dở.

  **Vị trí / liên quan:** `app/Models/ProductModel.php`, `app/Controllers/ProductController.php`; CRUD Admin và xử lý upload tách theo module Product.

- [ ] **G2-23 — Sửa sản phẩm + ảnh**. Sửa thông tin, giữ ảnh cũ khi không đổi; file mới hợp lệ và cập nhật DB thành công mới dọn ảnh cũ do hệ thống upload.

  **Vị trí / liên quan:** `app/Models/ProductModel.php`, `app/Controllers/ProductController.php`; CRUD Admin và xử lý upload tách theo module Product.

- [ ] **G2-24 — Xóa/ẩn sản phẩm + ảnh**. Sản phẩm đã có chi tiết đơn cần ẩn để giữ lịch sử. Không xóa ảnh mẫu dùng chung hoặc ảnh còn tham chiếu; mô tả rõ điều kiện xóa thật nếu áp dụng.

  **Vị trí / liên quan:** `app/Models/ProductModel.php`, `app/Controllers/ProductController.php`; CRUD Admin và xử lý upload tách theo module Product.

- [ ] **G2-25 — Thêm danh mục**. Tên hợp lệ và không trùng; trả danh mục mới cho bộ lọc và form Product. Đây là thao tác còn thiếu trong danh sách gốc.

  **Vị trí / liên quan:** `app/Models/CategoryModel.php`, `app/Controllers/CategoryController.php` (cần tạo nếu chưa có).

- [ ] **G2-26 — Sửa danh mục**. Cập nhật tên, kiểm tra trùng; các sản phẩm vẫn giữ liên kết id_danh_muc. Gom cùng chủ module Category.

  **Vị trí / liên quan:** `app/Models/CategoryModel.php`, `app/Controllers/CategoryController.php` (cần tạo nếu chưa có).

- [ ] **G2-27 — Xóa danh mục**. Chỉ xóa danh mục trống; nếu còn sản phẩm thì từ chối và báo lý do, không làm mất liên kết FK.

  **Vị trí / liên quan:** `app/Models/CategoryModel.php`, `app/Controllers/CategoryController.php` (cần tạo nếu chưa có).

### GĐ 3

- [ ] **G3-06 — Kiểm tra thông tin đặt hàng**. Yêu cầu đăng nhập; liên hệ hợp lệ, giỏ không rỗng, sản phẩm hợp lệ; đọc lại giá MySQL và yêu cầu xác nhận lại nếu tổng thay đổi.

  **Vị trí / liên quan:** `app/Models/OrderModel.php`, `app/Models/OrderDetailModel.php`, `app/Controllers/OrderController.php` (cần tách); bảng đơn/chi tiết.

- [ ] **G3-11 — Tạo đơn + chi tiết đơn**. Một giao dịch lưu don_hang + chi_tiet_don_hang + tiền giảm; chốt tên/đơn giá; kiểm tra và khóa lượt mã khi cần; thành công mới xóa giỏ, lỗi rollback.

  **Vị trí / liên quan:** `app/Models/OrderModel.php`, `app/Models/OrderDetailModel.php`, `app/Controllers/OrderController.php` (cần tách); bảng đơn/chi tiết.

- [ ] **G3-12 — API lịch sử/tra cứu đơn**. Danh sách/chi tiết chỉ thuộc user đang đăng nhập; mã đơn không thay thế kiểm tra chủ đơn; trả sản phẩm, giá chốt, giảm giá, tổng và trạng thái.

  **Vị trí / liên quan:** `app/Models/OrderModel.php`, `app/Models/OrderDetailModel.php`, `app/Controllers/OrderController.php` (cần tách); bảng đơn/chi tiết.

- [ ] **G3-14 — API xem đơn ở Admin**. Admin xem danh sách, chi tiết, liên hệ, tiền và trạng thái; mọi API kiểm tra quyền, không cho khách truy cập bằng URL đoán được.

  **Vị trí / liên quan:** `app/Models/OrderModel.php`, `app/Models/OrderDetailModel.php`, `app/Controllers/OrderController.php` (cần tách); bảng đơn/chi tiết.

- [ ] **G3-16 — API cập nhật trạng thái đơn**. Chờ xác nhận → Đã xác nhận → Hoàn tất; cho hủy trước hoàn tất, không mở lại đơn kết thúc. Hủy trả lượt mã theo quy tắc thống nhất; cập nhật ngày sửa.

  **Vị trí / liên quan:** `app/Models/OrderModel.php`, `app/Models/OrderDetailModel.php`, `app/Controllers/OrderController.php` (cần tách); bảng đơn/chi tiết.

- [ ] **G3-21 — Test Admin + Catalog/Order**. Thay dòng kiểm thử User bị lặp: thử CRUD Product/ảnh/Category, quản lý mã, tài khoản, đơn và quyền truy cập; kiểm tra lịch sử không mất khi ẩn Product.

  **Vị trí / liên quan:** `tests/`, giao diện User/Admin và API; lưu kết quả mong đợi/thực tế, lỗi và minh chứng theo module.

## Tuấn Kiệt — User/Auth, Cart, Review, Coupon

### GĐ 2

- [ ] **G2-08 — UserModel + Controller**. Đọc tài khoản, email duy nhất, mật khẩu băm, vai trò/trạng thái; không trả hash mật khẩu ra API.

  **Vị trí / liên quan:** `app/Models/UserModel.php`, `app/Controllers/UserController.php` (cần tách từ `ApiController.php`); kiểm tra phiên/quyền tại API.

- [ ] **G2-09 — CartModel + Controller**. Hợp đồng giỏ gồm ID và số lượng; nền tảng session cho khách + bảng gio_hang theo tài khoản; chưa chốt giá đơn ở giỏ.

  **Vị trí / liên quan:** `app/Models/CartModel.php`, `app/Controllers/CartController.php` (cần tách); bảng `gio_hang` và PHP session.

- [ ] **G2-12 — CouponModel + Controller**. Đọc điều kiện mã, thời hạn, loại giảm, mức đơn, trần giảm, giới hạn lượt; cung cấp dịch vụ kiểm tra cho Order.

  **Vị trí / liên quan:** `app/Models/CouponModel.php`, `app/Controllers/CouponController.php` (cần tách); bảng `ma_giam_gia`.

- [ ] **G2-13 — ReviewModel + Controller**. Nền tảng danh_gia và khóa ghép đến món đã mua; API đọc công khai và ghi theo người mua, phối hợp dữ liệu Order.

  **Vị trí / liên quan:** `app/Models/ReviewModel.php`, `app/Controllers/ReviewController.php` (cần tách); bảng `danh_gia`, `don_hang`, `chi_tiet_don_hang`.

- [ ] **G2-28 — Đăng ký**. Kiểm tra tên/email/mật khẩu, email không trùng, password_hash; tài khoản mới luôn là khách, không nhận vai trò Admin từ form.

  **Vị trí / liên quan:** `app/Models/UserModel.php`, `app/Controllers/UserController.php` (cần tách từ `ApiController.php`); kiểm tra phiên/quyền tại API.

- [ ] **G2-29 — Đăng nhập + phân quyền**. password_verify, session_regenerate_id, kiểm tra tài khoản khóa; API Admin kiểm tra vai trò ở máy chủ, không chỉ ẩn menu.

  **Vị trí / liên quan:** `app/Models/UserModel.php`, `app/Controllers/UserController.php` (cần tách từ `ApiController.php`); kiểm tra phiên/quyền tại API.

- [ ] **G2-30 — Đăng xuất**. Xóa trạng thái đăng nhập, đổi phiên/CSRF, tránh giỏ và đơn của tài khoản trước xuất hiện khi đổi người dùng.

  **Vị trí / liên quan:** `app/Models/UserModel.php`, `app/Controllers/UserController.php` (cần tách từ `ApiController.php`); kiểm tra phiên/quyền tại API.

- [ ] **G2-31 — API khóa/mở tài khoản**. API danh sách + khóa/mở tài khoản khách; chỉ Admin được gọi, chặn tài khoản khóa tiếp tục dùng phiên. Không bổ sung xóa lịch sử người mua.

  **Vị trí / liên quan:** `app/Models/UserModel.php`, `app/Controllers/UserController.php` (cần tách từ `ApiController.php`); kiểm tra phiên/quyền tại API.

### GĐ 3

- [ ] **G3-01 — Thêm giỏ session**. Khách chưa đăng nhập vẫn thêm giỏ; kiểm tra sản phẩm đang hiển thị, số lượng nguyên và giới hạn. Session do PHP quản lý, không chỉ localStorage.

  **Vị trí / liên quan:** `app/Models/CartModel.php`, `app/Controllers/CartController.php` (cần tách); bảng `gio_hang` và PHP session.

- [ ] **G3-02 — Tăng/giảm/xóa trong giỏ**. Kiểm tra số lượng 1–99; quy định rõ giảm về 0/xóa; không nhận ID sai/trùng hoặc số âm; tính lại thông tin từ Product.

  **Vị trí / liên quan:** `app/Models/CartModel.php`, `app/Controllers/CartController.php` (cần tách); bảng `gio_hang` và PHP session.

- [ ] **G3-03 — Lưu + gộp giỏ MySQL**. Giỏ khách dùng session; khi đăng nhập gộp theo sản phẩm với gio_hang, chặn vượt giới hạn; khôi phục theo user, không lẫn khi đổi tài khoản.

  **Vị trí / liên quan:** `app/Models/CartModel.php`, `app/Controllers/CartController.php` (cần tách); bảng `gio_hang` và PHP session.

- [ ] **G3-07 — API kiểm tra mã giảm giá**. Mã bật, trong thời hạn, đủ mức đơn, đúng loại, trần giảm và lượt; tổng sau giảm không âm. Bắt buộc kiểm tra khi áp và khi chốt đơn.

  **Vị trí / liên quan:** `app/Models/CouponModel.php`, `app/Controllers/CouponController.php` (cần tách); bảng `ma_giam_gia`.

- [ ] **G3-10 — API quản lý mã giảm giá**. Kiểm tra mã duy nhất, giá trị, thời hạn và lượt; mã đã dùng không đổi tên/xóa làm sai lịch sử. Dùng tắt mã khi cần ngừng.

  **Vị trí / liên quan:** `app/Models/CouponModel.php`, `app/Controllers/CouponController.php` (cần tách); bảng `ma_giam_gia`.

- [ ] **G3-17 — API xác minh quyền đánh giá**. Bắt buộc xác minh tài khoản là chủ đơn, đơn đã hoàn tất và sản phẩm nằm trong chi tiết đơn. Kiểm tra tại máy chủ mỗi lần tạo/sửa.

  **Vị trí / liên quan:** `app/Models/ReviewModel.php`, `app/Controllers/ReviewController.php` (cần tách); bảng `danh_gia`, `don_hang`, `chi_tiet_don_hang`.

- [ ] **G3-18 — API tạo/sửa/đọc đánh giá**. Sao 1–5; mỗi món/đơn tối đa một đánh giá, cho sửa; nội dung giới hạn và hiển thị an toàn; chỉ công khai đánh giá đủ điều kiện.

  **Vị trí / liên quan:** `app/Models/ReviewModel.php`, `app/Controllers/ReviewController.php` (cần tách); bảng `danh_gia`, `don_hang`, `chi_tiet_don_hang`.

- [ ] **G3-22 — Test User/Cart/Review/Coupon**. Kiểm thử backend User/Auth/Cart/Review/Coupon: email trùng, quyền, đổi phiên, gộp giỏ, đánh giá sai điều kiện; mã hết hạn/sai mức đơn/hết lượt và lượt mã khi có đơn đồng thời.

  **Vị trí / liên quan:** `tests/`, giao diện User/Admin và API; lưu kết quả mong đợi/thực tế, lỗi và minh chứng theo module.

## Phối hợp khi ghép code

- Kỳ Anh làm UI cho tất cả module. Võ Dũng và Tuấn Kiệt giữ backend module mình; không chia Product/User ra để nhiều người cùng sửa tùy tiện.
- **Mã giảm giá:** Tuấn Kiệt làm Coupon Model/Controller, kiểm tra và quản trị mã. Võ Dũng gọi dịch vụ Coupon khi chốt Order, dùng cùng PDO/transaction để khóa lượt mã và rollback đúng. Kỳ Anh làm form áp/bỏ mã và trang Admin mã.
- **Đánh giá:** Tuấn Kiệt xác minh chủ đơn/đã hoàn tất/đúng món và lưu đánh giá; đọc dữ liệu Order/OrderDetail do Võ Dũng phụ trách. Kỳ Anh làm form và danh sách đánh giá.
- Tách xử lý khỏi `ApiController.php` theo module để tránh nhiều người sửa cùng một khối lớn. Chốt URL, tên field, quyền và lỗi API trước khi ghép.
- Mỗi người tự kiểm tra module mình, bổ sung kết quả test/tài liệu; Kỳ Anh tổng hợp và kiểm tra luồng đầy đủ.
- Mỗi khối code có một dòng ghi chú: mã nhiệm vụ, người phụ trách, chức năng và file gọi/nhận dữ liệu. Ví dụ: `// [G3-07] Phụ trách: Tuấn Kiệt | Kiểm tra mã; Order gọi để chốt tiền giảm.`
- Tick ở sheet sau khi việc chạy được, đúng điều kiện và có kết quả kiểm tra. Không lấy số ô tick làm tỷ lệ đóng góp cá nhân.

## Ngoài phạm vi bắt buộc

- [ ] **G3-27 — Hosting nếu được yêu cầu** — Kỳ Anh chủ trì, Võ Dũng và Tuấn Kiệt hỗ trợ. Chỉ triển khai nếu môn học yêu cầu; không thay nhiệm vụ đóng gói/chạy XAMPP.
