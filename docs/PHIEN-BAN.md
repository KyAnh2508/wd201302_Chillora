# Hai phiên bản bàn giao

| Phiên bản | Vị trí trên máy | Mục đích |
|---|---|---|
| Ba người: Kỳ Anh, Võ Dũng, Tuấn Kiệt | Thư mục gốc dự án `Du-an-01` | Bản chính chuẩn bị cho repo `KyAnh2508/wd201302_Chillora` |
| Hai người: Kỳ Anh, Võ Dũng | `backups/chillora-2-nguoi/` và `backups/chillora-2-nguoi.zip` | Dự phòng, dùng khi Kỳ Anh quyết định chuyển phương án |
| ZIP bản chính ba người | `backups/chillora-3-nguoi-git.zip` | Bản chụp để mang sang máy khác; không có config máy và thư mục backup |
| Trước khi tách MVC | `backups/chillora-truoc-khi-chia-mvc.zip` | Mốc quay lại giao diện đã chạy trước đợt thay đổi này |

Hai bản hiện có cùng chức năng và dữ liệu mẫu. Bảng phân công và comment trách nhiệm khác nhau đúng theo hai ảnh. Bản hai người chưa phải sản phẩm đã hoàn thành mọi nhiệm vụ GĐ2; xem báo cáo ba nhiệm vụ.

Mỗi ZIP có `BACKUP-MANIFEST.json` ghi hash SHA-256 từng file. Khi dùng backup, giải nén vào thư mục dự án riêng trong `htdocs`, tạo cấu hình máy theo `app/config.example.php` nếu cần. Không giải nén đè lên bản chính đang làm việc. Chỉ đổi mã nguồn không tự khôi phục dữ liệu MySQL; JSON mẫu nhập vào DB demo riêng theo hướng dẫn.

Thư mục `backups/` bị chặn truy cập qua Apache và bị loại khỏi Git. Cấu hình riêng `app/config.php` cũng bị loại. Bản gốc của dự án vẫn chạy tại URL hiện tại. Chưa tự thay bản ba người bằng bản hai người và chưa đẩy backup lên GitHub.
