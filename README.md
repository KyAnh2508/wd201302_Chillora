# Chillora — cửa hàng Board Game

[Bàn giao mới theo sheet hai người: 10 PR riêng, thứ tự merge và kết quả kiểm tra](docs/PR-KY-ANH-GD2-GD3.md). Chạy bản đóng gói xem [CHAY-XAMPP.txt](CHAY-XAMPP.txt).

[CV cần làm theo từng thành viên](CV-CAN-LAM.md) — kế hoạch hiện tại và điều kiện bàn giao.

Giao diện Chillora chạy trên XAMPP bằng PHP 8.2, MySQL/PDO và JavaScript. Có danh sách/chi tiết/tìm kiếm/lọc sản phẩm, giỏ hàng, đăng nhập theo vai trò, đơn hàng, mã giảm giá, đánh giá sau mua và giao diện Admin.

Bật Apache/MySQL, tạo `app/config.php` theo `app/config.example.php`, chạy `php database/setup.php`, rồi mở `http://localhost/Du-an-01/`. Trang quản trị: `admin.php`. Tài khoản demo: `admin@chillora.local` / `Chillora@2026`.

- [Hướng dẫn code, vị trí file và luồng dữ liệu](docs/HUONG-DAN-CODE.md)
- [Phân công bản chính ba người](docs/PHAN-CONG.md)
- [Kết quả ba nhiệm vụ và phần còn lại](docs/BAO-CAO-3-NHIEM-VU.md)
- [Bộ 50 sản phẩm và cách bổ sung dữ liệu](docs/DU-LIEU-50-SAN-PHAM.md)
- [Dữ liệu mẫu db.json](database/db.json) — nhập riêng bằng `php database/import-json.php`; DB demo không thay DB web đang dùng.

User/Admin đã tách layout PHP dùng chung; nội dung tương tác lấy JSON qua API. Product và Coupon đã có Model/Controller riêng; các nghiệp vụ khác còn dùng ApiController và helper PDO. Các hạng mục tách Model còn lại và upload file ảnh tiếp tục theo phân công.

Cấu hình máy và backup hai người không đưa vào Git. Không có quản lý kho/vận chuyển hoặc thu tiền trực tuyến.

Sơ đồ được giữ riêng trên máy và loại khỏi Git. Phân công mới nhất xem [CV-CAN-LAM.md](CV-CAN-LAM.md), theo tab BeeStore của WD21302 (1).xlsx.
