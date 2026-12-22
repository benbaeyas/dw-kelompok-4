# Laporan Progres Pekan 13

Kelompok : 4 (Empat)  
Proses bisnis : Kinerja Sales vs Target  
Status : Hijau  

---

## 1. Target dan capaian

| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :---: | :--- |
| **`etl/t01_ekstrak.ktr`**<br>Menyalin seluruh 13 tabel sumber OLTP ke staging (`stg_*`). Jumlah baris sumber dan staging identik. | [Selesai] | [`etl/t01_ekstrak.ktr`](../etl/t01_ekstrak.ktr), [`sql/cek_sumber_vs_staging.sql`](../sql/cek_sumber_vs_staging.sql) |
| **Transformasi tiap dimensi**<br>Satu file `.ktr` per dimensi (`t02_dim_wilayah.ktr`, `t03_dim_produk.ktr`, `t04_dim_sales_person.ktr`). Aturan NULL sesuai dokumen mapping; `dim_tanggal` memakai skrip standar dosen v1.0. | [Selesai] | [`etl/t02_dim_wilayah.ktr`](../etl/t02_dim_wilayah.ktr), [`etl/t03_dim_produk.ktr`](../etl/t03_dim_produk.ktr), [`etl/t04_dim_sales_person.ktr`](../etl/t04_dim_sales_person.ktr) |
| **Minimal satu dimensi SCD Tipe 2**<br>Implementasi SCD Tipe 2 pada `dim_sales_person` (`t04_dim_sales_person.ktr`) untuk melacak perubahan `jabatan`, `manager_id`, `nama_manager`, `komisi_pct`, dan `bonus` dengan `row_effective_date` & `row_expiry_date`. | [Selesai] | [`etl/t04_dim_sales_person.ktr`](../etl/t04_dim_sales_person.ktr), [`docs/strategi_scd.md`](../docs/strategi_scd.md), [`sql/rekonsiliasi.sql`](../sql/rekonsiliasi.sql) |
| **Transformasi fakta**<br>`etl/t10_fact_kinerja_sales.ktr` dengan 4 Database Lookup (`lookup_tanggal`, `lookup_sales_person` SCD 2, `lookup_wilayah`, `lookup_produk` — semua default `-1`, serta `-2` untuk baris target). | [Selesai] | [`etl/t10_fact_kinerja_sales.ktr`](../etl/t10_fact_kinerja_sales.ktr), [`sql/query_t10_fact_kinerja_sales.sql`](../sql/query_t10_fact_kinerja_sales.sql) |
| **`etl/job_utama.kjb`**<br>Orkestrasi alur ETL lengkap: buat staging, ekstrak (`t01`), kosongkan fakta & dimensi Tipe 1, muat dimensi (`t02`–`t04`), dan muat fakta (`t10`). Dapat dijalankan via CLI Kitchen. | [Selesai] | [`etl/job_utama.kjb`](../etl/job_utama.kjb), [`docs/panduan_etl.md`](../docs/panduan_etl.md) |
| **Rekonsiliasi**<br>Hasil query rekonsiliasi (Staging vs Fakta) setelah job dijalankan 2× berturut-turut menunjukkan idempotensi penuh (16.888 baris fakta, Target \$95.714.000 selisih 0, Unit 214.516 selisih 0, Realisasi \$80.487.704,19 selisih pembulatan \$0,012). | [Selesai] | [`sql/rekonsiliasi.sql`](../sql/rekonsiliasi.sql), [`sql/uji_pertanyaan_bisnis.sql`](../sql/uji_pertanyaan_bisnis.sql), [`docs/rekonsiliasi_&_uji_pertanyaan_bisnis.md`](../docs/rekonsiliasi_&_uji_pertanyaan_bisnis.md) |
| **Laporan Pekan 13**<br>Dokumentasi lengkap laporan progres pekan 13 beserta panduan Kitchen dan hasil rekonsiliasi. | [Selesai] | [`laporan/Pekan-13.md`](./Pekan-13.md) |

---

## 2. Kendala pengerjaan

- **Tidak ada**

---

## 3. Kendala tim

- **Tidak ada**

---

## 4. Keputusan yang butuh persetujuan sponsor

| Item | Keputusan yang diminta |
| :--- | :--- |
| **Tidak ada** | **Tidak ada** |

---

## 5. Rencana pekan depan (Pekan 14)

| Target | Penanggung jawab |
| :--- | :--- |
| Mengoordinasikan milestone implementasi OLAP, memantau verifikasi MDX vs SQL, serta menyusun draf Laporan Progres Pekan 14 | Andreas Benaya (Project Manager) |
| Membangun dan memvalidasi `olap/schema.xml` bebas elemen merah di Schema Workbench (4 dimensi, `<DimensionUsage>` Waktu, `<CalculatedMember>`) | Christian Starly (OLAP Developer) |
| Menyusun minimal 5 kueri analitik MDX (`olap/query.mdx`, `q1.mdx`–`q5.mdx`, `uji_0.mdx`) | Christian Starly (OLAP Developer) |
| Menyiapkan kueri SQL pembanding untuk ke-5 kueri MDX dan mengumpulkan bukti kesamaan angka | Nalendra Fadilah Saskara (Data Modeler) |
| Memantau performa indeks basis data DW (`adn_kl4-v2`) dan koneksi JDBC Schema Workbench | Muhammad Alvian Jaya (ETL Developer) |
| Menyelaraskan hasil agregasi kueri OLAP dengan kebutuhan visualisasi dashboard web | Wahyu Pratama Andhika M. (Dashboard Developer) |

---

## 6. Kontribusi anggota

| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :---: |
| **Andreas Benaya** | Project Manager | Mengawal sprint implementasi ETL, menyusun Laporan Progres Pekan 13, serta mendokumentasikan hasil pengujian eksekusi Kitchen. | [`e98deac`](https://github.com/benbaeyas/dw-kelompok-4/commit/e98deac6d2c66a534de9993916d0348e168bc600) |
| **Nalendra Fadilah Saskara** | Data Modeler | Menguji validitas integritas data hasil load dimensi dan fakta, memverifikasi kueri rekonsiliasi satu query, serta memeriksa kepatuhan aturan NULL. | [`e9a8fac`](https://github.com/benbaeyas/dw-kelompok-4/commit/e9a8fac54df5906ef39b2742c3fb60bc3010072e) |
| **Muhammad Alvian Jaya** | ETL Developer | Membangun job orkestrasi `job_utama.kjb`, transformasi ekstraksi `t01_ekstrak.ktr`, transformasi dimensi SCD Tipe 2, dan transformasi fakta `t10_fact_kinerja_sales.ktr`. | [`b08fb70`](https://github.com/benbaeyas/dw-kelompok-4/commit/b08fb702deb68925fc7add35391a77f068dddb11) |
| **Christian Starly** | OLAP Developer | Menyiapkan pemetaan field fakta dan dimensi untuk koneksi engine Mondrian serta memverifikasi kesiapan grain tabel fakta hasil ETL. | [`99224df`](https://github.com/benbaeyas/dw-kelompok-4/commit/99224df45d0753c8c76982701008fdc251bf10fe) |
| **Wahyu Pratama Andhika M.** | Dashboard Developer | Menyelaraskan output data hasil pemuatan fakta dengan format kebutuhan chart library dashboard web dan parameter filter kuartal. | [`0e0fcdc`](https://github.com/benbaeyas/dw-kelompok-4/commit/0e0fcdcd070066f6ed3170054abeac868d002eaf) |
