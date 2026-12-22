-- =====================================================================
-- sql/uji_constraint.sql (Final 4 Dimensi — Tanpa dim_kategori_kinerja)
-- Jalankan SATU PERINTAH SEKALI di database `adn_kl4-v2` (setelah
-- `dim_tanggal_mysql.sql` dan `ddl_kelompok-4.sql`).
-- Setiap perintah bertanda GAGAL harus ditolak oleh MySQL/MariaDB.
-- Simpan tangkapan layar pesan error sebagai bukti Pekan 11.
-- =====================================================================

USE `adn_kl4-v2`;

-- Uji 1a: FOREIGN KEY produk. produk_key 99999 tidak ada di dim_produk.
-- Harapan: GAGAL, ERROR 1452 (Cannot add or update a child row: fk_fkjs_produk).
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES
    (20100101, -1, -1, 99999, NULL, 100.0000, NULL, 1);

-- Uji 1b: FOREIGN KEY tanggal (membuktikan fakta terkunci ke dim_tanggal standar dosen).
-- Harapan: GAGAL, ERROR 1452 (Cannot add or update a child row: fk_fkjs_tanggal).
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES
    (20990101, -1, -1, -1, NULL, 100.0000, NULL, 1);

-- Uji 2: CHECK. Jumlah terjual negatif tidak masuk akal.
-- Harapan: GAGAL, ERROR 3819 / 4025 (CHECK constraint ck_fkjs_jumlah failed).
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES
    (20100101, -1, -1, -1, NULL, 100.0000, NULL, -5);

-- Uji 3: PRIMARY KEY. Jalankan perintah ini DUA KALI berturut-turut.
-- Harapan: eksekusi pertama BERHASIL, eksekusi kedua GAGAL ERROR 1062 (Duplicate entry).
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES
    (20100101, -1, -1, -1, NULL, 100.0000, NULL, 1);

-- Uji Tambahan A: NOT NULL pada foreign key fakta (pakai -1, bukan NULL).
-- Harapan: GAGAL, ERROR 1048 (Column 'wilayah_key' cannot be null).
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES
    (20100101, -1, NULL, -2, NULL, 100.0000, NULL, 1);

-- Uji Tambahan B: UNIQUE natural key pada dim_produk (product_id -1 sudah dipakai).
-- Harapan: GAGAL, ERROR 1062 (Duplicate entry '-1' for key 'uq_dim_produk_product').
INSERT INTO dim_produk
    (product_id, nama_produk, nomor_produk, sub_kategori, kategori,
     model, warna, standard_cost, list_price)
VALUES
    (-1, 'Produk Ganda', 'X-01', 'Uji', 'Uji', 'Uji', 'Hitam', 10.0000, 20.0000);

-- Uji Tambahan C: CHECK SCD Tipe 2 (row_effective_date tidak boleh melebihi row_expiry_date).
-- Harapan: GAGAL, ERROR 3819 / 4025 (CHECK constraint ck_dim_sales_person_berlaku failed).
INSERT INTO dim_sales_person
    (business_entity_id, nama_lengkap, jabatan, gender, manager_id, nama_manager,
     tanggal_masuk, komisi_pct, bonus, row_effective_date, row_expiry_date)
VALUES
    (-99, 'Uji SCD', 'Sales Representative', 'M', 274, 'Stephen Y Jiang',
     '2013-01-01', 0.0150, 0.0000, '2013-06-01', '2013-01-01');

-- Bersihkan baris uji setelah selesai
DELETE FROM fact_kinerja_sales_v2 WHERE tanggal_kuartal_key = 20100101;
