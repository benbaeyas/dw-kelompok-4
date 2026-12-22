# Dokumentasi Desain ETL & Source-to-Target Mapping (Tugas Pekan 10 — Final 4 Dimensi)
**Proyek:** Data Warehouse Evaluasi Kinerja Penjualan dan Pencapaian Target (Kinerja Sales vs Target)  
**Kelompok:** Kelompok 4  
**Skema:** Star Schema Versi 2 Final (`sql/ddl_kelompok-4.sql` / `docs/Bukti Gamber/starschema_v2.png`)  
**Target Database:** `adn_kl4-v2` (`dw_kelompok_4`, MySQL/MariaDB)  
**Sumber Database:** `dump-adventureworks` (`adventureworks2`, MySQL/MariaDB)  
**Perubahan Terkait:** [CR-01](perubahan/CR-01.md) (Baris Target `produk_key = -2`), [CR-02](perubahan/CR-02.md) (4 Dimensi Murni OLTP tanpa `dim_kategori_kinerja` + `lookup_tanggal`)

---

# 1. Daftar Tabel Staging (13 Tabel)

Seluruh tabel staging berada di database DW (`adn_kl4-v2`) dengan awalan `stg_`, tanpa constraint (`PK`/`FK`/`CHECK`), dan dikosongkan (`Truncate table`) setiap kali transformasi `t01_ekstrak.ktr` dijalankan:

| No | Tabel Staging | Sumber OLTP (`dump-adventureworks`) | Dipakai Untuk |
|:--:|---|---|---|
| 1 | `stg_salesorderheader` | `sales_salesorderheader` | `fact_kinerja_sales_v2` |
| 2 | `stg_salesorderdetail` | `sales_salesorderdetail` | `fact_kinerja_sales_v2` |
| 3 | `stg_salespersonquotahistory` | `sales_salespersonquotahistory` | `fact_kinerja_sales_v2` |
| 4 | `stg_salesterritoryhistory` | `sales_salesterritoryhistory` | `fact_kinerja_sales_v2` & `dim_wilayah` |
| 5 | `stg_salesterritory` | `sales_salesterritory` | `dim_wilayah` |
| 6 | `stg_countryregion` | `person_countryregion` | `dim_wilayah` |
| 7 | `stg_salesperson` | `sales_salesperson` | `dim_sales_person` (SCD 2) & `fact_kinerja_sales_v2` |
| 8 | `stg_person` | `person_person` | `dim_sales_person` (nama salesperson & nama manager) |
| 9 | `stg_employee` | `humanresources_employee` | `dim_sales_person` (`jobtitle`, `hiredate`, `gender`, `organizationnode`) |
| 10 | `stg_product` | `production_product` | `dim_produk` (`name`, `productnumber`, `color`, `standardcost`, `listprice`) |
| 11 | `stg_productsubcategory` | `production_productsubcategory` | `dim_produk` |
| 12 | `stg_productcategory` | `production_productcategory` | `dim_produk` |
| 13 | `stg_productmodel` | `production_productmodel` | `dim_produk` (`model`) |

*(Rincian kolom per tabel staging terdapat pada [dokumen mapping.md](dokumen%20mapping.md) dan `sql/staging_ddl.sql`).*

---

# 2. Source-to-Target Mapping (STTM) Lengkap

## Target: dim_tanggal (SCD: Tipe 0 — Standar Kelas v1.0)
Sumber utama: Skrip standar sponsor `sql/dim_tanggal_mysql.sql` (2.192 baris: `2010-01-01` s.d. `2015-12-31` + baris `-1`). Tidak diubah oleh ETL.

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| `tanggal_key` | INT | Skrip standar dosen v1.0 | Format `YYYYMMDD` (contoh: `20130315`) | `-1` untuk baris "Tidak diketahui" |
| `tanggal` | DATE | Skrip standar dosen v1.0 | Tanggal kalender (`YYYY-MM-DD`) | `'1900-01-01'` untuk key `-1` |
| `tahun` | INT | Skrip standar dosen v1.0 | `YEAR(d)` | `0` untuk key `-1` |
| `semester` | INT | Skrip standar dosen v1.0 | `IF(MONTH(d) <= 6, 1, 2)` | `0` untuk key `-1` |
| `kuartal` | INT | Skrip standar dosen v1.0 | `QUARTER(d)` (`1` s.d. `4`) | `0` untuk key `-1` |
| `bulan` | INT | Skrip standar dosen v1.0 | `MONTH(d)` (`1` s.d. `12`) | `0` untuk key `-1` |
| `nama_bulan` | VARCHAR(15) | Skrip standar dosen v1.0 | Nama bulan bahasa Indonesia (`Januari`–`Desember`) | `'Tidak diketahui'` untuk key `-1` |
| `minggu_dalam_tahun` | INT | Skrip standar dosen v1.0 | `WEEK(d, 3)` (ISO 8601) | `0` untuk key `-1` |
| `tanggal_dalam_bulan` | INT | Skrip standar dosen v1.0 | `DAY(d)` (`1` s.d. `31`) | `0` untuk key `-1` |
| `hari_dalam_minggu` | INT | Skrip standar dosen v1.0 | `WEEKDAY(d) + 1` (Senin = 1 ... Minggu = 7) | `0` untuk key `-1` |
| `nama_hari` | VARCHAR(15) | Skrip standar dosen v1.0 | Nama hari bahasa Indonesia (`Senin`–`Minggu`) | `'Tidak diketahui'` untuk key `-1` |
| `is_akhir_pekan` | TINYINT(1) | Skrip standar dosen v1.0 | `WEEKDAY(d) >= 5` (`1` Sabtu/Minggu, `0` lainnya) | `0` untuk key `-1` |

---

## Target: dim_wilayah (SCD: Tipe 1)
Sumber utama: `stg_salesterritory` (`sales_salesterritory`), `stg_countryregion` (`person_countryregion`)

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| `wilayah_key` | INT | - | Surrogate key buatan DW (`AUTO_INCREMENT`) | `-1` untuk baris "Tidak diketahui" |
| `territory_id` | INT | `sales_salesterritory.TerritoryID` | Langsung (natural key, `UNIQUE`) | `NULL` hanya pada baris `-1` |
| `nama_wilayah` | VARCHAR(50) | `sales_salesterritory.Name` | Langsung | `'Tidak diketahui'` |
| `kode_negara` | VARCHAR(3) | `sales_salesterritory.CountryRegionCode` | `COALESCE(countryregioncode, 'N/A')` | `'N/A'` |
| `nama_negara` | VARCHAR(50) | `person_countryregion.Name` | `LEFT JOIN` via `CountryRegionCode` | `'Tidak diketahui'` |
| `grup_wilayah` | VARCHAR(50) | `sales_salesterritory.Group` | `COALESCE(grup, 'Tidak diketahui')` | `'Tidak diketahui'` |
| `is_active` | TINYINT(1) | `sales_salesperson`, `sales_salesterritoryhistory` | `1` bila ada salesperson aktif / riwayat `enddate IS NULL`, selain itu `0` | `1` |

---

## Target: dim_produk (SCD: Tipe 1 — Conformed Dimension)
Sumber utama: `stg_product` (`production_product`), `stg_productsubcategory`, `stg_productcategory`, `stg_productmodel`

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| `produk_key` | INT | - | Surrogate key buatan DW (`AUTO_INCREMENT`) | `-1` = Tidak diketahui; **`-2`** = Tanpa Produk (baris target) |
| `product_id` | INT | `production_product.ProductID` | Langsung (natural key, `UNIQUE`) | `-1` dan `-2` pada baris sentinel |
| `nama_produk` | VARCHAR(50) | `production_product.Name` | Langsung | `'Tidak diketahui'` |
| `nomor_produk` | VARCHAR(25) | `production_product.ProductNumber` | Langsung | `'N/A'` |
| `sub_kategori` | VARCHAR(50) | `production_productsubcategory.Name` | `LEFT JOIN` via `ProductSubcategoryID` | `'Tanpa Sub Kategori'` |
| `kategori` | VARCHAR(50) | `production_productcategory.Name` | `LEFT JOIN` via `ProductCategoryID` | `'Tanpa Kategori'` |
| `model` | VARCHAR(50) | `production_productmodel.Name` | `LEFT JOIN` via `ProductModelID` | `'Tanpa Model'` |
| `warna` | VARCHAR(15) | `production_product.Color` | `COALESCE(NULLIF(TRIM(color), ''), 'Tidak ada')` | `'Tidak ada'` |
| `standard_cost` | DECIMAL(14,4) | `production_product.StandardCost` | `COALESCE(standardcost, 0)` | `0.0000` |
| `list_price` | DECIMAL(14,4) | `production_product.ListPrice` | `COALESCE(listprice, 0)` | `0.0000` |

---

## Target: dim_sales_person (SCD: Tipe 2)
Sumber utama: `stg_salesperson` (`sales_salesperson`), `stg_person` (`person_person`), `stg_employee` (`humanresources_employee`)

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| `sales_person_key` | INT | - | Surrogate key buatan DW (`AUTO_INCREMENT`) | `-1` untuk baris "Tidak diketahui" |
| `business_entity_id` | INT | `sales_salesperson.BusinessEntityID` | Langsung (natural key, `UNIQUE` bersama `row_effective_date`) | `-1` pada baris default |
| `nama_lengkap` | VARCHAR(150) | `person_person.FirstName, MiddleName, LastName` | `TRIM(CONCAT_WS(' ', firstname, middlename, lastname))` (SCD Tipe 1) | `'Tidak diketahui'` |
| `jabatan` | VARCHAR(100) | `humanresources_employee.JobTitle` | `LEFT JOIN` via `BusinessEntityID` (SCD Tipe 2) | `'Tidak diketahui'` |
| `gender` | CHAR(1) | `humanresources_employee.Gender` | Langsung (`'M'` / `'F'`, SCD Tipe 1) | `'U'` |
| `manager_id` | INT | `humanresources_employee.BusinessEntityID` (parent `OrganizationNode`) | Self-join `stg_employee` ke node induk `OrganizationNode` (SCD Tipe 2) | `-1` |
| `nama_manager` | VARCHAR(150) | `person_person` (untuk `manager_id`) | `CONCAT_WS(' ', FirstName, MiddleName, LastName)` atasan (SCD Tipe 2) | `'Tidak diketahui'` |
| `tanggal_masuk` | DATE | `humanresources_employee.HireDate` | Format `DATE` (SCD Tipe 1) | `'1900-01-01'` |
| `komisi_pct` | DECIMAL(5,4) | `sales_salesperson.CommissionPct` | `CAST(COALESCE(commissionpct, 0) AS DECIMAL(5,4))` (SCD Tipe 2) | `0.0000` |
| `bonus` | DECIMAL(14,4) | `sales_salesperson.Bonus` | `CAST(COALESCE(bonus, 0) AS DECIMAL(14,4))` (SCD Tipe 2) | `0.0000` |
| `row_effective_date` | DATE | - | Versi pertama `'1900-01-01'`, versi perubahan berikutnya `CURDATE()` | `'1900-01-01'` |
| `row_expiry_date` | DATE | - | Versi aktif `'9999-12-31'`, versi lama ditutup `DATE_SUB(CURDATE(), INTERVAL 1 DAY)` | `'9999-12-31'` |

---

## Target: fact_kinerja_sales_v2
**Grain:** *Satu baris mewakili realisasi penjualan satu sales person dalam satu kuartal kalender untuk satu wilayah dan satu produk tertentu, ditambah satu baris target kuartalan per sales person per wilayah pada `produk_key = -2`.*

| Kolom target | Tipe | Tabel.kolom sumber | Transformasi | Aturan NULL |
|---|---|---|---|---|
| `tanggal_kuartal_key` | INT | `sales_salesorderheader.OrderDate`, `sales_salespersonquotahistory.QuotaDate` | Konversi ke tanggal awal kuartal (`DATE`), lalu **`Database Lookup` (`lookup_tanggal`)** ke `dim_tanggal.tanggal` mengambil `tanggal_key` | `-1` (jika tanggal tidak ditemukan di `dim_tanggal`) |
| `sales_person_key` | INT | `sales_salesorderheader.SalesPersonID`, `sales_salespersonquotahistory.BusinessEntityID` | **`Database Lookup`** ke `dim_sales_person` (`business_entity_id` dan `row_effective_date <= tanggal_kuartal <= row_expiry_date`) | `-1` |
| `wilayah_key` | INT | `sales_salesterritoryhistory.TerritoryID`, `sales_salesperson.TerritoryID` | Wilayah penugasan beririsan kuartal paling baru (`sales_salesterritoryhistory`), fallback `sales_salesperson.TerritoryID`, lalu **`Database Lookup`** ke `dim_wilayah` | `-1` (untuk 3 Sales Manager tanpa teritori) |
| `produk_key` | INT | `sales_salesorderdetail.ProductID` | **`Database Lookup`** ke `dim_produk` via `product_id`. Untuk baris target kuartalan (CR-01) dikirim `product_id = -2` → `produk_key = -2` | `-1` (produk tidak ditemukan) / `-2` (baris target) |
| `target_penjualan` | DECIMAL(14,4) | `sales_salespersonquotahistory.SalesQuota` | `SUM(salesquota)` per salesperson per kuartal; diisi **hanya pada baris `produk_key = -2`** | `NULL` pada baris produk riil & kuartal tanpa target (2014 Q2) |
| `realisasi_penjualan` | DECIMAL(14,4) | `sales_salesorderdetail` (`OrderQty`, `UnitPrice`, `UnitPriceDiscount`) | `ROUND(SUM(orderqty * unitprice * (1 - unitpricediscount)), 4)` untuk `OnlineOrderFlag = 0 AND SalesPersonID IS NOT NULL` | `0.0000` pada baris target `-2` |
| `selisih_realisasi_target` | DECIMAL(14,4) | Hasil agregasi staging | `ROUND(total_realisasi_kuartal - target_penjualan, 4)` pada baris `produk_key = -2` | `NULL` pada baris produk riil & kuartal tanpa target |
| `jumlah_terjual` | INT | `sales_salesorderdetail.OrderQty` | `SUM(orderqty)` per `(kuartal, salesperson, wilayah, produk)` | `0` pada baris target `-2` |

---

# 3. Strategi SCD Tiap Dimensi

| Nama Dimensi | Tipe SCD | Kolom Penting Terkait | Alasan Pemilihan Tipe SCD |
|---|---|---|---|
| **`dim_tanggal`** | **SCD Tipe 0** | Seluruh kolom | Kalender standar sponsor v1.0 bersifat statis (*immutable*), tidak pernah berubah. |
| **`dim_wilayah`** | **SCD Tipe 1** | `nama_wilayah`, `nama_negara`, `grup_wilayah`, `is_active` | Perubahan deskripsi/status wilayah cukup ditimpa (*overwrite*); riwayat mutasi wilayah salesperson dilacak per kuartal melalui `sales_salesterritoryhistory` di fakta. |
| **`dim_produk`** | **SCD Tipe 1** | `nama_produk`, `nomor_produk`, `sub_kategori`, `kategori`, `model`, `warna`, `standard_cost`, `list_price` | Katalog produk standar; fokus analisis pada realisasi vs target dan bauran produk terkini (SCD Tipe 2 telah diterapkan pada `dim_sales_person`). |
| **`dim_sales_person`** | **SCD Tipe 2** | `jabatan`, `komisi_pct`, `bonus`, `manager_id`, `nama_manager` (`row_effective_date`, `row_expiry_date`) | **Melacak Riwayat Historis Staf Penjualan:** Mutasi jabatan, perubahan komisi/bonus, atau perpindahan atasan manajer membuat baris versi baru sehingga kinerja kuartal masa lalu tetap dibaca sesuai kondisi saat transaksi terjadi. |
| **`dim_sales_person`** | **SCD Tipe 1** | `nama_lengkap`, `tanggal_masuk`, `gender` | Perubahan pada nama/gender/tanggal masuk hanya merupakan koreksi administratif (*typo*), tidak perlu membuat versi baru. |

---

# 4. Urutan Load Data (Staging hingga Fakta)

Orkestrasi pada `etl/job_utama.kjb` berjalan berurutan sebagai berikut:
1. **Prasyarat (sekali di awal):** Pasang `sql/dim_tanggal_mysql.sql` (2.192 baris) dan jalankan `sql/ddl_kelompok-4.sql` (membuat 3 dimensi + baris sentinel `-1`/`-2` + tabel fakta `fact_kinerja_sales_v2`).
2. **Entri SQL 1 (`staging_ddl.sql`):** Memastikan seluruh 13 tabel `stg_*` tersedia di database DW `adn_kl4-v2`.
3. **Transformasi 1 (`t01_ekstrak.ktr`):** Mengekstrak 13 tabel sumber dari `dump-adventureworks` ke 13 tabel `stg_*` secara paralel dengan opsi `Truncate table` aktif.
4. **Entri SQL 2 (`kosongkan_dw.sql`):** Mengosongkan `fact_kinerja_sales_v2`, lalu dimensi SCD Tipe 1 (`dim_produk` kecuali `-1`/`-2` dan `dim_wilayah` kecuali `-1`), **tanpa menyentuh** `dim_tanggal` dan riwayat SCD Tipe 2 `dim_sales_person`.
5. **Transformasi 2 (`t02_dim_wilayah.ktr`):** Memuat `dim_wilayah` (SCD Tipe 1).
6. **Transformasi 3 (`t03_dim_produk.ktr`):** Memuat `dim_produk` (SCD Tipe 1, termasuk `model`, `warna`, `standard_cost`).
7. **Transformasi 4 (`t04_dim_sales_person.ktr`):** Memuat `dim_sales_person` dengan mekanisme **SCD Tipe 2** (`jabatan`, `komisi_pct`, `bonus`, `manager_id`, `nama_manager`) dan **SCD Tipe 1** (`nama_lengkap`, `tanggal_masuk`, `gender`).
8. **Transformasi 5 (`t10_fact_kinerja_sales.ktr`):** Membentuk baris realisasi + baris target (`-2`), melakukan **4 `Database Lookup`** (`dim_tanggal`, `dim_sales_person` berbasis rentang tanggal efektif, `dim_wilayah`, `dim_produk` — semuanya default `-1`), lalu menulis ke `fact_kinerja_sales_v2`.
9. **Verifikasi (`rekonsiliasi.sql`):** Menjalankan kueri rekonsiliasi staging vs fakta (memastikan selisih nol dan job aman dijalankan 2x berturut-turut).
