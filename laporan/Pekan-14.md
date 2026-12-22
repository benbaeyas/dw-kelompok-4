# Laporan Progres Pekan 14

Kelompok : 4 (Empat)  
Proses bisnis : Kinerja Sales vs Target  
Status : Hijau  

---

## 1. Target dan capaian

| Target pekan ini | Status | Bukti (tautan file, commit, tangkapan layar) |
| :--- | :---: | :--- |
| **`olap/schema.xml` bebas elemen merah**<br>Skema Mondrian 3 (`AdventureWorksDW_Kelompok4`, cube `Kinerja Sales vs Target` pada `fact_kinerja_sales_v2`) mencakup 4 dimensi (`Waktu`, `Wilayah`, `Produk` + hierarki `Berdasarkan Model`, `Sales Person` + hierarki `Berdasarkan Manajer` & `Berdasarkan Komisi`) serta 5 *base measure*. | [Selesai] | [`olap/schema.xml`](../olap/schema.xml), [`docs/dokumentasi_teknis_olap_schema_dan_query_mdx.md`](../docs/dokumentasi_teknis_olap_schema_dan_query_mdx.md) |
| **Dimensi `Waktu` lewat `<DimensionUsage>`**<br>Dimensi waktu (`dim_tanggal`) didefinisikan satu kali di tingkat `<Schema>` (`type="TimeDimension"`) lalu digunakan oleh cube via `<DimensionUsage>` (`foreignKey="tanggal_kuartal_key"`). | [Selesai] | [`olap/schema.xml`](../olap/schema.xml) (`<Dimension name="Waktu">` & `<DimensionUsage>`) |
| **Minimal satu `<CalculatedMember>`**<br>Mendefinisikan 3 *calculated member*: `Realisasi Bertarget`, `Persentase Pencapaian` (rumus CR-01: `(Target + Selisih) / Target`), dan `Realisasi Rata-rata per Unit`. | [Selesai] | [`olap/schema.xml`](../olap/schema.xml) (`<CalculatedMember>`) |
| **Urutan bulan kalender benar**<br>Level `Bulan` memakai `ordinalColumn="bulan"` sehingga urutan tampil `Januari` s.d. `Desember` (bukan urut abjad). | [Selesai] | [`olap/uji_0.mdx`](../olap/uji_0.mdx), [`olap/query.mdx`](../olap/query.mdx) (Uji 0), [`docs/Bukti Gambar/mdx_pertanyaan_bisnis_Q0.png`](../docs/Bukti%20Gambar/mdx_pertanyaan_bisnis_Q0.png) |
| **Minimal 5 query MDX di `olap/query.mdx`**<br>Menyusun kueri MDX berlabel nomor pertanyaan bisnis untuk Q1–Q5 (termasuk Q2 versi ringkas 38 baris & lengkap 61 baris, serta Q4A & Q4B bauran kategori produk). | [Selesai] | [`olap/query.mdx`](../olap/query.mdx), [`olap/q1.mdx`](../olap/q1.mdx), [`olap/q2.mdx`](../olap/q2.mdx), [`olap/q3.mdx`](../olap/q3.mdx), [`olap/q4.mdx`](../olap/q4.mdx), [`olap/q5.mdx`](../olap/q5.mdx) |
| **Bukti MDX sama dengan SQL pembanding**<br>Menjalankan seluruh kueri MDX di Schema Workbench dan mencocokkan angkanya dengan hasil `sql/uji_pertanyaan_bisnis.sql` pada database `adn_kl4-v2` (hanya berbeda tampilan `2` desimal di MDX vs `4` desimal di SQL; indikator teks peringkat `ROW_NUMBER()` pada Q4A disediakan lewat SQL pembanding). | [Selesai] | [`olap/q1.mdx`](../olap/q1.mdx), [`olap/q2.mdx`](../olap/q2.mdx), [`olap/q3.mdx`](../olap/q3.mdx), [`olap/q4.mdx`](../olap/q4.mdx), [`olap/q5.mdx`](../olap/q5.mdx), [`sql/uji_pertanyaan_bisnis.sql`](../sql/uji_pertanyaan_bisnis.sql), [`docs/rekonsiliasi_&_uji_pertanyaan_bisnis.md`](../docs/rekonsiliasi_&_uji_pertanyaan_bisnis.md)<br>**Tangkapan layar MDX vs SQL:**<br>[`docs/Bukti Gambar/mdx_vs_sql_01_Q1.png`](../docs/Bukti%20Gambar/mdx_vs_sql_01_Q1.png), [`docs/Bukti Gambar/mdx_vs_sql_02_Q2.png`](../docs/Bukti%20Gambar/mdx_vs_sql_02_Q2.png), [`docs/Bukti Gambar/mdx_vs_sql_03_Q3.png`](../docs/Bukti%20Gambar/mdx_vs_sql_03_Q3.png), [`docs/Bukti Gambar/mdx_vs_sql_04_Q4A.png`](../docs/Bukti%20Gambar/mdx_vs_sql_04_Q4A.png), [`docs/Bukti Gambar/mdx_vs_sql_05_Q4B.png`](../docs/Bukti%20Gambar/mdx_vs_sql_05_Q4B.png), [`docs/Bukti Gambar/mdx_vs_sql_06_Q5.png`](../docs/Bukti%20Gambar/mdx_vs_sql_06_Q5.png) |
| **Laporan Pekan 14**<br>Dokumentasi progres Pekan 14 beserta bukti validasi skema Mondrian dan eksekusi kueri MDX. | [Selesai] | [`laporan/Pekan-14.md`](./Pekan-14.md) |

---

## 2. Kendala pengerjaan

- **Tidak ada**

---

## 3. Kendala tim

- Penyelarasan konfigurasi lingkungan pengujian lokal (`JAVA_HOME`, penempatan driver `mysql-connector-j` pada folder `schema-workbench\drivers\`, serta parameter URL JDBC di PSW 3.14) antar-anggota tim sebelum mengeksekusi validasi `olap/schema.xml` dan pengujian `olap/query.mdx`.

---

## 4. Keputusan yang butuh persetujuan sponsor

| Item | Keputusan yang diminta |
| :--- | :--- |
| Penetapan struktur OLAP Cube 4 dimensi (`Waktu`, `Wilayah`, `Produk`, `Sales Person`) serta 3 *Calculated Member* (`Realisasi Bertarget`, `Persentase Pencapaian`, `Realisasi Rata-rata per Unit`) sebagai sumber metrik Dashboard Web | **Disepakati tim & dimintakan persetujuan Sponsor** |
| Penggunaan formula CR-01 `(Target + Selisih) / Target` untuk `Persentase Pencapaian` di OLAP Cube | **Sesuai persetujuan CR-01 sebelumnya & terverifikasi sama dengan SQL** |

---

## 5. Rencana pekan depan (Pekan 15)

| Target | Penanggung jawab |
| :--- | :--- |
| Mengoordinasikan finalisasi integrasi Dashboard Web (Dashboard, Analysis, Eksplorasi, OLAP View) dan persiapan presentasi proyek | Andreas Benaya (Project Manager) |
| Menyiapkan endpoint API agregasi SQL & validasi angka Dashboard/Analysis vs OLAP View vs SQL | Nalendra Fadilah Saskara (Data Modeler) & Muhammad Alvian Jaya (ETL Developer) |
| Menyiapkan konfigurasi Mondrian + JPivot di Tomcat 9 yang tertaut bolak-balik dengan laman Analysis | Christian Starly (OLAP Developer) |
| Mengimplementasikan antarmuka web dashboard interaktif sesuai wireframe untuk menjawab Q1–Q5 | Wahyu Pratama Andhika M. (Dashboard Developer) |

---

## 6. Kontribusi anggota

| Nama | Peran | Yang dikerjakan pekan ini | Bukti commit |
| :--- | :--- | :--- | :---: |
| **Andreas Benaya** | Project Manager | Mengawal implementasi OLAP Pekan 14, menyusun Laporan Progres Pekan 14, serta memverifikasi pemenuhan daftar periksa. | [`9ebb8e2`](https://github.com/benbaeyas/dw-kelompok-4/commit/9ebb8e256e7ddf5827049dbddb6d07bee80f860b) |
| **Nalendra Fadilah Saskara** | Data Modeler | Menjalankan dan memvalidasi hasil SQL pembanding Q1–Q5 untuk dicocokkan dengan keluaran kueri MDX di Schema Workbench. | [`5004161`](https://github.com/benbaeyas/dw-kelompok-4/commit/50041610427f48956f1000e48d4e33e336a87ba0) |
| **Muhammad Alvian Jaya** | ETL Developer | Memastikan kesiapan database DW `adn_kl4-v2`, konfigurasi koneksi JDBC PSW, dan menjalankan pengujian MDX (Uji 0 & Q1–Q5). | [`8b54d9b`](https://github.com/benbaeyas/dw-kelompok-4/commit/8b54d9bc870de250a549c3fc81d22ffe88592c4b) |
| **Christian Starly** | OLAP Developer | Membangun `olap/schema.xml` bebas elemen merah, `DimensionUsage` Waktu, `CalculatedMember`, dan menyusun kueri MDX pada `olap/query.mdx`. | [`87334d4`](https://github.com/benbaeyas/dw-kelompok-4/commit/87334d403b046d96e3bcefbe51860317fce236dd) |
| **Wahyu Pratama Andhika M.** | Dashboard Developer | Mendokumentasikan tangkapan layar hasil pengujian Schema Workbench serta menyelaraskan metrik OLAP ke kebutuhan visualisasi dashboard. | [`7a75504`](https://github.com/benbaeyas/dw-kelompok-4/commit/7a75504fea35b3f6887e120191273157083486f2) |
