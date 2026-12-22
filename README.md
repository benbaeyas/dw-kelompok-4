# Data Warehouse & OLAP: Kinerja Sales vs Target (Kelompok 4)

Repositori proyek **Data Warehouse & OLAP (DW-KEL-04)** di atas basis data operasional **Adventure Works** (`dump-adventureworks` → `adn_kl4-v2`) untuk proses bisnis **Evaluasi Kinerja Penjualan dan Pencapaian Target (*Kinerja Sales vs Target*)**.

> **Status Repositori Saat Ini:** Tahap Perancangan (Pekan 10–11), Implementasi Fisik RDBMS (Pekan 12), Pipeline ETL Pentaho (Pekan 13), dan OLAP Cube Mondrian & MDX (Pekan 14) telah **selesai dan diunggah**. Bagian **kode sumber Web Dashboard & integrasi OLAP View** (`index.html`, `analysis.html`, `eksplorasi.html`, API PHP, dan paket Tomcat JPivot) **sedang dalam tahap pengerjaan/finalisasi** dan belum diunggah ke GitHub — wireframe serta pratinjau tangkapan layarnya sudah tersedia di [`dashboard/Bukti Gambar/`](dashboard/Bukti%20Gambar/).

---

## Informasi Proyek & Tim

| Atribut | Keterangan |
| :--- | :--- |
| **No. Proyek** | `DW-KEL-04` |
| **Proses Bisnis** | Kinerja Sales vs Target (*Sales Performance vs Quota Evaluation*) |
| **Project Sponsor** | Mohamad Irwan Afandi, ST, M.Sc. |
| **Database Sumber (OLTP)** | `dump-adventureworks` (MySQL/MariaDB, baca-saja / *read-only*, 13 tabel sumber) |
| **Database Target (DW)** | `adn_kl4-v2` (Star Schema Versi 2 Final — 4 Dimensi Murni OLTP + 1 Fakta) |

| Nama Anggota | Peran |
| :--- | :--- |
| **Andreas Benaya** | Project Manager |
| **Nalendra Fadilah Saskara** | Data Modeler |
| **Muhammad Alvian Jaya** | ETL Developer |
| **Christian Starly** | OLAP Developer |
| **Wahyu Pratama Andhika M.** | Dashboard Developer |

---

## Arsitektur Data Warehouse (Star Schema Versi 2 Final)

Skema bintang final dirancang mengikuti metodologi 4 langkah Kimball dengan **4 dimensi murni dari master OLTP & standar kalender** (tanpa dimensi buatan `dim_kategori_kinerja` sesuai **CR-02**) serta 1 tabel fakta:

* **`dim_tanggal`** (*conformed*, standar kelas DW v1.0, SCD Tipe 0 — 2.192 baris: sentinel `-1` + `2010-01-01` s.d. `2015-12-31`)
* **`dim_wilayah`** (SCD Tipe 1 — 11 baris termasuk sentinel `-1` *Tidak diketahui* untuk 3 manajer korporat tanpa teritori tunggal)
* **`dim_produk`** (*conformed*, SCD Tipe 1 — 506 baris termasuk atribut `model`, `warna`, `standard_cost`, sentinel `-1`, dan sentinel `-2` khusus baris target kuota sesuai **CR-01**)
* **`dim_sales_person`** (SCD Tipe 2 — 18 baris aktif termasuk sentinel `-1`, melacak `jabatan`, `manager_id`, `nama_manager`, `komisi_pct`, `bonus` serta atribut `gender`)
* **`fact_kinerja_sales_v2`** (**16.888 baris** — grain: realisasi & unit terjual per `sales person × kuartal × wilayah × produk`, ditambah 163 baris target kuartalan per `sales person × kuartal × wilayah` pada `produk_key = -2`)

![Diagram Star Schema Versi 2 Final](docs/Bukti%20Gambar/starschema_v2.png)

> **Rumus Persentase Pencapaian (CR-01):**
> `Persentase Pencapaian = (SUM(target_penjualan) + SUM(selisih_realisasi_target)) / SUM(target_penjualan) × 100%`
> Rumus ini menjamin kuartal tanpa kuota (**2014 Q2**, `target_penjualan = NULL`) otomatis tidak mendongkrak persentase pencapaian pada agregasi lintas tahun maupun total keseluruhan.

---

## Pertanyaan Bisnis Utama (Q1–Q5)

Seluruh model DW, OLAP Cube, dan rancangan Dashboard menjawab 5 pertanyaan bisnis utama (rincian lengkap di [`docs/pertanyaan_bisnis.md`](docs/pertanyaan_bisnis.md)):

1. **Q1 — Tren Pencapaian Kuartalan:** Bagaimana perkembangan pencapaian target penjualan dari kuartal ke kuartal, secara keseluruhan maupun per grup wilayah?
2. **Q2 — Kinerja Wilayah & Salesperson:** Wilayah mana yang paling melampaui dan paling tertinggal dari target setiap tahun, serta bagaimana kinerja tiap salesperson di dalamnya?
3. **Q3 — Peringkat Pencapaian Salesperson:** Siapa salesperson dengan persentase pencapaian tertinggi, siapa yang di bawah target dan seberapa jauh, serta berapa kuartal masing-masing mencapai target?
4. **Q4 — Unit Terjual vs Realisasi & Produk:** Apakah salesperson dengan unit terjual terbanyak selalu menghasilkan realisasi tertinggi, dan berapa rata-rata realisasi per unit beserta bauran produknya?
5. **Q5 — Efektivitas Kelompok Komisi:** Kelompok salesperson dengan tingkat komisi mana yang paling sering mencapai target dan memiliki rata-rata selisih terbaik?

---

## Status Progres Proyek

| Pekan | Fokus Tahapan | Status | Laporan & Bukti Utama |
| :---: | :--- | :---: | :--- |
| **Pekan 10** | Piagam Proyek, Q1–Q5, Star Schema v1, Bus Matrix, Profiling Sumber, Risiko | Selesai | [`laporan/Pekan-10.md`](laporan/Pekan-10.md) |
| **Pekan 11** | Star Schema v2, STTM/Mapping, Strategi SCD, Urutan Load, Desain Cube, Wireframe, Uji Pentaho | Selesai | [`laporan/Pekan-11.md`](laporan/Pekan-11.md) |
| **Pekan 12** | Implementasi Fisik RDBMS (`dim_tanggal` v1.0, `ddl_kelompok-4.sql`), Uji Constraint, Kamus Data, ERD | Selesai | [`laporan/Pekan-12.md`](laporan/Pekan-12.md) |
| **Pekan 13** | ETL Pentaho (`job_utama.kjb`, `t01`–`t10`, SCD Tipe 2), Rekonsiliasi & Uji Q1–Q5 SQL | Selesai | [`laporan/Pekan-13.md`](laporan/Pekan-13.md) |
| **Pekan 14** | OLAP Cube Mondrian (`olap/schema.xml`), 3 Calculated Member, Kueri MDX vs SQL (`olap/query.mdx`) | Selesai | [`laporan/Pekan-14.md`](laporan/Pekan-14.md) |
| **Pekan 15** | Implementasi Web Dashboard, Analysis, Eksplorasi, & OLAP View (Tomcat 9 + JPivot) | Dalam Pengerjaan | Wireframe & 24 pratinjau di [`dashboard/`](dashboard/) *(kode sumber menyusul)* |

---

## Struktur Repositori

```text
dw-kelompok-4/
├─ dashboard/                    # Wireframe & pratinjau tampilan (kode sumber web sedang dikerjakan)
│  ├─ Bukti Gambar/              # 24 tangkapan layar pratinjau Dashboard, Analysis, Eksplorasi, & OLAP View
│  ├─ wireframe-dashboard-new.md # Spesifikasi & wireframe versi terbaru (sidebar kiri, mode Gelap/Terang)
│  ├─ wireframe-dashboard-old.md # Arsip spesifikasi wireframe versi awal
│  ├─ WIREFRAME_OLAP_VIEW_NEW.png
│  └─ perbandingan_wireframe_old_vs_new.png
├─ docs/                         # Seluruh dokumentasi perancangan, pemetaan, ETL, OLAP, & validasi
│  ├─ Bukti Gambar/              # Bukti gambar DB, Star Schema v1/v2, ERD, Uji Constraint, ETL, Rekonsiliasi, MDX vs SQL
│  ├─ piagam_proyek.md           # Project Charter, ruang lingkup, batasan, dan peran tim
│  ├─ pertanyaan_bisnis.md       # 5 pertanyaan bisnis, parameter dashboard, definisi metrik, & verifikasi
│  ├─ bus_matrix.md              # Enterprise Bus Matrix Kelompok 4
│  ├─ profile_data_sumber.md     # Hasil profiling 13 tabel sumber Adventure Works
│  ├─ risiko_&_penanganan.md     # Identifikasi risiko proyek & strategi mitigasi
│  ├─ starschema_v1.md           # Dokumentasi rancangan awal Star Schema v1
│  ├─ starschema_v2.md           # Dokumentasi Star Schema v2 Final (4 Dimensi — CR-01 & CR-02)
│  ├─ kamus-data.md              # Kamus data lengkap seluruh 5 tabel DW termasuk dim_tanggal v1.0
│  ├─ mapping.md                 # Source-to-Target Mapping (STTM) & daftar 13 tabel staging
│  ├─ dokumen_mapping.md         # Dokumen pemetaan pelengkap
│  ├─ strategi_scd.md            # Strategi SCD (Tipe 0, Tipe 1, dan Tipe 2 pada dim_sales_person)
│  ├─ urutan_load_data.md        # Urutan pemuatan staging → dimensi → fakta
│  ├─ desain_cube.md             # Rancangan OLAP Cube, hierarki, measure, dan calculated member
│  ├─ panduan_etl.md             # Panduan teknis & keputusan desain ETL Pentaho
│  ├─ uji_constraint.md          # Dokumentasi 3 pengujian constraint (FK, CHECK, PK)
│  ├─ rekonsiliasi_&_uji_pertanyaan_bisnis.md       # Bukti rekonsiliasi data & uji SQL Q1–Q5
│  └─ dokumentasi_teknis_olap_schema_dan_query_mdx.md # Penjelasan teknis schema.xml & kueri MDX
├─ etl/                          # Pipeline Pentaho Data Integration (Spoon / Kitchen)
│  ├─ job_utama.kjb              # Job orkestrasi penuh (staging → ekstrak → dimensi → fakta)
│  ├─ t01_ekstrak.ktr            # Ekstraksi 13 tabel OLTP ke tabel staging (stg_*)
│  ├─ t02_dim_wilayah.ktr        # Muat dim_wilayah (SCD Tipe 1)
│  ├─ t03_dim_produk.ktr         # Muat dim_produk (SCD Tipe 1 + sentinel -1 & -2)
│  ├─ t04_dim_sales_person.ktr   # Muat dim_sales_person (SCD Tipe 2 + hierarki Manajer)
│  ├─ t10_fact_kinerja_sales.ktr # Muat fact_kinerja_sales_v2 (4 Database Lookup, default -1)
│  └─ uji_pentaho-Adventureworks.ktr
├─ laporan/                      # Laporan progres mingguan (Pekan-10.md s.d. Pekan-14.md)
├─ olap/                         # Skema Mondrian 3 & kueri MDX
│  ├─ schema.xml                 # Cube Kinerja Sales vs Target (4 dimensi, DimensionUsage Waktu, 3 CalculatedMember)
│  ├─ query.mdx                  # Kumpulan lengkap Uji 0 & Q1–Q5
│  ├─ uji_0.mdx                  # Validasi urutan bulan kalender (Januari–Desember)
│  └─ q1.mdx .. q5.mdx           # Kueri MDX terpisah untuk masing-masing pertanyaan bisnis
├─ sql/                          # Skrip DDL, staging, kueri ETL, uji constraint, & rekonsiliasi
│  ├─ dim_tanggal_mysql.sql      # Tabel dim_tanggal standar kelas DW v1.0 (2.192 baris)
│  ├─ ddl_kelompok-4.sql         # DDL Star Schema v2 idempoten (4 dimensi + fakta + FK/CHECK/Index)
│  ├─ staging_ddl.sql            # DDL 13 tabel staging (stg_*)
│  ├─ kosongkan_dw.sql           # Pembersihan fakta & dimensi Tipe 1 sebelum muat ulang
│  ├─ uji_constraint.sql         # 3 skenario uji penolakan integritas + bukti_UjiConstraint/
│  ├─ cek_sumber_vs_staging.sql  # Validasi jumlah baris 13 tabel sumber vs staging
│  ├─ rekonsiliasi.sql           # Rekonsiliasi angka Staging vs DW, audit -1, 2014 Q2, & SCD Tipe 2
│  ├─ uji_pertanyaan_bisnis.sql  # Kueri SQL pembanding untuk Q1–Q5 (validasi MDX vs SQL)
│  ├─ query_t01..t10_*.sql       # Salinan kueri SQL tiap transformasi Pentaho
│  └─ Star_Schema-V1.sql, V2.1.sql, V2.2.sql # Arsip evolusi DDL skema
├─ .gitignore
└─ README.md
```

---

## Pratinjau Tampilan Dashboard & OLAP View

Sambil menunggu pengunggahan kode sumber modul web (`dashboard/` & `olap-view/`), berikut pratinjau antarmuka yang sedang difinalisasi (tangkapan layar lengkap sebanyak 24 gambar tersedia di [`dashboard/Bukti Gambar/`](dashboard/Bukti%20Gambar/) dan spesifikasi tata letaknya di [`dashboard/wireframe-dashboard-new.md`](dashboard/wireframe-dashboard-new.md)):

### 1. Laman Dashboard Utama (KPI & Grafik P1–P5)
| Ringkasan KPI & Filter Global | Grafik Tren Kuartalan & Kinerja Wilayah |
| :---: | :---: |
| ![Dashboard Utama](dashboard/Bukti%20Gambar/web_01_dashboard_utama.png) | ![Grafik Dashboard](dashboard/Bukti%20Gambar/web_01b_dashboard_grafik.png) |

### 2. Laman Analysis & Laman Eksplorasi Lanjutan
| Analysis (Terikat API & Penjelajah) | Eksplorasi Multidimensi (Pareto, YoY, Sankey, Manajer) |
| :---: | :---: |
| ![Laman Analysis](dashboard/Bukti%20Gambar/web_07_analysis_atas.png) | ![Laman Eksplorasi](dashboard/Bukti%20Gambar/web_10_eksplorasi_atas.png) |

### 3. Laman OLAP View (Mondrian + JPivot di Tomcat 9)
| Daftar 14 Kueri OLAP View | Drill-Down Dimensi Waktu (Tahun → Kuartal → Bulan) |
| :---: | :---: |
| ![Index OLAP View](dashboard/Bukti%20Gambar/olap_01_index.png) | ![Drill-Down Waktu OLAP View](dashboard/Bukti%20Gambar/olap_03_waktu_drilldown.png) |

---

## Panduan Singkat Menjalankan Proyek dari Awal sampai Akhir

### Prasyarat Software

| Komponen | Kegunaan |
| :--- | :--- |
| **XAMPP** (MySQL/MariaDB + Apache + PHP) | Database sumber `dump-adventureworks`, target `adn_kl4-v2`, dan server web Dashboard |
| **Java JDK / JRE** (8 atau 11) | Runtime Pentaho Data Integration, Schema Workbench, dan Apache Tomcat 9 |
| **Driver `mysql-connector-j.jar`** | Konektor JDBC MySQL/MariaDB (salin ke `Pentaho\lib\`, `schema-workbench\drivers\`, dan `tomcat9\lib\`) |
| **Pentaho Data Integration (Spoon / Kitchen)** | Menjalankan pipeline ETL (`etl/job_utama.kjb`) |
| **Pentaho Schema Workbench 3.14** | Memvalidasi `olap/schema.xml` dan mengeksekusi kueri MDX (`olap/query.mdx`) |
| **Apache Tomcat 9 + `mondrian.war`** *(untuk tahap Dashboard/OLAP View)* | Menjalankan layanan OLAP View (JPivot) saat modul web telah diunggah |

> **Penting:** Pastikan layanan **MySQL** di XAMPP selalu dalam keadaan menyala (**Start / hijau**) sebelum menjalankan skrip SQL, Pentaho ETL, maupun Schema Workbench.

---

### Langkah 1 — Siapkan Database Sumber (`dump-adventureworks`) & Target (`adn_kl4-v2`)

1. **Nyalakan MySQL** (dan Apache bila memakai phpMyAdmin) di XAMPP Control Panel.
2. **Buat dan restore database sumber OLTP (`dump-adventureworks`)** dari file dump Adventure Works (~105 MB). Karena ukuran file melebihi batas upload standar phpMyAdmin, gunakan MySQL CLI (atau DBeaver):
   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS ``dump-adventureworks`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root dump-adventureworks < "D:\path\NEW-dump-adventureworks.sql"'
   ```
   *(Jika berhasil, terdapat 71 tabel pada `dump-adventureworks`. Database ini bersifat read-only dan tidak boleh diubah isinya.)*
3. **Buat database target DW (`adn_kl4-v2`)**, lalu pasang `dim_tanggal` standar v1.0 dan DDL Star Schema v2:
   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS ``adn_kl4-v2`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root adn_kl4-v2 < "sql\dim_tanggal_mysql.sql"'
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root adn_kl4-v2 < "sql\ddl_kelompok-4.sql"'
   ```
   *(Jika lewat phpMyAdmin, pastikan klik database `adn_kl4-v2` di panel kiri terlebih dahulu sebelum meng-import `sql/dim_tanggal_mysql.sql` dan `sql/ddl_kelompok-4.sql`.)*
4. *(Opsional)* Jalankan `sql/ddl_kelompok-4.sql` sekali lagi untuk menguji idempotensi (5 tabel terbentuk tanpa error), serta uji 3 blok pada [`sql/uji_constraint.sql`](sql/uji_constraint.sql) — masing-masing harus ditolak oleh constraint FK, CHECK, dan PK.

---

### Langkah 2 — Jalankan Pipeline ETL Pentaho (`etl/job_utama.kjb`)

1. Pastikan `mysql-connector-j.jar` sudah diletakkan di folder `lib/` instalasi Pentaho Data Integration.
2. Koneksi bawaan pada berkas `.kjb`/`.ktr` menggunakan setelan default XAMPP (`localhost:3306`, user `root`, password kosong) untuk `dump-adventureworks_kel4` (`dump-adventureworks`) dan `adn_kl4-v2` (`adn_kl4-v2`). Bila port/password berbeda, ubah melalui Spoon lalu simpan.
3. Jalankan job utama (`START` → buat 13 tabel staging → `t01` → kosongkan fakta & dimensi Tipe 1 → `t02` → `t03` → `t04` SCD 2 → `t10` → `Success`):
   * **Via Spoon (GUI):** Buka [`etl/job_utama.kjb`](etl/job_utama.kjb) → klik **Run (▶)** → **Launch**.
   * **Via Terminal (Kitchen):**
     ```powershell
     & "C:\pentaho\data-integration\Kitchen.bat" /file:"D:\path\dw-kelompok-4\etl\job_utama.kjb" /level:Basic
     ```
4. **Uji idempotensi:** Jalankan `etl/job_utama.kjb` **kedua kalinya**. Eksekusi harus selesai tanpa error (`E=0`) dengan jumlah baris `fact_kinerja_sales_v2` tetap **16.888 baris**.

---

### Langkah 3 — Verifikasi & Rekonsiliasi Data (SQL)

Jalankan 3 skrip verifikasi berikut pada database `adn_kl4-v2` (lewat phpMyAdmin, DBeaver, atau MySQL CLI):

1. [`sql/cek_sumber_vs_staging.sql`](sql/cek_sumber_vs_staging.sql) → pastikan seluruh **13 tabel** berstatus **`COCOK`** (`selisih = 0`).
2. [`sql/rekonsiliasi.sql`](sql/rekonsiliasi.sql) → pastikan seluruh bagian (metrik utama, jumlah baris dimensi, audit `-1`, 2014 Q2, dan integritas SCD Tipe 2) berstatus **`COCOK`** dengan angka acuan:
   * Dimensi aktif: `dim_tanggal` (**2.192**), `dim_wilayah` (**11**), `dim_produk` (**506**), `dim_sales_person` (**18**)
   * Fakta `fact_kinerja_sales_v2`: **16.888 baris** (`163` baris target `produk_key = -2`)
   * Total realisasi: **`$80,487,704.1914`** | Total unit terjual: **`214.516`** | Total target: **`$95,714,000.0000`** | Total selisih: **`-$18,643,059.6833`**
3. [`sql/uji_pertanyaan_bisnis.sql`](sql/uji_pertanyaan_bisnis.sql) → menghasilkan tabel acuan SQL untuk Q1–Q5 sebagai pembanding kueri MDX.

---

### Langkah 4 — Validasi & Jalankan OLAP Cube Mondrian (`olap/schema.xml` & MDX)

1. Pastikan `mysql-connector-j.jar` berada di folder `drivers/` milik **Pentaho Schema Workbench 3.14**.
2. Buka Schema Workbench → atur koneksi JDBC (`Options → Connection`) ke `jdbc:mysql://localhost:3306/adn_kl4-v2` (user `root` atau user read-only).
3. Buka [`olap/schema.xml`](olap/schema.xml) → pastikan bebas elemen merah pada 4 dimensi (`Waktu` via `<DimensionUsage>`, `Wilayah`, `Produk`, `Sales Person`), 5 *base measure*, dan 3 *calculated member*.
4. Buka **New → MDX Query**, lalu jalankan:
   * [`olap/uji_0.mdx`](olap/uji_0.mdx) untuk memverifikasi urutan bulan kalender (`Januari`–`Desember`, bukan abjad).
   * [`olap/q1.mdx`](olap/q1.mdx) s.d. [`olap/q5.mdx`](olap/q5.mdx) (atau kumpulan lengkap [`olap/query.mdx`](olap/query.mdx)) dan cocokkan angkanya dengan hasil [`sql/uji_pertanyaan_bisnis.sql`](sql/uji_pertanyaan_bisnis.sql).

---

### Langkah 5 — Menjalankan Web Dashboard & OLAP View *(Segera Tersedia)*

> **Catatan:** Kode sumber aplikasi web (`dashboard/index.html`, `analysis.html`, `eksplorasi.html`, `dashboard/api/`) serta generator deployment JPivot (`olap-view/`) sedang diselesaikan dan akan segera diunggah ke repositori ini.

Setelah modul Dashboard & OLAP View diunggah, alur menjalankannya secara ringkas adalah:
1. **Buat user MySQL baca-saja (`dashboard_ro`)** dengan hak akses hanya `SELECT` pada `adn_kl4-v2` agar aplikasi web & OLAP tidak dapat mengubah data.
2. **Konfigurasi koneksi PHP:** Salin `dashboard/api/config.example.php` menjadi `dashboard/api/config.php` *(diabaikan oleh `.gitignore`)* dan sesuaikan kredensial `dashboard_ro`.
3. **Deploy OLAP View ke Apache Tomcat 9:** Salin `mysql-connector-j.jar` ke `C:\tomcat9\lib\`, pasang `olap/schema.xml` beserta 14 kueri JPivot ke `webapps\olap\`, lalu jalankan `C:\tomcat9\bin\startup.bat`.
4. **Nyalakan Apache XAMPP (VirtualHost `:82` + Reverse Proxy `/olap/` → `127.0.0.1:8080/olap/`)** agar keempat laman berjalan pada satu alamat:
   * `01 Dashboard`: `http://localhost:82/`
   * `02 Analysis`: `http://localhost:82/analysis`
   * `03 Eksplorasi`: `http://localhost:82/eksplorasi.html`
   * `04 OLAP View`: `http://localhost:82/olap/index.jsp`
5. **Cocokkan angka acuan lintas lapisan (SQL = MDX/OLAP = Dashboard):**

| Tahun | Realisasi Total | Realisasi Bertarget | Target | Selisih | Pencapaian % (CR-01) |
| :---: | ---: | ---: | ---: | ---: | :---: |
| **2011** | `$8,778,552.00` | `$8,778,552.00` | `$14,263,000.00` | `-$5,484,448.00` | **61,55%** |
| **2012** | `$27,133,701.38` | `$27,133,701.38` | `$30,172,000.00` | `-$3,038,298.62` | **89,93%** |
| **2013** | `$32,890,351.73` | `$32,890,351.72` | `$40,920,000.00` | `-$8,029,648.28` | **80,38%** |
| **2014** | `$11,685,099.08` | `$8,268,335.22` | `$10,359,000.00` | `-$2,090,664.78` | **79,82%** |

*(Perbedaan `$0.01` pada 2013 adalah pembulatan desimal 4 digit antara baris produk dengan baris target `-2`; Q2 2014 tidak masuk pembilang pencapaian karena tanpa target.)*

### Mematikan Layanan Setelah Selesai
* Jika Tomcat 9 aktif, matikan lewat `C:\tomcat9\bin\shutdown.bat`.
* Klik **Stop** pada **Apache** dan **MySQL** di XAMPP Control Panel.

---

## Troubleshooting Singkat

| Kendala | Solusi |
| :--- | :--- |
| Import dump `dump-adventureworks` (~105 MB) gagal di phpMyAdmin | Gunakan `mysql.exe` lewat terminal atau DBeaver (lihat Langkah 1). |
| `#1044 Access denied to database 'information_schema'` di phpMyAdmin | Klik database **`adn_kl4-v2`** di panel kiri phpMyAdmin dulu sebelum menjalankan Import/SQL. |
| `Driver class 'com.mysql.cj.jdbc.Driver' not found` | Salin `mysql-connector-j.jar` ke `Pentaho\lib\`, `schema-workbench\drivers\`, dan `tomcat9\lib\`, lalu restart aplikasi. |
| ETL Pentaho gagal terhubung ke database | Pastikan MySQL XAMPP menyala dan nama database persis `dump-adventureworks` & `adn_kl4-v2`. |
| Perubahan tampilan dashboard tidak muncul saat pengujian web | Lakukan *hard reload* dengan **`Ctrl + F5`** pada browser. |
