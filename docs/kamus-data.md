# Kamus Data: Data Warehouse Kinerja Sales vs Target (Final 4 Dimensi)

**Kelompok:** 4 (Empat) | **Database DW:** `adn_kl4-v2` (MySQL/MariaDB) | **Skrip:** `sql/ddl_kelompok-4.sql`  
**Versi `dim_tanggal`:** Skrip standar kelas dari sponsor (`sql/dim_tanggal_mysql.sql` / `NEW-dim_tanggal_mysql.sql`), versi **1.0**, **2.192 baris** (`2010-01-01` s.d. `2015-12-31`, ditambah baris `-1`).  
**Star Schema:** Versi 2 Final (**4 Dimensi Murni OLTP + Kalender Standar**, tanpa `dim_kategori_kinerja` sesuai CR-02).  
**Grain Fakta:** *Satu baris per sales person per kuartal per produk (dengan satu baris khusus untuk target kuota per sales person per kuartal pada `produk_key = -2` sesuai CR-01; `wilayah_key` menunjuk wilayah penugasan sales person pada kuartal terkait).*

Cara membaca: kolom **Key** berisi `PK` (Primary Key), `FK` (Foreign Key), `UK` (Unique Key), atau `NK` (Natural Key dari OLTP). Setiap dimensi memiliki baris **`-1` ("Tidak diketahui")** agar key yang tidak ditemukan tidak mematahkan integritas referensial dan tidak membuang baris fakta.

---

## 1. `dim_tanggal` (SCD Tipe 0 — Standar Sponsor v1.0, Tidak Diubah Tim)

Dimensi kalender harian standar kelas yang dibagikan oleh sponsor. Struktur dan isinya tidak diubah. Pada ETL, tanggal transaksi (`OrderDate`) dan tanggal kuota (`QuotaDate`) dipetakan ke tanggal awal kuartal lalu dicocokkan melalui `Database Lookup` ke tabel ini untuk mengunci integritas waktu.

| Kolom | Tipe | Key | Arti | Contoh | Catatan |
|---|---|---|---|---|---|
| `tanggal_key` | INT | PK | Kunci tanggal berformat `YYYYMMDD` | `20130315` | Dipilih format `YYYYMMDD` (bukan angka urut `1, 2, 3`) karena langsung terbaca manusia, urutan angkanya sama dengan urutan kalender, dan seragam lintas kelompok. Baris `-1` = Tidak diketahui. |
| `tanggal` | DATE | UK | Tanggal kalender lengkap | `2013-03-15` | Baris `-1` memakai `1900-01-01` karena kolom `NOT NULL` membutuhkan tanggal valid, sedangkan tahun 1900 berada jauh di luar rentang data AdventureWorks (2011–2014). |
| `tahun` | INT | | Tahun kalender | `2013` | Bernilai `0` pada baris `-1`. Selalu gunakan kolom ini untuk agregasi tahunan (bukan `minggu_dalam_tahun`). |
| `semester` | INT | | `1` untuk Jan–Jun, `2` untuk Jul–Des | `1` | Bernilai `0` pada baris `-1`. |
| `kuartal` | INT | | Kuartal kalender `1` s.d. `4` | `1` | Kuartal kalender (Jan–Mar = Q1). Baris fakta menunjuk ke tanggal pertama tiap kuartal (`01-01`, `04-01`, `07-01`, `10-01`). |
| `bulan` | INT | | Nomor bulan `1` s.d. `12` | `3` | Dipakai sebagai `ordinalColumn` di Mondrian agar bulan tampil urut kalender, bukan abjad. |
| `nama_bulan` | VARCHAR(15) | | Nama bulan bahasa Indonesia | `Maret` | `Januari` s.d. `Desember` (baris `-1`: `'Tidak diketahui'`). |
| `minggu_dalam_tahun` | INT | | Nomor minggu standar ISO 8601 (`1`–`53`) | `11` | Tanggal 1 Januari dapat masuk minggu 52/53 tahun sebelumnya menurut ISO 8601. |
| `tanggal_dalam_bulan` | INT | | Hari ke- dalam bulan (`1`–`31`) | `15` | Bernilai `0` pada baris `-1`. |
| `hari_dalam_minggu` | INT | | Nomor hari dalam minggu (`Senin = 1` s.d. `Minggu = 7`) | `5` | Mengikuti standar ISO 8601 (Senin hari pertama). Verifikasi standar: `20130315` = hari ke-5 (`Jumat`). |
| `nama_hari` | VARCHAR(15) | | Nama hari bahasa Indonesia | `Jumat` | `Senin` s.d. `Minggu` (baris `-1`: `'Tidak diketahui'`). |
| `is_akhir_pekan` | TINYINT(1) | | Penanda akhir pekan (`1` Sabtu/Minggu, `0` hari kerja) | `0` | Tipe boolean di MySQL tersimpan sebagai `TINYINT(1)`. |

---

## 2. `dim_wilayah` (SCD Tipe 1 — Sumber: `sales_salesterritory`, `person_countryregion`)

Wilayah operasional penjualan AdventureWorks beserta negara dan kelompok wilayah makro.

| Kolom | Tipe | Key | Arti | Contoh | Catatan |
|---|---|---|---|---|---|
| `wilayah_key` | INT | PK | Surrogate key buatan DW (`AUTO_INCREMENT`) | `4` | `-1` untuk `"Tidak diketahui"` (menampung 3 Sales Manager tanpa `TerritoryID` tunggal). |
| `territory_id` | INT | NK, UK | ID wilayah asli di OLTP (`sales_salesterritory.TerritoryID`) | `4` | `NULL` hanya pada baris `-1`. |
| `nama_wilayah` | VARCHAR(50) | | Nama wilayah penjualan | `Southwest` | 10 wilayah resmi AdventureWorks + 1 baris `-1` (total 11 baris). |
| `kode_negara` | VARCHAR(3) | | Kode ISO negara | `US` | Baris `-1` memakai `'N/A'`. |
| `nama_negara` | VARCHAR(50) | | Nama resmi negara dari `person_countryregion` | `United States` | `LEFT JOIN` via `CountryRegionCode`. |
| `grup_wilayah` | VARCHAR(50) | | Kelompok kawasan makro | `North America` | Nilai: `North America`, `Europe`, `Pacific`, dan `Tidak diketahui`. |
| `is_active` | TINYINT(1) | | Penanda wilayah aktif (`1` aktif, `0` tidak) | `1` | Diperiksa dari keberadaan salesperson/riwayat penugasan aktif; `CHECK (is_active IN (0, 1))`. |

---

## 3. `dim_produk` (SCD Tipe 1, *Conformed Dimension* — Sumber: `production_product*`)

Katalog lengkap produk AdventureWorks yang digabung (*denormalisasi*) dengan subkategori, kategori, dan model produk.

| Kolom | Tipe | Key | Arti | Contoh | Catatan |
|---|---|---|---|---|---|
| `produk_key` | INT | PK | Surrogate key buatan DW (`AUTO_INCREMENT`) | `12` | `-1` = `"Tidak diketahui"`; **`-2` = `"Tanpa Produk (baris target)"`** sesuai CR-01. Total 506 baris (504 produk OLTP + 2 sentinel). |
| `product_id` | INT | NK, UK | ID produk asli (`production_product.ProductID`) | `749` | Unik per produk (`UNIQUE`). |
| `nama_produk` | VARCHAR(50) | | Nama produk | `Road-150 Red, 62` | Langsung dari `production_product.Name`. |
| `nomor_produk` | VARCHAR(25) | | Kode katalog produk | `BK-R93R-62` | Dari `production_product.ProductNumber`. |
| `sub_kategori` | VARCHAR(50) | | Subkategori produk (`production_productsubcategory.Name`) | `Road Bikes` | `NOT NULL`; produk tanpa subkategori diisi `'Tanpa Sub Kategori'`. |
| `kategori` | VARCHAR(50) | | Kategori makro produk (`production_productcategory.Name`) | `Bikes` | `NOT NULL`; produk tanpa kategori diisi `'Tanpa Kategori'`. |
| `model` | VARCHAR(50) | | Nama model produk (`production_productmodel.Name`) | `Road-150` | Ditambahkan pada CR-02; produk tanpa model diisi `'Tanpa Model'`. |
| `warna` | VARCHAR(15) | | Warna produk (`production_product.Color`) | `Red` | Ditambahkan pada CR-02; jika NULL diisi `'Tidak ada'`. |
| `standard_cost` | DECIMAL(14,4) | | Biaya standar produksi (`production_product.StandardCost`) | `2171.2942` | Ditambahkan pada CR-02; `CHECK (standard_cost >= 0)`. |
| `list_price` | DECIMAL(14,4) | | Harga jual katalog (`production_product.ListPrice`) | `3578.2700` | Memakai `DECIMAL(14,4)` (bukan FLOAT) agar penjumlahan presisi; `CHECK (list_price >= 0)`. |

---

## 4. `dim_sales_person` (SCD Tipe 2 — Sumber: `sales_salesperson`, `person_person`, `humanresources_employee`)

Master staf penjualan beserta informasi atasan manajer, komisi, dan bonus. Perubahan pada atribut Tipe 2 (`jabatan`, `manager_id`, `nama_manager`, `komisi_pct`, `bonus`) otomatis menutup baris versi lama dan membuat baris versi baru.

| Kolom | Tipe | Key | Arti | Contoh | Catatan |
|---|---|---|---|---|---|
| `sales_person_key` | INT | PK | Surrogate key unik per versi | `7` | Satu salesperson dapat memiliki >1 surrogate key saat berubah versi SCD 2. Baris `-1` = `"Tidak diketahui"`. |
| `business_entity_id` | INT | NK, UK* | ID pegawai/salesperson (`sales_salesperson.BusinessEntityID`) | `275` | `UNIQUE` bersama `row_effective_date`. |
| `nama_lengkap` | VARCHAR(150) | | Gabungan `FirstName`, `MiddleName`, `LastName` | `Michael G Blythe` | SCD Tipe 1 (koreksi langsung). |
| `jabatan` | VARCHAR(100) | | Jabatan kerja (`humanresources_employee.JobTitle`) | `Sales Representative` | **SCD Tipe 2** (pemicu versi baru). |
| `gender` | CHAR(1) | | Jenis kelamin (`M` / `F` / `U`) | `M` | Dari `humanresources_employee.Gender` (CR-02); SCD Tipe 1; `CHECK (gender IN ('M','F','U'))`. |
| `manager_id` | INT | | `BusinessEntityID` atasan langsung | `274` | Diturunkan dari induk `OrganizationNode` di `humanresources_employee` (CR-02); **SCD Tipe 2**. |
| `nama_manager` | VARCHAR(150) | | Nama lengkap atasan langsung | `Stephen Y Jiang` | Membentuk hierarki `Manajer > Sales Person` tanpa membuat tabel `dim_manager` terpisah (CR-02); **SCD Tipe 2**. |
| `tanggal_masuk` | DATE | | Tanggal mulai bekerja (`HireDate`) | `2011-05-31` | SCD Tipe 1. |
| `komisi_pct` | DECIMAL(5,4) | | Persentase komisi sebagai desimal | `0.0150` | `0.0150` = 1,5%; **SCD Tipe 2**; `CHECK (0 <= komisi_pct <= 1)`. |
| `bonus` | DECIMAL(14,4) | | Bonus tahunan | `4100.0000` | **SCD Tipe 2**; `CHECK (bonus >= 0)`. |
| `row_effective_date` | DATE | UK* | Tanggal mulai berlaku versi ini (inklusif) | `1900-01-01` | Versi pertama memakai `'1900-01-01'` agar seluruh fakta historis 2011–2014 menemukan barisnya. |
| `row_expiry_date` | DATE | | Tanggal berakhir versi ini (inklusif) | `9999-12-31` | `'9999-12-31'` = versi aktif; `CHECK (row_effective_date <= row_expiry_date)`. |

---

## 5. `fact_kinerja_sales_v2` (Tabel Fakta Utama)

**Grain:** *Satu baris per sales person per kuartal per produk (dengan satu baris khusus untuk target kuota per sales person per kuartal pada `produk_key = -2`).*

| Kolom | Tipe | Key | Arti | Contoh | Catatan |
|---|---|---|---|---|---|
| `tanggal_kuartal_key` | INT | PK, FK → `dim_tanggal` | Tanggal pertama kuartal kalender (`YYYYMMDD`) | `20130401` | Hasil `Database Lookup` (`lookup_tanggal`) ke `dim_tanggal.tanggal` (default `-1`). |
| `sales_person_key` | INT | PK, FK → `dim_sales_person` | Versi salesperson yang berlaku pada kuartal tersebut | `7` | Lookup berdasarkan `business_entity_id` dan rentang `row_effective_date <= tanggal_kuartal <= row_expiry_date`. |
| `wilayah_key` | INT | PK, FK → `dim_wilayah` | Wilayah penugasan salesperson pada kuartal tersebut | `4` | Dari `sales_salesterritoryhistory` (fallback `sales_salesperson.TerritoryID`, default `-1`). |
| `produk_key` | INT | PK, FK → `dim_produk` | Produk yang terjual atau sentinel baris target | `12` / `-2` | `-1` produk tak dikenal; **`-2` baris khusus pembawa target & selisih kuartalan (CR-01)**. |
| `target_penjualan` | DECIMAL(18,8) | | Kuota penjualan kuartalan (`SalesQuota`) | `250000.00000000` | **NULL** pada baris produk riil (`produk_key > 0`) dan kuartal tanpa kuota (2014 Q2). Terisi hanya pada `produk_key = -2`. |
| `realisasi_penjualan` | DECIMAL(18,8) | | Total `LineTotal` pesanan reseller ber-salesperson | `183500.50000000` | `0.00000000` pada baris target `-2`. Aditif penuh lintas semua dimensi tanpa selisih pembulatan (`selisih = 0`). Tanpa pajak & ongkir. |
| `selisih_realisasi_target` | DECIMAL(18,8) | | Total realisasi kuartal salesperson dikurangi target | `-66499.50000000` | Terisi hanya pada baris target `-2` yang berkuota; **NULL** pada baris produk riil & kuartal tanpa target. |
| `jumlah_terjual` | INT | | Total unit produk terjual (`SUM(OrderQty)`) | `42` | `0` pada baris target `-2`. Aditif penuh lintas produk, menggantikan `jumlah_pesanan` (non-aditif). |

**Ringkasan Integritas Fakta:** `PRIMARY KEY` (4 kolom), `4 FOREIGN KEY`, `4 CHECK` (`jumlah_terjual >= 0`, `realisasi_penjualan >= 0`, `target_penjualan IS NULL OR >= 0`, `selisih` wajib NULL bila `target` NULL), serta 3 index sekunder pada FK (`sales_person_key`, `wilayah_key`, `produk_key`).

---

## 6. Hal yang Sengaja Tidak Dimasukkan ke Dimensi/Fakta

| Elemen Sumber / Lama | Alasan Tidak Dimasukkan |
|---|---|
| `dim_kategori_kinerja` (versi lama) | Dihapus melalui **CR-02** karena bukan tabel master OLTP melainkan klasifikasi olahan dari dua measure; status kinerja dihitung dinamis di SQL/MDX/Dashboard. |
| `dim_lokasi_sales` (`AddressTypeID=2`) | Alamat rumah pribadi karyawan, bukan pasar/wilayah penjualan. |
| `dim_metode_kirim` & `Status` | 100% dari 3.806 pesanan reseller bernilai konstan (`ShipMethodID = 5`, `Status = 5`). |
| `sales_salesreason` | 0 baris terkait pesanan reseller (100% hanya pesanan online). |
| `TaxAmt`, `Freight`, `OnlineOrderFlag = 1` | Di luar ruang lingkup piagam proyek. |
