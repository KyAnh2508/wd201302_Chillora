-- [GD1-DB] Phụ trách: Kỳ Anh | 8 bảng theo ERD; setup.php/import-json.php tạo schema trước khi seed dữ liệu.
CREATE TABLE IF NOT EXISTS nguoi_dung (
 id_nguoi_dung INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ho_ten VARCHAR(100) NOT NULL,email VARCHAR(254) NOT NULL UNIQUE,
 mat_khau_hash VARCHAR(255) NOT NULL,so_dien_thoai VARCHAR(20) NOT NULL DEFAULT '',
 vai_tro VARCHAR(20) NOT NULL DEFAULT 'khach_hang',trang_thai VARCHAR(20) NOT NULL DEFAULT 'hoat_dong',
 ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS danh_muc (
 id_danh_muc INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,ten_danh_muc VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS san_pham (
 id_san_pham INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,id_danh_muc INT UNSIGNED NOT NULL,
 ten_san_pham VARCHAR(150) NOT NULL,mo_ta TEXT NOT NULL,gia_ban DECIMAL(12,2) NOT NULL,
 anh_dai_dien VARCHAR(255) NOT NULL,so_nguoi_min SMALLINT UNSIGNED NOT NULL,so_nguoi_max SMALLINT UNSIGNED NOT NULL,
 do_tuoi_min SMALLINT UNSIGNED NOT NULL,thoi_gian_phut SMALLINT UNSIGNED NOT NULL,
 trang_thai VARCHAR(20) NOT NULL DEFAULT 'hien',ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_sp_danh_muc FOREIGN KEY(id_danh_muc) REFERENCES danh_muc(id_danh_muc) ON DELETE RESTRICT,
 CHECK(gia_ban>=0),CHECK(so_nguoi_min>0 AND so_nguoi_max>=so_nguoi_min),CHECK(thoi_gian_phut>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS gio_hang (
 id_nguoi_dung INT UNSIGNED NOT NULL,id_san_pham INT UNSIGNED NOT NULL,so_luong INT UNSIGNED NOT NULL,
 PRIMARY KEY(id_nguoi_dung,id_san_pham),
 CONSTRAINT fk_gio_user FOREIGN KEY(id_nguoi_dung) REFERENCES nguoi_dung(id_nguoi_dung) ON DELETE CASCADE,
 CONSTRAINT fk_gio_sp FOREIGN KEY(id_san_pham) REFERENCES san_pham(id_san_pham) ON DELETE CASCADE,
 CHECK(so_luong BETWEEN 1 AND 99)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ma_giam_gia (
 id_ma_giam_gia INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,ma_code VARCHAR(50) NOT NULL UNIQUE,
 loai_giam VARCHAR(20) NOT NULL,gia_tri DECIMAL(12,2) NOT NULL,don_toi_thieu DECIMAL(12,2) NOT NULL DEFAULT 0,
 giam_toi_da DECIMAL(12,2) NULL,bat_dau DATETIME NOT NULL,ket_thuc DATETIME NOT NULL,
 -- gioi_han_luot giữ tương thích dữ liệu cũ; ví mã dùng ba cột cấu hình dưới đây.
 gioi_han_luot INT UNSIGNED NULL,trang_thai VARCHAR(20) NOT NULL DEFAULT 'bat',
 luot_ban_dau INT UNSIGNED NOT NULL DEFAULT 1,nguong_nhan DECIMAL(12,2) NULL,luot_thuong INT UNSIGNED NOT NULL DEFAULT 1,
 CHECK(loai_giam IN ('phan_tram','so_tien')),CHECK(gia_tri>0 AND (loai_giam<>'phan_tram' OR gia_tri<=100)),
 CHECK(don_toi_thieu>=0),CHECK(giam_toi_da IS NULL OR giam_toi_da>0),CHECK(ket_thuc>bat_dau),
 CHECK(gioi_han_luot IS NULL OR gioi_han_luot>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS don_hang (
 id_don_hang INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,id_nguoi_dung INT UNSIGNED NOT NULL,
 id_ma_giam_gia INT UNSIGNED NULL,ma_don_hang VARCHAR(30) NOT NULL UNIQUE,
 ten_lien_he VARCHAR(100) NOT NULL,email_lien_he VARCHAR(254) NOT NULL,sdt_lien_he VARCHAR(20) NOT NULL,
 ghi_chu TEXT NOT NULL,tien_giam DECIMAL(12,2) NOT NULL DEFAULT 0,tong_tien DECIMAL(12,2) NOT NULL,
 trang_thai VARCHAR(20) NOT NULL DEFAULT 'cho_xac_nhan',ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 ngay_cap_nhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_don_user FOREIGN KEY(id_nguoi_dung) REFERENCES nguoi_dung(id_nguoi_dung) ON DELETE RESTRICT,
 CONSTRAINT fk_don_ma FOREIGN KEY(id_ma_giam_gia) REFERENCES ma_giam_gia(id_ma_giam_gia) ON DELETE RESTRICT,
 CHECK(tien_giam>=0 AND tong_tien>=0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS chi_tiet_don_hang (
 id_don_hang INT UNSIGNED NOT NULL,id_san_pham INT UNSIGNED NOT NULL,ten_san_pham VARCHAR(150) NOT NULL,
 don_gia DECIMAL(12,2) NOT NULL,so_luong INT UNSIGNED NOT NULL,
 PRIMARY KEY(id_don_hang,id_san_pham),
 CONSTRAINT fk_ct_don FOREIGN KEY(id_don_hang) REFERENCES don_hang(id_don_hang) ON DELETE RESTRICT,
 CONSTRAINT fk_ct_sp FOREIGN KEY(id_san_pham) REFERENCES san_pham(id_san_pham) ON DELETE RESTRICT,
 CHECK(don_gia>=0 AND so_luong>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS danh_gia (
 id_don_hang INT UNSIGNED NOT NULL,id_san_pham INT UNSIGNED NOT NULL,so_sao TINYINT UNSIGNED NOT NULL,
 noi_dung TEXT NOT NULL,ngay_danh_gia DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id_don_hang,id_san_pham),
 CONSTRAINT fk_danh_gia_mon_da_mua FOREIGN KEY(id_don_hang,id_san_pham) REFERENCES chi_tiet_don_hang(id_don_hang,id_san_pham) ON DELETE RESTRICT,
 CHECK(so_sao BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
