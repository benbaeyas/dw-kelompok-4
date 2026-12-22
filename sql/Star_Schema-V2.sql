-- =====================================================================
-- Kelompok 4 | Proses Bisnis: Kinerja Sales vs Target
-- File    : sql/Star_Schema-V2.sql
-- Versi   : Star Schema Versi 2 Final (4 Dimensi Murni OLTP + 1 Fakta)
-- Database: adn_kl4-v2 (MySQL 8 / MariaDB InnoDB)
--
-- Deskripsi:
--   Skrip pendamping Star_Schema-V1.sql yang mendefinisikan struktur fisik
--   Star Schema Versi 2 Final (selaras 100% dengan sql/ddl_kelompok-4.sql):
--     1. dim_tanggal          (standar kelas DW v1.0; isi 2.192 baris dari dim_tanggal_mysql.sql)
--     2. dim_wilayah          (SCD Tipe 1 + baris sentinel -1)
--     3. dim_produk           (Conformed, SCD Tipe 1 + baris sentinel -1 & -2)
--     4. dim_sales_person     (SCD Tipe 2 + hierarki Manajer + baris sentinel -1)
--     5. fact_kinerja_sales_v2 (4 Foreign Key, 4 CHECK, 3 secondary index)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `adn_kl4-v2`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `adn_kl4-v2`;

-- ---------------------------------------------------------------------
-- 1. Bersihkan tabel lama (fakta dulu, lalu dimensi milik tim)
--    dim_tanggal TIDAK di-DROP agar 2.192 baris standar dosen tetap utuh.
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `adn_kl4-v2`.fact_kinerja_sales_v2;
DROP TABLE IF EXISTS `adn_kl4-v2`.dim_kategori_kinerja;
DROP TABLE IF EXISTS `adn_kl4-v2`.dim_sales_person;
DROP TABLE IF EXISTS `adn_kl4-v2`.dim_produk;
DROP TABLE IF EXISTS `adn_kl4-v2`.dim_wilayah;

-- ---------------------------------------------------------------------
-- 2. Tabel Dimensi 1: dim_tanggal (Standar Dosen v1.0)
--    Jalankan sql/dim_tanggal_mysql.sql untuk mengisi 2.192 baris kalender.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `adn_kl4-v2`.dim_tanggal (
    tanggal_key          INT          NOT NULL PRIMARY KEY,
    tanggal              DATE         NOT NULL UNIQUE,
    tahun                INT          NOT NULL,
    semester             INT          NOT NULL,
    kuartal              INT          NOT NULL,
    bulan                INT          NOT NULL,
    nama_bulan           VARCHAR(15)  NOT NULL,
    minggu_dalam_tahun   INT          NOT NULL,
    tanggal_dalam_bulan  INT          NOT NULL,
    hari_dalam_minggu    INT          NOT NULL,
    nama_hari            VARCHAR(15)  NOT NULL,
    is_akhir_pekan       TINYINT(1)   NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci
  COMMENT = 'Dimensi tanggal standar kelas DW, versi 1.0';

-- ---------------------------------------------------------------------
-- 3. Tabel Dimensi 2: dim_wilayah (SCD Tipe 1)
-- ---------------------------------------------------------------------
CREATE TABLE `adn_kl4-v2`.dim_wilayah (
    wilayah_key   INT           NOT NULL AUTO_INCREMENT,
    territory_id  INT           NULL,
    nama_wilayah  VARCHAR(50)   NOT NULL,
    kode_negara   VARCHAR(3)    NOT NULL,
    nama_negara   VARCHAR(50)   NOT NULL,
    grup_wilayah  VARCHAR(50)   NOT NULL,
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    PRIMARY KEY (wilayah_key),
    UNIQUE KEY uq_dim_wilayah_territory (territory_id),
    CONSTRAINT ck_dim_wilayah_active CHECK (is_active IN (0, 1))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Dimensi wilayah penjualan (sales_salesterritory + person_countryregion), SCD tipe 1';

INSERT INTO `adn_kl4-v2`.dim_wilayah
    (wilayah_key, territory_id, nama_wilayah, kode_negara, nama_negara, grup_wilayah, is_active)
VALUES
    (-1, NULL, 'Tidak diketahui', 'N/A', 'Tidak diketahui', 'Tidak diketahui', 1);

-- ---------------------------------------------------------------------
-- 4. Tabel Dimensi 3: dim_produk (Conformed Dimension, SCD Tipe 1)
-- ---------------------------------------------------------------------
CREATE TABLE `adn_kl4-v2`.dim_produk (
    produk_key     INT           NOT NULL AUTO_INCREMENT,
    product_id     INT           NOT NULL,
    nama_produk    VARCHAR(50)   NOT NULL,
    nomor_produk   VARCHAR(25)   NOT NULL,
    sub_kategori   VARCHAR(50)   NOT NULL,
    kategori       VARCHAR(50)   NOT NULL,
    model          VARCHAR(50)   NOT NULL,
    warna          VARCHAR(15)   NOT NULL,
    standard_cost  DECIMAL(14,4) NOT NULL,
    list_price     DECIMAL(14,4) NOT NULL,
    PRIMARY KEY (produk_key),
    UNIQUE KEY uq_dim_produk_product (product_id),
    CONSTRAINT ck_dim_produk_cost  CHECK (standard_cost >= 0),
    CONSTRAINT ck_dim_produk_price CHECK (list_price >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Dimensi produk (production_product + subcat + cat + model), SCD tipe 1';

INSERT INTO `adn_kl4-v2`.dim_produk
    (produk_key, product_id, nama_produk, nomor_produk, sub_kategori, kategori,
     model, warna, standard_cost, list_price)
VALUES
    (-1, -1, 'Tidak diketahui',             'N/A', 'Tidak diketahui', 'Tidak diketahui', 'Tidak diketahui', 'Tidak ada', 0.0000, 0.0000),
    (-2, -2, 'Tanpa Produk (baris target)', 'N/A', 'Tidak berlaku',   'Tidak berlaku',   'Tidak berlaku',   'Tidak ada', 0.0000, 0.0000);

-- ---------------------------------------------------------------------
-- 5. Tabel Dimensi 4: dim_sales_person (SCD Tipe 2 + Hierarki Manajer)
-- ---------------------------------------------------------------------
CREATE TABLE `adn_kl4-v2`.dim_sales_person (
    sales_person_key    INT           NOT NULL AUTO_INCREMENT,
    business_entity_id  INT           NOT NULL,
    nama_lengkap        VARCHAR(150)  NOT NULL,
    jabatan             VARCHAR(100)  NOT NULL,
    gender              CHAR(1)       NOT NULL,
    manager_id          INT           NOT NULL,
    nama_manager        VARCHAR(150)  NOT NULL,
    tanggal_masuk       DATE          NOT NULL,
    komisi_pct          DECIMAL(5,4)  NOT NULL,
    bonus               DECIMAL(14,4) NOT NULL,
    row_effective_date  DATE          NOT NULL,
    row_expiry_date     DATE          NOT NULL DEFAULT '9999-12-31',
    PRIMARY KEY (sales_person_key),
    UNIQUE KEY uq_dim_sales_person_versi (business_entity_id, row_effective_date),
    CONSTRAINT ck_dim_sales_person_berlaku CHECK (row_effective_date <= row_expiry_date),
    CONSTRAINT ck_dim_sales_person_gender  CHECK (gender IN ('M', 'F', 'U')),
    CONSTRAINT ck_dim_sales_person_komisi  CHECK (komisi_pct >= 0 AND komisi_pct <= 1),
    CONSTRAINT ck_dim_sales_person_bonus   CHECK (bonus >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Dimensi salesperson (sales_salesperson + employee + person), SCD tipe 2';

INSERT INTO `adn_kl4-v2`.dim_sales_person
    (sales_person_key, business_entity_id, nama_lengkap, jabatan, gender,
     manager_id, nama_manager, tanggal_masuk, komisi_pct, bonus,
     row_effective_date, row_expiry_date)
VALUES
    (-1, -1, 'Tidak diketahui', 'Tidak diketahui', 'U',
     -1, 'Tidak diketahui', '1900-01-01', 0.0000, 0.0000,
     '1900-01-01', '9999-12-31');

-- ---------------------------------------------------------------------
-- 6. Tabel Fakta: fact_kinerja_sales_v2
--    Grain: baris realisasi per (kuartal x salesperson x wilayah x produk)
--           + baris target per (kuartal x salesperson x wilayah) di produk_key = -2
-- ---------------------------------------------------------------------
CREATE TABLE `adn_kl4-v2`.fact_kinerja_sales_v2 (
    tanggal_kuartal_key       INT           NOT NULL,
    sales_person_key          INT           NOT NULL,
    wilayah_key               INT           NOT NULL,
    produk_key                INT           NOT NULL,
    target_penjualan          DECIMAL(14,4) NULL,
    realisasi_penjualan       DECIMAL(14,4) NOT NULL,
    selisih_realisasi_target  DECIMAL(14,4) NULL,
    jumlah_terjual            INT           NOT NULL,
    PRIMARY KEY (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key),
    KEY ix_fkjs_sales_person (sales_person_key),
    KEY ix_fkjs_wilayah      (wilayah_key),
    KEY ix_fkjs_produk       (produk_key),
    CONSTRAINT ck_fkjs_jumlah    CHECK (jumlah_terjual >= 0),
    CONSTRAINT ck_fkjs_realisasi CHECK (realisasi_penjualan >= 0),
    CONSTRAINT ck_fkjs_target    CHECK (target_penjualan IS NULL OR target_penjualan >= 0),
    CONSTRAINT ck_fkjs_selisih   CHECK (target_penjualan IS NOT NULL OR selisih_realisasi_target IS NULL),
    CONSTRAINT fk_fkjs_tanggal      FOREIGN KEY (tanggal_kuartal_key)
        REFERENCES `adn_kl4-v2`.dim_tanggal (tanggal_key),
    CONSTRAINT fk_fkjs_sales_person FOREIGN KEY (sales_person_key)
        REFERENCES `adn_kl4-v2`.dim_sales_person (sales_person_key),
    CONSTRAINT fk_fkjs_wilayah      FOREIGN KEY (wilayah_key)
        REFERENCES `adn_kl4-v2`.dim_wilayah (wilayah_key),
    CONSTRAINT fk_fkjs_produk       FOREIGN KEY (produk_key)
        REFERENCES `adn_kl4-v2`.dim_produk (produk_key)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Fakta kinerja sales vs target (Final 4 Dimensi: grain salesperson x kuartal x wilayah x produk + target -2)';
