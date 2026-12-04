# Hướng dẫn code Chillora — Kỳ Anh, Võ Dũng, Tuấn Kiệt

> Phân công nhiệm vụ hiện tại xem [CV-CAN-LAM.md](../CV-CAN-LAM.md). Các bảng/nhãn phân công cũ trong hướng dẫn này là tài liệu bàn giao trước khi cân lại công việc.

Tài liệu này giải thích phần code đang chạy, vị trí file và cách các file truyền dữ liệu cho nhau. Bản chính theo phân công ba người ở `PHAN-CONG.md`. Bản hai người được đóng gói riêng để dự phòng.

## 1. Chạy dự án

1. Đặt thư mục dự án trong `htdocs` của XAMPP, bật Apache và MySQL.
2. Trên máy mới, chép `app/config.example.php` thành `app/config.php` và sửa thông tin MySQL nếu cần. Nếu chưa có file riêng, ứng dụng dùng cấu hình mặc định trong `config.example.php`.
3. Chạy PHP CLI của XAMPP để tạo cấu trúc và dữ liệu khởi đầu:

```sh
/Applications/XAMPP/xamppfiles/bin/php database/setup.php
```

4. Mở `http://localhost/Du-an-01/`; Admin ở `http://localhost/Du-an-01/admin.php`.

Trên Windows dùng đường dẫn PHP trong XAMPP, ví dụ `C:\xampp\php\php.exe database\setup.php`. Thay tên thư mục trong URL nếu đổi tên dự án. Không mở `index.php` bằng cách bấm file trong Finder vì PHP phải chạy qua Apache.

Tài khoản quản trị mẫu: `admin@chillora.local` / `Chillora@2026`. `setup.php` giữ tài khoản và dữ liệu đã có, không đặt lại mật khẩu cũ. Đường dẫn `index.html`/`admin.html` cũ vẫn hoạt động qua rewrite tới entry PHP.

## 2. Ba nhiệm vụ được triển khai trong đợt này

| Việc trong ảnh | File thực hiện | Kết quả |
|---|---|---|
| Khởi tạo CSDL MySQL, có dữ liệu mẫu | `database/schema.sql`, `setup.php`, `db.json`, `import-json.php` | 8 bảng, PK/FK, seed riêng để thử đầy đủ luồng mua và đánh giá |
| Giao diện User, cắt ghép layout cho MVC | `ShopController.php`, `app/Views/shop/`, `shop.js` | Header/footer/dialog dùng chung; nội dung các trang trong `#app` |
| Giao diện Admin, cắt ghép layout cho MVC | `AdminController.php`, `app/Views/admin/`, `admin.js` | Sidebar/topbar/dialog dùng chung; nội dung tab trong `#content` |

Giao diện và logo Chillora đã tích hợp từ bộ giao diện được cung cấp. Các mục GĐ2 trong bảng phân công là phần việc tiếp tục bàn giao, không tự đánh dấu tất cả đã hoàn thành. Đặc biệt: hiện form Product nhận **đường dẫn ảnh**, chưa có chức năng upload/xóa file ảnh; Cart/Order vẫn chưa tách riêng Model/Controller đầy đủ.

### Các Model/Controller User, mã giảm giá và đánh giá

`UserModel`/`UserController`, `CouponModel`/`CouponController` và `ReviewModel`/`ReviewController` tách phần truy vấn và nghiệp vụ khỏi `ApiController`. API giữ nguyên URL và JSON hiện tại. User hỗ trợ đăng ký, đăng nhập, đăng xuất, xem danh sách khách và khóa/mở tài khoản; API chỉ công khai thông tin user đã lọc, không trả hash mật khẩu. Coupon kiểm tra điều kiện khi áp dụng/chốt đơn và quản lý CRUD bằng quyền Admin. Review chỉ cho chủ đơn đã hoàn tất đánh giá sản phẩm có trong đơn; danh sách công khai chỉ hiện đánh giá của đơn hoàn tất.

## 3. Bản đồ file

| File / thư mục | Vai trò | Liên quan trực tiếp |
|---|---|---|
| `index.php` | Điểm vào trang User | bootstrap → ShopController |
| `admin.php` | Điểm vào trang Admin | bootstrap → AdminController |
| `app/bootstrap.php` | Tự nạp class `App\...` theo đường dẫn | Core, Models, Controllers |
| `app/Core/Database.php` | Một kết nối PDO mỗi request | config → BaseModel/API |
| `app/Core/BaseModel.php` | Hàm query có tham số `?`, đọc một/nhiều dòng | ProductModel, CategoryModel |
| `app/Core/BaseController.php` | Ghép page vào layout PHP, escape HTML | ShopController, AdminController |
| `app/Models/ProductModel.php` | SQL sản phẩm: danh sách, chi tiết, tìm kiếm, lọc | san_pham + danh_muc → ProductController |
| `app/Models/CategoryModel.php` | SQL danh mục và ánh xạ ảnh minh họa | danh_muc → ProductController/API |
| `app/Models/UserModel.php` | Đọc tài khoản, tạo user, liệt kê và khóa/mở khách | nguoi_dung → UserController |
| `app/Models/CouponModel.php` | Đọc/ghi mã, kiểm tra điều kiện và tính giảm giá | ma_giam_gia + đơn hàng → CouponController |
| `app/Models/ReviewModel.php` | Đọc đánh giá, xác minh đơn và ghi/sửa đánh giá | danh_gia + đơn/chi tiết → ReviewController |
| `app/Controllers/ProductController.php` | Nhận bộ lọc/ID, gọi Model | ApiController → JSON sản phẩm |
| `app/Controllers/UserController.php` | Đăng ký/đăng nhập/đăng xuất, quản lý trạng thái khách | API xác thực/Admin → UserModel |
| `app/Controllers/CouponController.php` | Kiểm tra đầu vào mã, áp dụng và CRUD | API coupon/Admin → CouponModel |
| `app/Controllers/ReviewController.php` | Đọc công khai và ghi đánh giá có xác minh quyền mua | API review → ReviewModel |
| `app/Controllers/ApiController.php` | Định tuyến URL/method, áp dụng cổng quyền Admin | API → Controllers và nghiệp vụ còn lại |
| `app/Support/api_helpers.php` | Kiểm tra đầu vào/quyền chung, giá và trình bày đơn | ApiController và Models |
| `app/Views/shop/layouts/main.php` | Khung trang User | head → header → page → footer → dialogs |
| `app/Views/shop/pages/app.php` | Vùng chứa `<main id="app">` | shop.js đưa nội dung trang vào đây |
| `app/Views/admin/layouts/main.php` | Khung trang Admin | page + dialogs + JS dùng chung |
| `app/Views/admin/pages/app.php` | Template khung quản trị và `#root` | sidebar/topbar → admin.js::shell |
| `api-client.js` | Gửi fetch cùng phiên đăng nhập và CSRF | shop.js/admin.js → api.php |
| `shop.js` | View tương tác: home/shop/detail/cart/account | API → productCard/grid → #app |
| `admin.js` | View tab, modal và thao tác Admin | /admin/data → bảng/form → #content |
| `style.css`, `assets/` | Kiểu dáng, ảnh sản phẩm, logo | Các layout và JS view |
| `tai-lieu-so-do/` | ERD/use case trước đó | Tài liệu thiết kế, không phải mã thực thi |

Đây là MVC kết hợp PHP và JavaScript: PHP dựng khung layout; JavaScript dựng nội dung động từ JSON. Hiện không phải toàn bộ HTML sản phẩm đều render bằng PHP. SQL và nghiệp vụ Product, User, mã giảm giá, đánh giá đã tách theo Model/Controller; Cart/Order và các luồng Admin còn lại vẫn được định tuyến trong ApiController để giữ hành vi đang chạy.

## 4. Ví dụ cụ thể: đưa Product từ DB lên view sản phẩm

Luồng đọc danh sách:

```text
Người dùng mở #shop?category=1&q=catan
  → shop.js: route() chọn shop(params)
  → api-client.js: api('/products?' + params.toString())
  → api.php: đọc path, bộ lọc, tạo PDO, gọi ApiController::dispatch()
  → ProductController::index($filters)
  → ProductModel::list($filters)
  → BaseModel::rows(): prepare + execute
  → MySQL: san_pham JOIN danh_muc
  → ProductModel::present(): đổi tên cột thành contract JSON
  → JSON { products: [...] }
  → shop.js: grid(list) → productCard(p)
  → HTML được đưa vào #app do PHP layout cung cấp
```

Để lần code, tìm tên hàm bằng ô tìm kiếm của VS Code, không học thuộc số dòng vì số dòng sẽ thay đổi.

Đoạn SQL tương đương trong `ProductModel::list()`:

```php
// [T06,T07] Phụ trách: Kỳ Anh | Lấy sản phẩm theo danh mục/từ khóa, giữ giá trị người dùng ngoài chuỗi SQL.
$where[] = 'p.id_danh_muc=?';
$params[] = $this->positive($filters['category']);
// ... ghép WHERE/ORDER BY từ các phần được cho phép ...
$rows = $this->rows($sql, $params);
```

`?` là vị trí nhận tham số; `execute($params)` truyền dữ liệu vào. Không nối trực tiếp từ khóa người dùng vào câu SQL. ORDER BY dùng danh sách lựa chọn cố định trong Model.

Các cột MySQL chưa có tên giống frontend, vì vậy `present()` trả cấu trúc:

```php
// [T06] Phụ trách: Kỳ Anh | Đổi cột DB sang tên field frontend đang đọc.
return [
    'id'    => (int) $r['id_san_pham'],
    'name'  => $r['ten_san_pham'],
    'price' => (int) $r['gia_ban'],
    // Các field còn lại xem present() trong ProductModel.php.
];
```

Ví dụ JSON thực tế cho một sản phẩm gồm `id`, `name`, `category`, `category_name`, `price`, `min_players`, `max_players`, `minutes`, `age`, `description`, `image`, `active`. Giá tính bằng đồng. Không có field tồn kho hay vận chuyển.

View trong `shop.js` gọi như sau:

```js
// [T07,T11] Phụ trách: Kỳ Anh | Lấy kết quả từ máy chủ rồi đưa vào thẻ HTML dùng chung.
const result = await api('/products?category=1&q=catan');
const list = result.products;
app.innerHTML = grid(list); // ví dụ rút gọn; shop() thực tế còn dựng bộ lọc và toolbar
```

`productCard(p)` đọc `p.name`, `p.price`, `p.image`; `grid()` lặp mảng qua `map(productCard)`. Tên/mô tả/nội dung do người dùng nhập phải qua `esc()`, ảnh qua `safeImg()` trước khi đưa vào HTML.

Khi mở `#product/1`: `detail(1)` → `GET /products/1` → `ProductController::show(1)` → `ProductModel::find(1)`. Không có sản phẩm hoặc sản phẩm ẩn sẽ trả 404. `routeVersion` giữ phản hồi của trang cũ khỏi ghi đè trang vừa chuyển.

Trang chủ dùng `loadCatalog()` → `/catalog` để nhận cả sản phẩm và danh mục → `home()` → `grid(products.slice(0,5))`.

## 5. Khi cần thêm một field Product mới

Ví dụ sau này thêm độ khó, thực hiện cùng một thay đổi xuyên suốt:

1. Bổ sung cột trong schema và viết migration cho DB đang có. `CREATE TABLE IF NOT EXISTS` không tự thêm cột vào bảng cũ.
2. Bổ sung field tương ứng vào `db.json`; importer yêu cầu khớp toàn bộ cột của mỗi bảng.
3. Thêm ánh xạ ở `ProductModel::present()` để API trả field mới.
4. Thêm kiểm tra + INSERT/UPDATE trong nhánh `/admin/products` của ApiController.
5. Thêm ô nhập ở `admin.js::productForm()`; thêm hiển thị ở `shop.js::productCard()` hoặc `detail()`.
6. Kiểm tra thêm/sửa rồi mở lại cửa hàng để chắc dữ liệu được lưu và đọc đúng.

Chỉ đổi view sẽ không tạo dữ liệu mới trong MySQL; chỉ thêm cột DB sẽ chưa làm frontend tự hiện field đó.

## 6. Layout User và Admin được ghép ra sao

User: `index.php` → `ShopController::index()` → `BaseController::view('shop/pages/app', ..., 'shop')` → `shop/layouts/main.php`.

- `partials/head.php`: title, meta, CSS, script dùng chung.
- `partials/header.php`: thông báo, logo, menu, nút tìm kiếm/tài khoản/giỏ.
- `pages/app.php`: vùng nội dung `#app`.
- `partials/footer.php`: chân trang.
- `partials/dialogs.php`: hộp thoại và thông báo.

Thay menu một lần ở `header.php` sẽ áp dụng cho toàn bộ trang User. Nội dung riêng của home/shop/detail hiện ở các hàm cùng tên trong `shop.js`.

Admin: `admin.php` → `AdminController::index()` → `admin/layouts/main.php` → `admin/pages/app.php`. Controller truyền `$tabs` vào PHP template. Sau khi đăng nhập đúng quyền, `admin.js::shell()` lấy template `#admin-shell-template`, cập nhật tên tài khoản/tên tab và gọi `render()`.

Sidebar ở `admin/partials/sidebar.php`, topbar ở `admin/partials/topbar.php`. Thêm một tab: cập nhật `$tabs` trong AdminController và nhánh chọn nội dung của `admin.js::render()`. Không sao chép sidebar/topbar vào từng hàm tab.

HTML khung Admin có thể được tải khi chưa đăng nhập; dữ liệu quản trị chỉ trả từ API sau khi `administrator($u)` xác nhận vai trò. Không coi việc ẩn nút/menu là phân quyền.

## 7. Dữ liệu mẫu db.json và MySQL

`database/db.json` là fixture: dữ liệu giả lập để nhập vào MySQL, không phải file mà web tự ghi khi mua hàng. Sửa JSON không tự thay đổi CSDL web đang chạy.

| Bảng | Số dòng mẫu | Dùng để thử |
|---|---:|---|
| nguoi_dung | 2 | Một Admin, một khách |
| danh_muc | 6 | Menu và bộ lọc |
| san_pham | 5 | Danh sách/chi tiết |
| gio_hang | 1 | Khôi phục giỏ của khách |
| ma_giam_gia | 2 | CHILL10, CHILL50 |
| don_hang | 2 | Một hoàn tất, một chờ xác nhận |
| chi_tiet_don_hang | 3 | Giá/tên sản phẩm chốt lúc mua |
| danh_gia | 1 | Đánh giá hợp lệ sau mua |

Nhập vào DB demo riêng:

```sh
/Applications/XAMPP/xamppfiles/bin/php database/import-json.php
```

Mặc định tạo `chillora_demo_du_an_01`. Script không đổi cấu hình của web. Trong phpMyAdmin bro sẽ thấy DB demo này bên cạnh `chillora_du_an_01`.

Muốn web dùng dữ liệu demo: sửa `dbname` trong `app/config.php` thành `chillora_demo_du_an_01` rồi tải lại trang. Khách mẫu `khach@chillora.local` và Admin mẫu `admin@chillora.local` đều dùng mật khẩu `Chillora@2026`. Mật khẩu trong bảng được băm; đây chỉ là tài khoản mẫu. Muốn quay về dữ liệu ban đầu đổi lại `dbname=chillora_du_an_01`.

Tạo thêm bản demo độc lập:

```sh
/Applications/XAMPP/xamppfiles/bin/php database/import-json.php --database=chillora_demo_lan2
```

Script chỉ nhận tên bắt đầu `chillora_demo_`, từ chối DB ứng dụng đang dùng và DB đã có dữ liệu. Tất cả INSERT dùng một transaction: sai FK/cột/tổng tiền thì không nhập dở các dòng. MySQL tạo cấu trúc bảng ngoài transaction; nếu nhập lỗi, các bảng rỗng vẫn có thể còn để thử lại sau khi sửa JSON. Không có lệnh xóa/reset dữ liệu tự động.

Thứ tự nhập đúng FK: người dùng → danh mục → sản phẩm → giỏ → mã giảm → đơn → chi tiết → đánh giá. Đánh giá có FK ghép tới cặp `(id_don_hang, id_san_pham)` trong chi tiết, vì vậy chỉ đánh giá món thực sự đã mua. Khi chạy thật API còn kiểm tra chủ đơn và trạng thái hoàn tất.

## 8. Ghi chú ở từng khối code

Tên trong comment là **người phụ trách theo bảng phân công**, không khẳng định người đó đã tự viết hoặc đã commit đoạn code được hỗ trợ tạo. Khi thành viên nhận bàn giao, đọc, sửa và kiểm tra phần mình rồi commit bằng tài khoản thật của mình.

Mỗi khối chức năng thêm một dòng như sau, không cần comment từng lệnh:

```php
// [T06] Phụ trách: Kỳ Anh | Tìm sản phẩm theo ID; ProductController::show gọi, shop.js::detail nhận kết quả.
```

```js
// [T10] Phụ trách: Kỳ Anh | View sản phẩm Admin đọc /admin/data, nút sửa gửi /admin/products.
```

Trong view PHP dùng `<?php // [GD1-USER] Phụ trách: Kỳ Anh | Header dùng chung bởi layout User. ?>`. Comment PHP không xuất ra HTML trình duyệt.

Ghi rõ: **mã nhiệm vụ + phụ trách + làm gì + đầu gọi/đầu nhận**. Tên hàm, field và đường dẫn trong comment phải đúng code thực tế. Khi thay đổi luồng phải sửa cả comment và tài liệu này.

## 9. Các API liên quan khi bàn giao

`api('/products?q=catan')` thực tế gửi `api.php?path=` với giá trị `/api/products?q=catan` đã được encode. Dùng `api()` chung, tránh tự nối URL thiếu `/api` hoặc làm mất bộ lọc nằm trong `path`.

| API (đối số của api()) | Nơi dùng | Nghiệp vụ |
|---|---|---|
| GET `/catalog`, `/products`, `/products/{id}` | loadCatalog, shop, detail | Đọc sản phẩm/danh mục |
| GET `/me`; POST `/register`, `/login`, `/logout` | shop/admin đăng nhập | UserController/UserModel: phiên PHP, vai trò |
| GET/PUT `/cart` | restoreCart, saveServerCart | Giỏ theo tài khoản |
| POST `/coupons/check`; POST `/orders` | giỏ, checkout | CouponController/Model tính mã; chốt đơn từ giá MySQL |
| GET `/my-orders`; POST `/track` | account, track | Chỉ đơn của tài khoản |
| GET `/reviews/{id}`; POST/PUT `/reviews` | detail, reviewForm | ReviewController/Model: đọc và ghi đánh giá sau mua |
| GET `/admin/data` | admin refresh | Dữ liệu các tab Admin |
| POST/PUT `/admin/products`; DELETE `/admin/products/{id}` | form/bảng Product | Thêm/sửa/ẩn, hiện chưa upload file |
| POST/PUT `/admin/categories`; DELETE `/admin/categories/{id}` | form/bảng Category | Thêm/sửa/xóa danh mục trống |
| GET/PUT `/admin/orders/{id}` | chi tiết/cập nhật đơn | Chuyển trạng thái hợp lệ |
| GET `/admin/data`; PUT `/admin/customers/{id}` | khách hàng | UserController/Model: xem, khóa/mở tài khoản khách |
| POST/PUT `/admin/coupons`; DELETE `/admin/coupons/{id}` | mã giảm | CouponController/Model: quản lý điều kiện và lượt dùng |

`api-client.js` giữ CSRF từ phản hồi JSON, gửi header cho POST/PUT/DELETE. Khi sửa API phải giữ `credentials: 'same-origin'` và contract JSON. Không đưa `mat_khau_hash` ra API. Tiền gửi từ frontend chỉ để phát hiện giá đổi; máy chủ tự tính lại giá và giảm giá.

## 10. Bàn giao và Git

`PHAN-CONG.md` là bảng 19 nhiệm vụ của bản ba người. Thứ tự code nên là Core → Model → Controller/API → View, vì View cần contract dữ liệu ổn định.

- Võ Dũng: giữ nền tảng Product/Category/Order; hoàn thiện thêm/sửa/ẩn Product và xử lý vòng đời file ảnh.
- Tuấn Kiệt: UserModel/UserController, đăng ký/đăng nhập/phân quyền/đăng xuất, xem/khóa/mở khách; CouponModel/CouponController; ReviewModel/ReviewController. CartModel/CartController và tách Category vẫn là các phần việc riêng.
- Kỳ Anh: Product có điều kiện, các view User/Admin, khung layout và tài liệu kết nối.

Bản dự phòng hai người giữ cùng chức năng hiện tại, đổi trách nhiệm theo ảnh hai người: User/Cart và Category chuyển về Võ Dũng; đăng ký/đăng nhập/đăng xuất chuyển về Kỳ Anh. Không coi ZIP backup là bản đã hoàn thành mọi hạng mục GĐ2.

File riêng `app/config.php`, thư mục `backups/`, dữ liệu upload và thư viện cài đặt được loại bởi `.gitignore`. Chỉ dùng `app/config.example.php` và dữ liệu giả `db.json` để chia sẻ. Bản hai người không đưa lên repo trừ khi Kỳ Anh quyết định dùng thay bản chính.

Sau khi lấy code từ repo, thành viên tạo branch của mình, ví dụ `feat/ky-anh-product-view`, `feat/vo-dung-product`, `feat/tuan-kiet-auth-cart`. Commit phần mình đã đọc/kiểm tra, đưa lên branch rồi mở PR vào `main`. Không tạo commit giả danh thành viên khác.

## 11. Kiểm tra trước khi bàn giao

```sh
/Applications/XAMPP/xamppfiles/bin/php tests/check-mvc.php
/Applications/XAMPP/xamppfiles/bin/php tests/check-fixture.php
/Applications/XAMPP/xamppfiles/bin/php tests/check-feature-models.php
node --check shop.js
node --check admin.js
node --check api-client.js
```

`check-mvc.php` đọc website đang chạy để kiểm tra layout, API sản phẩm, bộ lọc và đường dẫn cũ. `check-fixture.php` tự tạo DB demo kiểm thử tên riêng, thử nhập đúng/sai và từ chối ghi đè; `check-feature-models.php` kiểm tra User/Coupon/Review trên DB tạm và chỉ dọn DB do chính lần test tạo. Web không cần Node/npm để chạy; `node --check` chỉ là kiểm tra cú pháp khi phát triển.

Thử tay thêm: tìm CATAN → chi tiết → thêm giỏ → đăng nhập → áp CHILL10 → đặt đơn → Admin xác nhận rồi hoàn tất → khách đánh giá → quay lại chi tiết xem đánh giá. Không có tích hợp kho, đơn vị vận chuyển hay thanh toán trực tuyến.
