-- [VI-MA] Kỳ Anh | Sổ cộng/trừ mã theo tài khoản; nguồn duy nhất chống cộng/trừ lặp.
CREATE TABLE IF NOT EXISTS bien_dong_ma (
 nguon VARCHAR(100) NOT NULL PRIMARY KEY,
 id_nguoi_dung INT UNSIGNED NOT NULL,id_ma_giam_gia INT UNSIGNED NOT NULL,
 id_don_hang INT UNSIGNED NULL,loai VARCHAR(20) NOT NULL,so_luot INT NOT NULL,
 ngay_tao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY ix_vi_ma(id_nguoi_dung,id_ma_giam_gia),
 CONSTRAINT fk_vi_user FOREIGN KEY(id_nguoi_dung) REFERENCES nguoi_dung(id_nguoi_dung) ON DELETE RESTRICT,
 CONSTRAINT fk_vi_ma FOREIGN KEY(id_ma_giam_gia) REFERENCES ma_giam_gia(id_ma_giam_gia) ON DELETE RESTRICT,
 CONSTRAINT fk_vi_don FOREIGN KEY(id_don_hang) REFERENCES don_hang(id_don_hang) ON DELETE RESTRICT,
 CHECK(loai IN ('ban_dau','su_dung','hoan_luot','thuong_don')),
 CHECK((loai='ban_dau' AND so_luot>=0 AND id_don_hang IS NULL) OR (loai='su_dung' AND so_luot=-1 AND id_don_hang IS NOT NULL) OR (loai IN ('hoan_luot','thuong_don') AND so_luot>0 AND id_don_hang IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
