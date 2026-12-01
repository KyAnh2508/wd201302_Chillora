<?php
// [GD1-DB] Phụ trách: Kỳ Anh | Cấu hình mẫu cho Database; chép thành config.php khi cần cấu hình riêng trên máy.
// [GD1-DB] Phụ trách: Kỳ Anh | Mẫu cấu hình cho Git; chép thành config.php để chỉnh riêng trên máy.
return [
    "dsn" =>
        getenv("CHILLORA_DB_DSN") ?:
        "mysql:host=localhost;dbname=chillora_du_an_01;charset=utf8mb4",
    "user" => getenv("CHILLORA_DB_USER") ?: "root",
    "password" => getenv("CHILLORA_DB_PASSWORD") ?: "",
];
