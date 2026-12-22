# Laporan Progres Pekan 10

Kelompok : 4 (Empat)  
Proses bisnis : Kinerja Sales vs Target  
Status : Hijau  

---

## 1. Target dan capaian

| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :---: | :--- |
| **Repositori dan dosen diundang** | [Selesai] | [https://github.com/benbaeyas/dw-kelompok-4](https://github.com/benbaeyas/dw-kelompok-4) |
| **Piagam proyek terisi lengkap** | [Selesai] | [`docs/piagam_proyek.md`](../docs/piagam_proyek.md) |
| **5 pertanyaan bisnis dengan fakta & dimensi** | [Selesai] | [`docs/pertanyaan_bisnis.md`](../docs/pertanyaan_bisnis.md) |
| **Pernyataan grain dalam satu kalimat** | [Selesai] | [`docs/starschema_v1.md`](../docs/starschema_v1.md#langkah-2-menyatakan-grain-declare-the-grain) |
| **Rancang star schema versi 1** | [Selesai] | [`docs/starschema_v1.md`](../docs/starschema_v1.md), [`docs/Bukti Gambar/starschema_v1.png`](../docs/Bukti%20Gambar/starschema_v1.png), [`sql/Star_Schema-V1.sql`](../sql/Star_Schema-V1.sql) |
| **Isi baris bus matrix tim** | [Selesai] | [`docs/bus_matrix.md`](../docs/bus_matrix.md) |
| **Profil data sumber tersimpan** | [Selesai] | [`docs/profile_data_sumber.md`](../docs/profile_data_sumber.md) |
| **Minimal 3 risiko dan penanganannya** | [Selesai] | [`docs/risiko_&_penanganan.md`](../docs/risiko_&_penanganan.md) |
| **Database Adventure Works berjalan** | [Selesai] | [`docs/Bukti Gambar/database_adventure_works.png`](../docs/Bukti%20Gambar/database_adventure_works.png) |

---

## 2. Kendala pengerjaan

- **Perbedaan Penamaan Tabel Database:** Sempat terjadi _error_ karena format pemisah nama skema dan tabel (`sales.salespersonquotahistory` vs `sales_salespersonquotahistory`). Sudah diselesaikan dengan menyesuaikan kueri ke format _underscore_ sesuai dengan sumber database (MariaDB/MySQL port).
- **Data NULL pada Wilayah:** Ditemukan bahwa 3 dari 17 Sales Person (ID 274, 285, 287) tidak memiliki `TerritoryID` di tabel profil utamanya, sehingga berpotensi menyebabkan relasi kosong saat join ke dimensi wilayah. Tim berencana memanfaatkan `sales_salesterritoryhistory` serta menyiapkan baris "Tidak diketahui" di `dim_wilayah`.

---

## 3. Kendala tim

Semua anggota tim dapat dihubungi dan pembagian kerja berjalan lancar sesuai peran masing-masing. Komunikasi dilakukan rutin melalui Grup WhatsApp.

---

## 4. Keputusan yang butuh persetujuan sponsor

- **Penanganan Data Target (Quota) yang Terbatas:** Target penjualan (`SalesQuota`) dari data sumber hanya tersedia hingga kuartal 1 tahun 2014, sedangkan realisasi transaksi berlangsung hingga Juni 2014. Tim memohon persetujuan sponsor agar realisasi 2014 Q2 dibiarkan tanpa perhitungan selisih target (`target_penjualan = NULL`) agar laporan tidak bias.
- **Dialek Database Sumber & Target:** Sumber Adventure Works yang digunakan tim merupakan port MariaDB/MySQL. Tim memohon konfirmasi penggunaan dialek MySQL/MariaDB untuk DDL Data Warehouse.

---

## 5. Rencana pekan depan (Pekan 11)

| Target | Penanggung jawab |
| :--- | :--- |
| Mengawal penyusunan desain Pekan 10 dan menyiapkan draf Laporan Progres Pekan 11 | Andreas Benaya (Project Manager) |
| Memperbarui Star Schema ke versi 2 dan menyusun Source-to-Target Mapping (`docs/mapping.md`) | Nalendra Fadilah Saskara (Data Modeler) |
| Menetapkan strategi SCD, urutan load, serta melakukan uji koneksi Pentaho Spoon | Muhammad Alvian Jaya (ETL Developer) |
| Menyusun desain OLAP Cube (`docs/desain_cube.md`) beserta hierarki dan calculated member | Christian Starly (OLAP Developer) |
| Merancang wireframe dashboard untuk seluruh 5 pertanyaan bisnis | Wahyu Pratama Andhika M. (Dashboard Developer) |

---

## 6. Kontribusi anggota

| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :---: |
| **Andreas Benaya** | Project Manager | Mengatur rapat, menyusun laporan progres Pekan 10, melengkapi Piagam Proyek. | [`ee0a8bd`](https://github.com/benbaeyas/dw-kelompok-4/commit/ee0a8bda5392c10b96443585a185bcb0c29f1f53) |
| **Nalendra Fadilah Saskara** | Data Modeler | Menganalisis OLTP, mendefinisikan _grain_, merancang Star Schema versi 1, menyusun Bus Matrix. | [`874beba`](https://github.com/benbaeyas/dw-kelompok-4/commit/874beba575c8b65f634fe4f09ffd443ff43fa2fe) |
| **Muhammad Alvian Jaya** | ETL Developer | Memasang database, menjalankan kueri profil data sumber (menghitung baris, rentang tanggal, dan NULL). | [`14554cb`](https://github.com/benbaeyas/dw-kelompok-4/commit/14554cb43ab421508c80da5e4b670b1303efd22e) |
| **Christian Starly** | OLAP Developer | Menganalisis kebutuhan fakta (additivity) dan kesiapan dimensi untuk 5 pertanyaan bisnis. | [`cf6e150`](https://github.com/benbaeyas/dw-kelompok-4/commit/cf6e150792ad723c3a1f3808057bfd6392e47979) |
| **Wahyu Pratama Andhika M.** | Dashboard Developer | Merancang kerangka awal visualisasi pertanyaan bisnis untuk persiapan _wireframe_. | [`99df121`](https://github.com/benbaeyas/dw-kelompok-4/commit/99df1210103597c64247ddcbb15d69bde8ee39af) |
