# Laporan Progres Pekan 12

Kelompok : 4 (Empat)  
Proses bisnis : Kinerja Sales vs Target  
Status : Hijau  

---

## 1. Target dan capaian

| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :---: | :--- |
| **Pasang `dim_tanggal` standar v1.0**<br>2.192 baris (`-1` + 2010–2015, `20130315` = Jumat) beserta hasil query pemeriksaan. | [Selesai] | [`sql/dim_tanggal_mysql.sql`](../sql/dim_tanggal_mysql.sql) |
| **`sql/ddl_kelompok-4.sql` dapat dijalankan dua kali tanpa error**<br>4 dimensi murni OLTP, `fact_kinerja_sales_v2`, baris `-1`/`-2`, PK, 4 FK, 4 CHECK, dan index. | [Selesai] | [`sql/ddl_kelompok-4.sql`](../sql/ddl_kelompok-4.sql) |
| **Uji constraint (FK, CHECK, PK)**<br>3 uji penolakan constraint beserta tangkapan layar pesan error. | [Selesai] | [`sql/uji_constraint.sql`](../sql/uji_constraint.sql), [`docs/uji_constraint.md`](../docs/uji_constraint.md) |
| **Kamus data semua tabel**<br>Seluruh 5 tabel DW termasuk penjelasan `dim_tanggal` v1.0 dengan bahasa sendiri. | [Selesai] | [`docs/kamus-data.md`](../docs/kamus-data.md) |
| **ERD reverse engineering dan perbandingan dengan Star Schema v2**<br>Perbandingan 1 frame antara rancangan Star Schema v2 dan ERD DBeaver (`adn_kl4-v2`). | [Selesai] | [`docs/Bukti Gambar/perbandingan_starschema_vs_dbeaver.png`](../docs/Bukti%20Gambar/perbandingan_starschema_vs_dbeaver.png) |
| **Daftar tabel staging di dokumen pemetaan**<br>13 tabel staging (`stg_*`) beserta DDL staging. | [Selesai] | [`docs/mapping.md`](../docs/mapping.md), [`docs/dokumen_mapping.md`](../docs/dokumen_mapping.md), [`sql/staging_ddl.sql`](../sql/staging_ddl.sql) |

---

## 2. Kendala pengerjaan

- Target kuota hanya tersedia per salesperson per kuartal, sedangkan grain fakta memuat produk sehingga target berisiko terhitung berulang; diselesaikan lewat CR-01 (`produk_key = -2`).
- Penyeragaman key tidak diketahui (`-1`) di seluruh dimensi serta penyelarasan 4 dimensi murni OLTP (CR-02) agar konsisten di DDL dan dokumen pemetaan.

---

## 3. Kendala tim

Pembagian kerja antar-peran sempat perlu dirapatkan agar tidak ada tumpang tindih antara penyusunan DDL dan kamus data. Koordinasi antar-anggota berjalan baik.

---

## 4. Keputusan dan permintaan persetujuan sponsor

| Item | Keputusan yang diminta | Dokumen |
|---|---|---|
| CR-01 (target hanya pada baris produk `-2`) | Dimintakan persetujuan Sponsor | `docs/perubahan/CR-01.md` |
| CR-02 (penetapan 4 dimensi murni OLTP tanpa dimensi turunan & kelengkapan atribut) | Dimintakan persetujuan Sponsor | `docs/perubahan/CR-02.md` |
| Pemakaian key `-1` sebagai satu-satunya key "Tidak diketahui" | Dimintakan persetujuan Sponsor | [`sql/ddl_kelompok-4.sql`](../sql/ddl_kelompok-4.sql) |
| Perubahan fisik (`DECIMAL(14,4)`, CHECK constraint, index FK) | Diinformasikan, tanpa CR | [`sql/ddl_kelompok-4.sql`](../sql/ddl_kelompok-4.sql) |

---

## 5. Rencana pekan depan (Pekan 13)

| Target | Penanggung jawab |
| :--- | :--- |
| Mengawal sprint implementasi ETL Pentaho dan menyusun draf Laporan Progres Pekan 13 | Andreas Benaya (Project Manager) |
| Membangun `etl/t01_ekstrak.ktr` (13 tabel), transformasi dimensi (`t02`–`t04`, SCD Tipe 2), `t10_fact_kinerja_sales.ktr`, dan `etl/job_utama.kjb` | Muhammad Alvian Jaya (ETL Developer) |
| Menyusun dan mengeksekusi kueri rekonsiliasi (`sql/rekonsiliasi.sql`) serta pengujian 5 pertanyaan bisnis SQL (`sql/uji_pertanyaan_bisnis.sql`) | Nalendra Fadilah Saskara (Data Modeler) |
| Memverifikasi kesiapan tabel fakta dan dimensi hasil ETL untuk kebutuhan OLAP Mondrian | Christian Starly (OLAP Developer) |
| Menyelaraskan contoh keluaran data hasil ETL dengan rancangan wireframe dashboard | Wahyu Pratama Andhika M. (Dashboard Developer) |

---

## 6. Kontribusi anggota

| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :---: |
| **Andreas Benaya** | Project Manager | Mengoordinasikan target capaian Pekan 12, menyusun Laporan Progres Pekan 12, serta mengelola pelacakan CR. | [`ac6c1f1`](https://github.com/benbaeyas/dw-kelompok-4/commit/ac6c1f14550d8dc461474b577ef9bcd2aaa965d1) |
| **Nalendra Fadilah Saskara** | Data Modeler | Membuat diagram ERD reverse engineering Star Schema (`sql/erd_star_schema.html` & perbandingan 1 frame) dan membandingkannya dengan skema v2. | [`8be110f`](https://github.com/benbaeyas/dw-kelompok-4/commit/8be110f8947f849007ed7c617204e5d74bb32162) |
| **Muhammad Alvian Jaya** | ETL Developer | Mengembangkan skrip DDL database DW (`sql/ddl_kelompok-4.sql`) yang idempoten serta menyusun daftar 13 tabel staging di dokumen pemetaan. | [`32e5070`](https://github.com/benbaeyas/dw-kelompok-4/commit/32e5070fa55a6ecb40c97d67d692edd5653a68ee) |
| **Christian Starly** | OLAP Developer | Menyusun dan mengeksekusi skrip pengujian integritas constraint database (`sql/uji_constraint.sql`) meliputi Foreign Key, CHECK constraint, dan Primary Key. | [`77adffd`](https://github.com/benbaeyas/dw-kelompok-4/commit/77adffd78b0acee639824bc9eaf93b177cb9af78) |
| **Wahyu Pratama Andhika M.** | Dashboard Developer | Menyusun dokumen kamus data komprehensif (`docs/kamus-data.md`) untuk seluruh tabel fakta dan dimensi data warehouse. | [`668c40a`](https://github.com/benbaeyas/dw-kelompok-4/commit/668c40ae9ac5fce3e19b7529da8be50145b7bf21) |
