# Laporan Progres Pekan 14

Kelompok : 4 Empat  
Proses bisnis : Kinerja Sales vs Target  
Status : Hijau  

---

## 1. Target dan capaian

| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :---: | :--- |
| **`olap/schema.xml` bebas elemen merah**<br>Skema Mondrian 3 (`AdventureWorksDW_Kelompok4`, cube `Kinerja Sales vs Target` pada `fact_kinerja_sales_v2`) mencakup 4 dimensi (`Waktu`, `Wilayah`, `Produk`, `Sales Person` beserta hierarki `Berdasarkan Komisi`) dan 5 *base measure*, dibuka di Pentaho Schema Workbench 3.14 tanpa ikon `x` merah (*invalid*). | [Selesai] | https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/schema.xml |
| **Dimensi `Waktu` lewat `<DimensionUsage>`**<br>Dimensi waktu (`dim_tanggal`) didefinisikan satu kali di tingkat `<Schema>` (`type="TimeDimension"`) lalu digunakan oleh cube via `<DimensionUsage>` (`foreignKey="tanggal_kuartal_key"`). | [Selesai] | https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/schema.xml (`<Dimension name="Waktu">` & `<DimensionUsage>`) |
| **Minimal satu `<CalculatedMember>`**<br>Mendefinisikan 3 *calculated member*: `Realisasi Bertarget`, `Persentase Pencapaian` (rumus CR-01: `(Target + Selisih) / Target`), dan `Realisasi Rata-rata per Unit`. | [Selesai] | https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/schema.xml (`<CalculatedMember>`) |
| **Urutan bulan kalender benar**<br>Level `Bulan` memakai `ordinalColumn="bulan"` sehingga urutan tampil `Januari` s.d. `Desember` (bukan urut abjad). | [Selesai] | https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/query.mdx (Uji 0) `Bulan urut dengan benar.png` |
| **Minimal 5 query MDX di `olap/query.mdx`**<br>Menyusun query MDX yang dipetakan langsung ke 5 pertanyaan bisnis (Q1–Q5, termasuk Q2 versi ringkas 38 baris dan versi lengkap 61 baris). | [Selesai] | https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/query.mdx |
| **Bukti MDX sama dengan SQL pembanding**<br>Menjalankan seluruh query MDX di Schema Workbench dan mencocokkan angkanya dengan hasil SQL pembanding pada `newadn_kl4-v2` (hanya berbeda tampilan `2` desimal di MDX vs `4` desimal di SQL; sedangkan indikator teks *window function* SQL serta Q6–Q7 belum dimodelkan ke dalam cube pekan ini). | [Selesai] | https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/q1.mdx https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/q2.mdx https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/q3.mdx https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/q4.mdx https://github.com/benbaeyas/dw-kelompok-4/blob/main/olap/q5.mdx |
| **Laporan Pekan 14**<br>Menyusun dokumentasi progres Pekan 14 beserta bukti validasi skema Mondrian dan eksekusi kueri MDX. | [Selesai] | https://github.com/benbaeyas/dw-kelompok-4/blob/main/laporan/Pekan-14.md |

---

## 2. Kendala pengerjaan

- **Tidak ada**

---

## 3. Kendala tim

- Penyelarasan konfigurasi lingkungan pengujian lokal (`JAVA_HOME`, penempatan driver `mysql-connector-j-26.7.0.jar` pada folder `schema-workbench\drivers\`, serta parameter URL JDBC di PSW 3.14) antar-anggota tim sebelum mengeksekusi validasi `olap/schema.xml` dan pengujian `olap/query.mdx`.

---

## 4. Keputusan yang butuh persetujuan sponsor

| Item | Keputusan yang diminta |
| :--- | :--- |
| Penetapan struktur OLAP Cube 4 dimensi (`Waktu`, `Wilayah`, `Produk`, `Sales Person` termasuk hierarki `Berdasarkan Komisi`) serta 3 *Calculated Member* (`Realisasi Bertarget`, `Persentase Pencapaian`, `Realisasi Rata-rata per Unit`) sebagai sumber metrik Dashboard Web Pekan 15 | **Disepakati tim & dimintakan persetujuan Sponsor** |
| Penggunaan formula CR-01 `(Target + Selisih) / Target` untuk `Persentase Pencapaian` di OLAP Cube | **Sesuai persetujuan CR-01 sebelumnya & terverifikasi sama dengan SQL** |

---

## 5. Rencana pekan depan (Pekan 15)

| Target | Penanggung jawab |
| :--- | :--- |
| Mengoordinasikan finalisasi integrasi Dashboard Web dan penyusunan laporan progres Pekan 15 | Andreas Benaya (Project Manager) |
| Menyiapkan dataset/API agregasi kueri OLAP & SQL untuk seluruh komponen KPI dashboard | Nalendra Fadilah Saskara (Data Modeler) & Muhammad Alvian Jaya (ETL Developer) |
| Menyempurnakan skema Mondrian (`olap/schema.xml`) jika terdapat revisi akhir dari hasil review | Christian Starly (OLAP Developer) |
| Mengimplementasikan antarmuka web dashboard interaktif sesuai wireframe untuk menjawab Q1–Q5 | Wahyu Pratama Andhika M. (Dashboard Developer) |

---

## 6. Kontribusi anggota

| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :---: |
| **Andreas Benaya** | Project Manager | Mengawal implementasi OLAP Pekan 14, menyusun dokumen Laporan Progres Pekan 14, serta memverifikasi pemenuhan daftar periksa. | (https://github.com/benbaeyas/dw-kelompok-4/commit/9ebb8e256e7ddf5827049dbddb6d07bee80f860b) |
| **Nalendra Fadilah Saskara** | Data Modeler | Menjalankan dan memvalidasi hasil SQL pembanding Q1–Q5 untuk dicocokkan dengan keluaran kueri MDX di Schema Workbench. | (https://github.com/benbaeyas/dw-kelompok-4/commit/50041610427f48956f1000e48d4e33e336a87ba0) |
| **Muhammad Alvian Jaya** | ETL Developer | Memastikan kesiapan database DW `newadn_kl4-v2`, konfigurasi koneksi JDBC PSW, dan menjalankan pengujian MDX (Uji 0 & Q1–Q5). | (https://github.com/benbaeyas/dw-kelompok-4/commit/8b54d9bc870de250a549c3fc81d22ffe88592c4b) |
| **Christian Starly** | OLAP Developer | Membangun `olap/schema.xml` bebas elemen merah, `DimensionUsage` Waktu, `CalculatedMember`, dan menyusun kueri MDX pada `olap/query.mdx`. | (https://github.com/benbaeyas/dw-kelompok-4/commit/87334d403b046d96e3bcefbe51860317fce236dd) |
| **Wahyu Pratama Andhika M.** | Dashboard Developer | Mendokumentasikan tangkapan layar hasil pengujian Schema Workbench serta menyelaraskan metrik OLAP ke kebutuhan visualisasi dashboard. | (https://github.com/benbaeyas/dw-kelompok-4/commit/7a75504fea35b3f6887e120191273157083486f2) |