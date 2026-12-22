# Panduan ETL Pentaho: Kelompok 4, Kinerja Sales vs Target

Job `etl/job_utama.kjb` mengisi seluruh Data Warehouse (`adn_kl4-v2`) dari AdventureWorks (`dump-adventureworks`) sekali jalan, menggunakan **4 dimensi murni OLTP** (`dim_tanggal` standar dosen v1.0, `dim_wilayah`, `dim_produk`, `dim_sales_person` SCD Tipe 2) tanpa dimensi turunan `dim_kategori_kinerja` (CR-02), serta aman dijalankan ulang (idempoten) tanpa data ganda.

## 1. Isi Paket ETL & SQL

| Berkas | Fungsi |
|---|---|
| `etl/job_utama.kjb` | Job utama: buat staging (13 tabel) → `t01` → kosongkan fakta & dimensi Tipe 1 → `t02`, `t03`, `t04` → `t10` → Success |
| `etl/t01_ekstrak.ktr` | 13 pasang `Table input` → `Table output` (sumber OLTP → `stg_*`, *Truncate table*), termasuk `stg_productmodel`, `gender`/`organizationnode`, dan `color`/`standardcost`/`productmodelid` |
| `etl/t02_dim_wilayah.ktr` | Staging → `dim_wilayah` (SCD Tipe 1, menjaga baris `-1` "Tidak diketahui") |
| `etl/t03_dim_produk.ktr` | Staging (`stg_product`, `stg_productsubcategory`, `stg_productcategory`, `stg_productmodel`) → `dim_produk` (SCD Tipe 1, mengisi `model`, `warna`, `standard_cost`, `list_price`, menjaga baris `-1` dan `-2`) |
| `etl/t04_dim_sales_person.ktr` | Staging (`stg_salesperson`, `stg_person`, `stg_employee` self-join hierarki `OrganizationNode`) → `dim_sales_person` dengan **SCD Tipe 2** (`jabatan`, `manager_id`, `nama_manager`, `komisi_pct`, `bonus`) dan **SCD Tipe 1** (`nama_lengkap`, `tanggal_masuk`, `gender`) |
| `etl/t10_fact_kinerja_sales.ktr` | Query berbentuk grain (CR-01: baris produk + baris target `produk_key = -2`) → **4 `Database lookup`** (`lookup_tanggal` ke `dim_tanggal`, `lookup_sales_person` SCD 2 dengan rentang tanggal efektif, `lookup_wilayah`, `lookup_produk` — semua default `-1`) → `fact_kinerja_sales_v2` |
| `sql/staging_ddl.sql`, `sql/kosongkan_dw.sql` | Dipasang juga langsung di dalam `job_utama.kjb` sebagai entri SQL (`kosongkan_dw.sql` mempertahankan riwayat `dim_sales_person`, `dim_tanggal`, dan baris sentinel `-1`/`-2`) |
| `sql/query_t01…t10_*.sql` | Salinan query tiap `Table input`, untuk dilampirkan di dokumen mapping (`docs/mapping.md`) |
| `sql/cek_sumber_vs_staging.sql` | Perbandingan jumlah baris 13 tabel sumber OLTP vs staging (jalankan bagian A di `dump-adventureworks`, bagian B di `adn_kl4-v2`) |
| `sql/rekonsiliasi.sql` | Bukti angka cocok (Staging vs DW), audit baris `-1`, audit 2014 Q2, distribusi status dinamis (tanpa `dim_kategori_kinerja`), dan integritas SCD Tipe 2 |
| `sql/uji_pertanyaan_bisnis.sql` | SQL pembanding untuk 5 pertanyaan bisnis Q1–Q5 (bahan validasi MDX vs SQL Pekan 13) |

## 2. Cara Menjalankan

1. Di database target `adn_kl4-v2`: pastikan `sql/dim_tanggal_mysql.sql` (standar dosen v1.0, 2.192 baris) dan `sql/ddl_kelompok-4.sql` sudah dijalankan tanpa error.
2. Pastikan `mysql-connector-j.jar` tersedia di folder `lib` Pentaho Data Integration, lalu buka Spoon.
3. Buka `etl/job_utama.kjb`. Setiap file membawa dua koneksi bernama `dump-adventureworks_kel4` (DB sumber `dump-adventureworks`) dan `adn_kl4-v2` (DB target `adn_kl4-v2`), server `localhost:3306`, user `root`, password kosong. Ubah di Spoon bila berbeda (klik kanan koneksi → *Share* agar berlaku untuk seluruh transformasi).
4. Jalankan job melalui Spoon (*Run*) atau dari terminal memakai **Kitchen**:
   ```powershell
   Kitchen.bat /file:"E:\UPN\Semester 7\Data Warehouse dan OLAP - Par. A\EAS_FP\karepmulah\NEW\dw-kelompok-4\etl\job_utama.kjb" /level:Basic
   ```
5. Jalankan `sql/cek_sumber_vs_staging.sql` dan `sql/rekonsiliasi.sql` di `adn_kl4-v2`, simpan tangkapan layar hasil rekonsiliasi (termasuk Bagian F untuk bukti SCD Tipe 2).
6. **Uji idempotensi (2× jalan):** Jalankan `job_utama.kjb` sekali lagi, lalu jalankan `sql/rekonsiliasi.sql` ulang. Jumlah baris `fact_kinerja_sales_v2` (16.888) dan baris aktif tiap dimensi harus tetap identik tanpa error *duplicate key*.

## 3. Keputusan Desain (Panduan Steering Review)

| Topik | Keputusan | Alasan |
|---|---|---|
| Penguncian `dim_tanggal` (Dosen v1.0) | Di `t01`, kolom tanggal sumber dibaca sebagai teks `YYYY-MM-DD` (`DATE_FORMAT`). Di `t10`, `tanggal_kuartal` (awal kuartal) dikirim sebagai tipe `DATE` asli ke `lookup_tanggal` (`dim_tanggal.tanggal` → `tanggal_kuartal_key`, default `-1`) | Menghindari pergeseran zona waktu JDBC di `t01`, sekaligus mengunci seluruh tanggal fakta agar valid terhadap kalender `dim_tanggal` standar dosen (`fk_fkjs_tanggal`) dan kompatibel dengan lookup rentang tanggal SCD Tipe 2 di `dim_sales_person` |
| Realisasi Penjualan | `OrderQty × UnitPrice × (1 − UnitPriceDiscount)` untuk pesanan `OnlineOrderFlag = 0` dengan `SalesPersonID IS NOT NULL` | Sama persis dengan `LineTotal` tanpa pajak dan ongkos kirim, serta tidak bergantung pada kolom turunan |
| Kuartal Kuota | Kuartal dari `QuotaDate`, kuota per salesperson per kuartal dijumlahkan (`SUM(SalesQuota)`) | Tanggal kuota di OLTP tidak selalu tanggal 1 kuartal (mis. 31 Mei). `SUM` aman apabila ada lebih dari satu entri kuota dalam satu kuartal |
| Wilayah Historis | Mengambil riwayat penugasan (`stg_salesterritoryhistory`) yang beririsan dengan kuartal (mulai paling akhir); jika tidak ada, pakai `TerritoryID` di `stg_salesperson`; jika tetap `NULL` (3 Sales Manager: 274, 285, 287) → `wilayah_key = -1` | Sesuai kamus data: merepresentasikan wilayah penugasan historis pada kuartal terkait tanpa membuang data 3 Sales Manager |
| CR-01 (`produk_key = -2`) | `target_penjualan` dan `selisih_realisasi_target` hanya diisi di baris khusus `produk_key = -2` (1 baris per salesperson × kuartal bertarget). Baris produk asli membawa `realisasi_penjualan` & `jumlah_terjual`, sementara target & selisih bernilai `NULL` | Memungkinkan drill-down realisasi & unit terjual hingga tingkat produk/subkategori/kategori/model tanpa menggandakan angka target (*fan-out target*) |
| CR-02 (Penghapusan `dim_kategori_kinerja`) | Tidak ada transformasi `t05_dim_kategori_kinerja`. Status pencapaian (`TERCAPAI` / `BELUM_TERCAPAI` / `TANPA_TARGET` / `TARGET_SAJA`) dihitung dinamis dari `selisih_realisasi_target` dan `target_penjualan` pada baris `produk_key = -2` di SQL/MDX/Dashboard | Mematuhi prinsip Kimball bahwa seluruh tabel dimensi harus bersumber murni dari tabel master OLTP, bukan dimensi hasil klasifikasi turunan |
| `dim_sales_person` (SCD Tipe 2) | Pemuatan awal memakai `row_effective_date = 1900-01-01` dan `row_expiry_date = 9999-12-31`. Perubahan `jabatan`, `manager_id`, `nama_manager`, `komisi_pct`, atau `bonus` menutup versi lama (`CURDATE() - 1`) dan menyisipkan versi baru (`CURDATE()` s.d. `9999-12-31`). Perubahan `nama_lengkap`, `tanggal_masuk`, atau `gender` diperbarui langsung (SCD Tipe 1) | Mempertahankan riwayat kinerja saat terjadi perubahan jabatan, atasan/manajer, komisi, atau bonus sekaligus mengintegrasikan hierarki Manajer langsung di dalam `dim_sales_person` (tanpa over-splitting) |
| Strategi Muat Ulang | `fact_kinerja_sales_v2` dan dimensi Tipe 1 (`dim_wilayah`, `dim_produk`) dikosongkan setiap run (menjaga baris `-1`/`-2`), sedangkan `dim_sales_person` (SCD Tipe 2) dan `dim_tanggal` (standar dosen) dipertahankan | Menjamin idempotensi run berulang tanpa merusak versi historis SCD Tipe 2 |

## 4. Hal yang Perlu Diketahui Tim & OLAP/Dashboard

- **Rumus Pencapaian % (MDX & SQL):** `(SUM(target_penjualan) + SUM(selisih_realisasi_target)) / SUM(target_penjualan)`. Karena target dan selisih hanya berada pada baris `produk_key = -2`, rumus ini akurat di agregasi tahun/kuartal/wilayah/salesperson/manajer mana pun dan otomatis mengecualikan kuartal tanpa target (2014 Q2).
- **Menghitung Kuartal Tercapai (Q3 & Q5):** Hitung langsung pada baris target (`produk_key = -2 AND target_penjualan IS NOT NULL AND selisih_realisasi_target >= 0`), tanpa perlu tabel `dim_kategori_kinerja`.
- **Aturan Penggunaan `dim_produk`:** Jangan membandingkan `target_penjualan` saat memfilter satu produk/kategori tertentu, karena target tidak dipecah per produk di OLTP. Gunakan `dim_produk` untuk membedah kontribusi `realisasi_penjualan`, `jumlah_terjual`, dan `realisasi_per_unit` (termasuk Q4).
- **Salesperson Tanpa Wilayah (3 Sales Manager: 274, 285, 287):** Dipetakan ke `wilayah_key = -1` ("Tidak diketahui") dan tetap tercatat di bawah VP of Sales (`Brian S Welcker`) pada atribut `nama_manager`.
- **Catatan Pengujian SCD Tipe 2:** Karena `UNIQUE KEY (business_entity_id, row_effective_date)` aktif di `dim_sales_person`, simulasi perubahan atribut Tipe 2 pada `business_entity_id` yang sama akan menghasilkan versi baru pada tanggal kalender (`CURDATE()`) yang berbeda dari `row_effective_date` baris aktif sebelumnya.

---

## 5. Bukti Pengujian Eksekusi ETL (Spoon & Idempotensi)

> [!IMPORTANT]
> Tangkapan layar di bawah merupakan baseline pengujian arsitektur sebelumnya (sebelum CR-02 menghapus `t05_dim_kategori_kinerja` dan menambah `stg_productmodel` + `lookup_tanggal`). Setelah menjalankan `sql/ddl_kelompok-4.sql` dan `etl/job_utama.kjb` versi terbaru di komputer lokal, perbarui tangkapan layar di bawah dengan hasil eksekusi 4-dimensi terbaru (alur: `START` → `SQL buat staging (13 tabel)` → `t01` → `SQL kosongkan fakta & dimensi Tipe 1` → `t02` → `t03` → `t04` → `t10` → `Success`).

### 5.1. Bukti Eksekusi ETL Pertama (Run 1)
* **Alur Eksekusi Final (CR-02):** `START` → `SQL buat staging (jika belum ada)` → `t01 ekstrak sumber ke staging` → `SQL kosongkan fakta dan dimensi` → `t02 dim_wilayah` → `t03 dim_produk` → `t04 dim_sales_person` → `t10 fakta kinerja sales` → `Success`.
* **Target Metrik Proses:**
  * Ekstraksi staging: 13 tabel (`stg_*`) dengan jumlah baris identik terhadap OLTP.
  * Output dimensi aktif: `dim_tanggal` (2.192), `dim_wilayah` (11), `dim_produk` (506), `dim_sales_person` (18).
  * Lookup di `t10`: `lookup_tanggal`, `lookup_sales_person` (SCD 2), `lookup_wilayah`, `lookup_produk` (semua default `-1`).
  * Output `fact_kinerja_sales_v2`: **16.888 baris** (`E=0`).

![Bukti Uji Eksekusi ETL Pentaho (Run 1)](<Bukti Gamber/uji_ETL 1.jpeg>)

*Gambar 5.1: Tangkapan layar baseline eksekusi `job_utama.kjb` pada Spoon (Run 1 — perbarui setelah eksekusi ulang pasca-CR-02).*

### 5.2. Bukti Uji Idempotensi / Eksekusi Ulang (Run 2)
* Eksekusi ulang `job_utama.kjb` secara langsung tanpa intervensi manual harus menghasilkan kembali **16.888 baris fakta** (`E=0`) dan **18 baris aktif `dim_sales_person`** tanpa error *duplicate key*.

![Bukti Uji Idempotensi ETL Pentaho (Run 2)](<Bukti Gamber/Uji_ETL 2.jpeg>)

*Gambar 5.2: Tangkapan layar baseline uji idempotensi `job_utama.kjb` pada Spoon (Run 2 — perbarui setelah eksekusi ulang pasca-CR-02).*
