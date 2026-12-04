# Kiểm tra backend Võ Dũng — 04/12/2026

Nguồn: 28 PR #2–#29 của `votiendung1789-code` trong `KyAnh2508/wd201302_Chillora`. Lúc kiểm tra, tất cả còn mở; `main` vẫn ở `d9e86b8`. Đã fetch các nhánh và ghép trong worktree kiểm thử local, không merge hay sửa các PR của Dũng trên GitHub.

## Kết quả chạy

- PHP lint các Model/Controller mới: đạt.
- `tests/check-mvc.php`: đạt contract Product, lọc/sắp xếp, đầu vào sai, quyền đọc.
- `tests/check-admin.php` của PR #16: đạt trang Admin và chặn dữ liệu khi chưa đăng nhập. Test của PR này gồm ba yêu cầu đọc; riêng bài kiểm tra tích hợp bổ sung luồng bên dưới.
- API thực: khách/anonymous bị chặn Admin; User đăng ký/đăng nhập; giỏ MySQL và session thêm/sửa/xóa; đăng xuất rồi thêm giỏ khách mới; Category thêm/sửa/xóa (POST trả HTTP 201, được frontend chấp nhận); Product thêm/sửa ảnh/ẩn; áp mã; đặt đơn, lịch sử/tra đơn; chuyển trạng thái hợp lệ/sai; đánh giá/sửa sau mua: đạt các ca đã chạy.
- Frontend mới ghép với toàn bộ backend trên môi trường riêng: `tests/check-user.cjs` đạt luồng giỏ → đăng ký → mã giảm → đặt đơn → lịch sử → Admin hoàn tất → đánh giá, cả mô phỏng 409 và ngăn gửi hai lần. 1440px/390px không có lỗi JavaScript hoặc tràn ngang toàn trang.

Dữ liệu kiểm thử được nhập vào MariaDB tạm riêng, không ghi vào CSDL máy đang dùng. Kiểm tra môi trường/chạy bản giải nén trên Apache/PHP của XAMPP được ghi ở `docs/features/dong-goi-xampp.md`.

## Lỗi đã xác nhận: ảnh cũ còn sau thay file

PR #24 (`vo-dung-sua-product`, kế thừa #23). `app/Controllers/ProductAdminController.php::save()` tạo ảnh upload mới và cập nhật đường dẫn, nhưng không dọn file upload cũ khi cập nhật thành công.

Cách tái hiện: thêm Product bằng `image_file` PNG → ghi nhận đường dẫn A → PUT Product với file ảnh B → DB đổi sang B nhưng file A vẫn nằm trong `assets/uploads/`. Đã kiểm tra trên bản ghép bằng API và file thật, không chỉ đọc code. Chức năng xem/sửa vẫn chạy nhưng lặp lại sẽ tích file thừa.

Hướng sửa cho chủ module: đọc đường dẫn cũ trước cập nhật; sau khi DB lưu thành công, nếu đường dẫn thay đổi và ảnh cũ thuộc vùng upload do hệ thống quản lý, chỉ xóa khi không còn sản phẩm nào tham chiếu. Nếu cập nhật DB lỗi, chỉ dọn ảnh mới. Không xóa ảnh gốc trong assets hay URL bên ngoài.

## Xung đột Git khi ghép

Theo thứ tự PR #2 → #29 (và frontend):

- PR #11: `app/Controllers/ApiController.php`, vùng comment/route logout sau khi ghép #4. Giữ lời gọi LogoutController và lời gọi UserController tương ứng.
- PR #26: `app/Controllers/ApiController.php` tại route `/api/guest-cart`; giữ route guest-cart mới cùng CartController đã tách. `shop.js` xung đột cạnh các nhánh `data-act`: giữ cả reload/retry View lẫn `await add(...)` của giỏ mới.

Đã giải quyết hai lần ghép này **chỉ trong bản thử local** để chạy tích hợp. Đây là xung đột khi tích hợp, không phải kết luận rằng các PR riêng không chạy. PR #6/#7/#8 là các nhánh con của `vo-dung`; #14/#15/#17 kế thừa User; #23→#25 kế thừa Product; #26→#28 là chuỗi giỏ; #29 kế thừa Coupon. Cần giữ đúng phụ thuộc khi review/merge.

Không đánh dấu toàn bộ nhiệm vụ của Dũng hoàn thành chỉ dựa vào các test này. Chưa kiểm thử tải lớn, chạy đồng thời nhiều người hoặc mọi tình huống upload/transaction.
