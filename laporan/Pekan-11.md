# Laporan Progres Pekan 11

Kelompok : 4 (Empat)  
Proses bisnis : Kinerja Sales vs Target  
Status : Hijau  

---

## 1. Target dan capaian

| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :---: | :--- |
| **Perbaiki star schema menjadi versi 2**<br>Mengikuti arahan sponsor: memakai struktur `dim_tanggal` standar v1.0 apa adanya dan menyelaraskan `dim_produk` standar (total 4 dimensi murni OLTP). | [Selesai] | [`sql/Star_Schema-V2.sql`](../sql/Star_Schema-V2.sql), [`docs/starschema_v2.md`](../docs/starschema_v2.md), [`docs/Bukti Gambar/starschema_v2.png`](../docs/Bukti%20Gambar/starschema_v2.png), [`docs/bus_matrix.md`](../docs/bus_matrix.md) |
| **Source-to-target mapping lengkap**<br>Untuk setiap kolom di setiap dimensi (`dim_tanggal`, `dim_wilayah`, `dim_produk`, `dim_sales_person`) dan tabel fakta `fact_kinerja_sales_v2`. | [Selesai] | [`docs/mapping.md`](../docs/mapping.md), [`docs/dokumen_mapping.md`](../docs/dokumen_mapping.md) |
| **Strategi SCD tiap dimensi**<br>Tipe 0 (`dim_tanggal`), Tipe 1 (`dim_wilayah`, `dim_produk`), dan **Tipe 2** (`dim_sales_person`). | [Selesai] | [`docs/strategi_scd.md`](../docs/strategi_scd.md) |
| **Urutan load**<br>Daftar urutan tabel yang dimuat dari staging sampai fakta. | [Selesai] | [`docs/urutan_load_data.md`](../docs/urutan_load_data.md) |
| **Desain cube**<br>Tabel desain dimensi, hierarki, measure, dan 3 calculated member. | [Selesai] | [`docs/desain_cube.md`](../docs/desain_cube.md) |
| **Wireframe dashboard**<br>Setiap visual diberi nomor pertanyaan bisnis (P1–P5) dan semua pertanyaan bisnis terwakili. | [Selesai] | [`dashboard/wireframe-dashboard-new.md`](../dashboard/wireframe-dashboard-new.md), [`dashboard/wireframe-dashboard-old.md`](../dashboard/wireframe-dashboard-old.md), [`dashboard/perbandingan_wireframe_old_vs_new.png`](../dashboard/perbandingan_wireframe_old_vs_new.png), [`dashboard/WIREFRAME_OLAP_VIEW_NEW.png`](../dashboard/WIREFRAME_OLAP_VIEW_NEW.png) |
| **Uji Pentaho**<br>Pasang Pentaho Data Integration, buka Spoon, buat koneksi ke database sumber, dan jalankan satu Table Input sederhana. | [Selesai] | [`etl/uji_pentaho-Adventureworks.ktr`](../etl/uji_pentaho-Adventureworks.ktr), [`docs/Bukti Gambar/uji_pentaho.png`](../docs/Bukti%20Gambar/uji_pentaho.png) |

---

## 2. Kendala pengerjaan

- **Penyelarasan Tipe Data Tanggal & Timezone:** Perlu penyesuaian format tanggal saat ekstraksi data pesanan di Pentaho agar tanggal pesanan tidak bergeser satu hari akibat perbedaan zona waktu JDBC.
- **Konfigurasi Driver JDBC Pentaho:** Memerlukan penempatan `mysql-connector-j.jar` pada direktori `lib/` Spoon agar koneksi ke MySQL/MariaDB dikenali dengan baik.

---

## 3. Kendala tim

Koordinasi antar-anggota tim berjalan baik melalui pertemuan mingguan dan diskusi grup luring maupun daring, meskipun sempat membutuhkan penyesuaian ritme untuk menyelaraskan desain antar-peran. Seluruh target Pekan 11 berhasil diselesaikan tepat waktu.

---

## 4. Keputusan yang butuh persetujuan sponsor

- **Penguncian Desain 4 Dimensi Murni OLTP:** Seluruh dimensi (`dim_tanggal`, `dim_wilayah`, `dim_produk`, `dim_sales_person`) bersumber langsung dari tabel master OLTP (tanpa dimensi klasifikasi turunan).
- **Penanganan Periode Tanpa Kuota (2014 Q2):** Realisasi pada 2014 Q2 disimpan dengan `target_penjualan = NULL` dan `selisih_realisasi_target = NULL` agar tidak dianggap defisit target.

---

## 5. Rencana pekan depan (Pekan 12)

| Target | Penanggung jawab |
| :--- | :--- |
| Mengawal implementasi fisik RDBMS dan menyiapkan draf Laporan Progres Pekan 12 | Andreas Benaya (Project Manager) |
| Memasang `dim_tanggal` standar v1.0 serta membuat perbandingan ERD reverse engineering DBeaver dengan Star Schema v2 | Nalendra Fadilah Saskara (Data Modeler) |
| Menyusun skrip DDL DW (`sql/ddl_kelompok-4.sql`) yang idempoten dan daftar tabel staging | Muhammad Alvian Jaya (ETL Developer) |
| Menyusun dan mengeksekusi 3 uji constraint (`sql/uji_constraint.sql`) | Christian Starly (OLAP Developer) |
| Menyusun kamus data lengkap seluruh tabel DW termasuk `dim_tanggal` (`docs/kamus-data.md`) | Wahyu Pratama Andhika M. (Dashboard Developer) |

---

## 6. Kontribusi anggota

| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :---: |
| **Andreas Benaya** | Project Manager | Mengoordinasikan pembagian tugas Pekan 11, menyusun dokumen Laporan Progres Pekan 11, dan mengawal keselarasan target sponsor. | [`141b068`](https://github.com/benbaeyas/dw-kelompok-4/commit/141b068a26069700d5e234d67e1f6e0d9e64253c) |
| **Nalendra Fadilah Saskara** | Data Modeler | Memperbaiki skema star schema ke versi 2, menyelaraskan `dim_tanggal` & `dim_produk` standar, serta menyusun Source-to-Target Mapping (STTM). | [`6d00fca`](https://github.com/benbaeyas/dw-kelompok-4/commit/6d00fca4d3de4d407a398322df393787f01fca66) |
| **Muhammad Alvian Jaya** | ETL Developer | Melakukan uji koneksi Pentaho Data Integration (Spoon), mengonfigurasi Table Input sumber, dan merancang alur urutan load tabel. | [`14554cb`](https://github.com/benbaeyas/dw-kelompok-4/commit/14554cb43ab421508c80da5e4b670b1303efd22e) |
| **Christian Starly** | OLAP Developer | Merancang arsitektur Cube Mondrian, memetakan dimensi, hierarki, measure, serta formula calculated member pencapaian target. | [`cf6e150`](https://github.com/benbaeyas/dw-kelompok-4/commit/cf6e150792ad723c3a1f3808057bfd6392e47979) |
| **Wahyu Pratama Andhika M.** | Dashboard Developer | Merancang wireframe dashboard lengkap dan memetakan setiap komponen visual ke 5 pertanyaan bisnis. | [`def8623`](https://github.com/benbaeyas/dw-kelompok-4/commit/def86234cb366534007d625777a5eec519bfa646) |
