# Đóng gói XAMPP — Kỳ Anh

Sheet 2 người dòng 45: đóng gói local, không triển khai hosting. `CHAY-XAMPP.txt` chỉ cách giải nén, cấu hình, seed và mở website. `tools/check-environment.php` chỉ đọc để kiểm tra PHP/extensions/MySQL/schema/assets, không in cấu hình bí mật.

Sau khi commit nguồn, chạy `python3 tools/package-xampp.py`. File ZIP nằm trong `backups/releases/`, được Git bỏ qua. Mỗi file có SHA-256 trong PACKAGE-MANIFEST.json. Chỉ đóng gói file được Git theo dõi; loại config.php, .env, thư viện cài, ảnh upload, backup, sơ đồ và workbook. Nhập schema/dữ liệu mẫu bằng các script có sẵn, không chép CSDL thật vào ZIP.

Bản frontend và nhánh tích hợp thử backend được đóng gói riêng; nhánh tích hợp thử không được merge hay push lên main tự động. Các PR phải được review và merge đúng thứ tự trước khi tạo bản nộp chính thức.

Đã thử ngày 04/12/2026: tạo ZIP, kiểm tra SHA-256/tệp loại trừ, giải nén vào thư mục mới, seed CSDL demo riêng, chạy check-environment; mở bằng Apache và PHP 8.2 của XAMPP ở URL có thư mục con /Chillora. `tests/check-mvc.php` đạt URL cũ, bộ lọc/quyền và .htaccess chặn thư mục riêng; test trình duyệt chỉ đọc đạt desktop/mobile trên bản giải nén. Không sửa cấu hình Apache/MySQL chính của máy.
