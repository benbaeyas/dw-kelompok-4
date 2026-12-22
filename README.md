# Data Warehouse & OLAP: Kinerja Sales vs Target (Kelompok 4)

Proyek end-to-end **Data Warehouse, ETL Pentaho, OLAP Mondrian, dan Dashboard Web** (`DW-KEL-04`) di atas basis data operasional **Adventure Works** (`dump-adventureworks` → `adn_kl4-v2`) untuk proses bisnis **Evaluasi Kinerja Penjualan dan Pencapaian Target (*Kinerja Sales vs Target*)**.

Repositori ini memuat keseluruhan artefak proyek mulai dari perancangan Star Schema, skrip DDL & verifikasi SQL, pipeline ETL Pentaho Data Integration, skema OLAP Mondrian & kueri MDX, hingga aplikasi web interaktif (**Dashboard**, **Analysis**, **Eksplorasi**, dan integrasi **OLAP View**).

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

* **`dim_tanggal`** (*conformed*, standar kelas DW v1.0, SCD Tipe 0 — **2.192 baris**: sentinel `-1` + `2010-01-01` s.d. `2015-12-31`)
* **`dim_wilayah`** (SCD Tipe 1 — **11 baris** termasuk sentinel `-1` *Tidak diketahui* untuk 3 manajer korporat tanpa teritori tunggal)
* **`dim_produk`** (*conformed*, SCD Tipe 1 — **506 baris** termasuk atribut `model`, `warna`, `standard_cost`, sentinel `-1`, dan sentinel `-2` khusus baris target kuota sesuai **CR-01**)
* **`dim_sales_person`** (SCD Tipe 2 — **18 baris aktif** termasuk sentinel `-1`, melacak `jabatan`, `manager_id`, `nama_manager`, `komisi_pct`, `bonus`, serta atribut `gender`)
* **`fact_kinerja_sales_v2`** (**16.888 baris** — grain: realisasi & unit terjual per `sales person × kuartal × wilayah × produk`, ditambah 163 baris target kuartalan per `sales person × kuartal × wilayah` pada `produk_key = -2`)

![Diagram Star Schema Versi 2 Final](docs/Bukti%20Gambar/starschema_v2.png)

> **Rumus Persentase Pencapaian (CR-01):**
> `Persentase Pencapaian = (SUM(target_penjualan) + SUM(selisih_realisasi_target)) / SUM(target_penjualan) × 100%`
> Rumus ini menjamin kuartal tanpa kuota (**2014 Q2**, `target_penjualan = NULL`) otomatis tidak mendongkrak persentase pencapaian pada agregasi lintas tahun maupun total keseluruhan.

---

## Pertanyaan Bisnis Utama (Q1–Q5)

Seluruh model DW, OLAP Cube, dan Dashboard Web menjawab 5 pertanyaan bisnis utama (rincian lengkap di [`docs/pertanyaan_bisnis.md`](docs/pertanyaan_bisnis.md)):

1. **Q1 — Tren Pencapaian Kuartalan:** Bagaimana perkembangan pencapaian target penjualan dari kuartal ke kuartal, secara keseluruhan maupun per grup wilayah?
2. **Q2 — Kinerja Wilayah & Salesperson:** Wilayah mana yang paling melampaui dan paling tertinggal dari target setiap tahun, serta bagaimana kinerja tiap salesperson di dalamnya?
3. **Q3 — Peringkat Pencapaian Salesperson:** Siapa salesperson dengan persentase pencapaian tertinggi, siapa yang di bawah target dan seberapa jauh, serta berapa kuartal masing-masing mencapai target?
4. **Q4 — Unit Terjual vs Realisasi & Produk:** Apakah salesperson dengan unit terjual terbanyak selalu menghasilkan realisasi tertinggi, dan berapa rata-rata realisasi per unit beserta bauran produknya?
5. **Q5 — Efektivitas Kelompok Komisi:** Kelompok salesperson dengan tingkat komisi mana yang paling sering mencapai target dan memiliki rata-rata selisih terbaik?

---

## Progres & Artefak Proyek

| Pekan | Fokus Tahapan | Status | Laporan & Artefak Utama |
| :---: | :--- | :---: | :--- |
| **Pekan 10** | Piagam Proyek, Q1–Q5, Star Schema v1, Bus Matrix, Profiling Sumber, Risiko | Selesai | [`laporan/Pekan-10.md`](laporan/Pekan-10.md) |
| **Pekan 11** | Star Schema v2, STTM/Mapping, Strategi SCD, Urutan Load, Desain Cube, Wireframe, Uji Pentaho | Selesai | [`laporan/Pekan-11.md`](laporan/Pekan-11.md) |
| **Pekan 12** | Implementasi Fisik RDBMS (`dim_tanggal` v1.0, `ddl_kelompok-4.sql`), Uji Constraint, Kamus Data, ERD | Selesai | [`laporan/Pekan-12.md`](laporan/Pekan-12.md) |
| **Pekan 13** | ETL Pentaho (`job_utama.kjb`, `t01`–`t10`, SCD Tipe 2), Rekonsiliasi & Uji Q1–Q5 SQL | Selesai | [`laporan/Pekan-13.md`](laporan/Pekan-13.md) |
| **Pekan 14** | OLAP Cube Mondrian (`olap/schema.xml`), 3 Calculated Member, Kueri MDX vs SQL (`olap/query.mdx`) | Selesai | [`laporan/Pekan-14.md`](laporan/Pekan-14.md) |
| **Pekan 15** | Aplikasi Web Dashboard, Analysis, Eksplorasi, API PHP PDO, & Integrasi OLAP View | Selesai | [`dashboard/`](dashboard/), [`sql/setup_readonly_user.sql`](sql/setup_readonly_user.sql), [`dashboard/Bukti Gambar/`](dashboard/Bukti%20Gambar/) |

---

## Struktur Repositori

```text
dw-kelompok-4/
├─ dashboard/                    # Aplikasi web Dashboard, Analysis, Eksplorasi, Wireframe, & Bukti Gambar
│  ├─ api/
│  │  ├─ api.php                 # Backend JSON PDO berparameter (Dashboard, Analysis, Eksplorasi)
│  │  └─ config.example.php      # Contoh konfigurasi koneksi DB (config.php diabaikan oleh .gitignore)
│  ├─ assets/
│  │  ├─ app.css                 # Styling global (sidebar kiri, mode Gelap & Terang)
│  │  ├─ app.js                  # Helper UI, format angka, tema sinkron localStorage
│  │  └─ config.js               # Konfigurasi apiUrl & olapBaseUrl (/olap/view.jsp)
│  ├─ Bukti Gambar/              # 28 tangkapan layar verifikasi (web_*, olap_*, dan sql_p14_*)
│  ├─ index.html                 # Laman 1: Dashboard P1–P5 + Filter Global & Cross-Filter
│  ├─ analysis.html              # Laman 2: Analysis 4 dimensi terikat API + Penjelajah
│  ├─ eksplorasi.html            # Laman 3: Eksplorasi lanjutan P6–P10 + SQL verifikasi
│  ├─ wireframe-dashboard-new.md # Spesifikasi & wireframe versi final
│  ├─ wireframe-dashboard-old.md # Arsip spesifikasi wireframe versi awal
│  ├─ WIREFRAME_OLAP_VIEW_NEW.png
│  └─ perbandingan_wireframe_old_vs_new.png
├─ docs/                         # Seluruh dokumentasi perancangan, pemetaan, ETL, OLAP, & validasi
│  ├─ Bukti Gambar/              # Bukti DB, Star Schema v1/v2, ERD, Uji Constraint, ETL, Rekonsiliasi, SQL & MDX vs SQL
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
├─ sql/                          # Skrip DDL, user read-only, staging, kueri ETL, uji constraint, & rekonsiliasi
│  ├─ dim_tanggal_mysql.sql      # Tabel dim_tanggal standar kelas DW v1.0 (2.192 baris)
│  ├─ ddl_kelompok-4.sql         # DDL Star Schema v2 idempoten (4 dimensi + fakta + FK/CHECK/Index)
│  ├─ setup_readonly_user.sql    # Pembuatan user MySQL baca-saja (dashboard_ro) untuk Dashboard & OLAP
│  ├─ staging_ddl.sql            # DDL 13 tabel staging (stg_*)
│  ├─ kosongkan_dw.sql           # Pembersihan fakta & dimensi Tipe 1 sebelum muat ulang
│  ├─ uji_constraint.sql         # 3 skenario uji penolakan integritas (FK, CHECK, PK)
│  ├─ cek_sumber_vs_staging.sql  # Validasi jumlah baris 13 tabel sumber vs staging
│  ├─ rekonsiliasi.sql           # Rekonsiliasi angka Staging vs DW (selisih = 0), audit -1, 2014 Q2, & SCD 2
│  ├─ uji_pertanyaan_bisnis.sql  # Kueri SQL pembanding untuk Q1–Q5 (validasi MDX vs SQL)
│  ├─ query_t01..t10_*.sql       # Salinan kueri SQL tiap transformasi Pentaho
│  └─ Star_Schema-V1.sql, Star_Schema-V2.sql # Arsip evolusi DDL skema
├─ .gitignore
└─ README.md
```

---

## Tampilan Aplikasi Web & OLAP View

Seluruh 28 tangkapan layar verifikasi (Dashboard, Analysis, Eksplorasi, OLAP View, serta pembanding SQL) tersedia di [`dashboard/Bukti Gambar/`](dashboard/Bukti%20Gambar/), dan spesifikasi desainnya terdokumentasi di [`dashboard/wireframe-dashboard-new.md`](dashboard/wireframe-dashboard-new.md).

### 1. Laman Dashboard Utama (`dashboard/index.html`)
| Ringkasan KPI & Filter Global | Grafik Tren Kuartalan & Kinerja Wilayah |
| :---: | :---: |
| ![Dashboard Utama](dashboard/Bukti%20Gambar/web_01_dashboard_utama.png) | ![Grafik Dashboard](dashboard/Bukti%20Gambar/web_01b_dashboard_grafik.png) |

### 2. Laman Analysis (`dashboard/analysis.html`) & Eksplorasi (`dashboard/eksplorasi.html`)
| Analysis (Terikat API & Penjelajah) | Eksplorasi Multidimensi (Pareto, YoY, Sankey, Manajer) |
| :---: | :---: |
| ![Laman Analysis](dashboard/Bukti%20Gambar/web_07_analysis_atas.png) | ![Laman Eksplorasi](dashboard/Bukti%20Gambar/web_10_eksplorasi_atas.png) |

### 3. Laman OLAP View (Mondrian + JPivot di Tomcat 9)
| Daftar Kueri OLAP View | Drill-Down Dimensi Waktu (Tahun → Kuartal → Bulan) |
| :---: | :---: |
| ![Index OLAP View](dashboard/Bukti%20Gambar/olap_01_index.png) | ![Drill-Down Waktu OLAP View](dashboard/Bukti%20Gambar/olap_03_waktu_drilldown.png) |

---

## Panduan Singkat Menjalankan Proyek dari Awal sampai Akhir

### Prasyarat Software

| Komponen | Kegunaan |
| :--- | :--- |
| **XAMPP** (Apache + PHP + MySQL/MariaDB) | Database sumber `dump-adventureworks`, target `adn_kl4-v2`, dan server PHP Dashboard |
| **Java JDK / JRE** (8 atau 11) | Runtime Pentaho Data Integration, Schema Workbench, dan Apache Tomcat 9 |
| **Driver `mysql-connector-j.jar`** | Konektor JDBC MySQL/MariaDB (salin ke `Pentaho\lib\`, `schema-workbench\drivers\`, dan `tomcat9\lib\`) |
| **Pentaho Data Integration (Spoon / Kitchen)** | Menjalankan pipeline ETL (`etl/job_utama.kjb`) |
| **Pentaho Schema Workbench 3.14** *(opsional/audit)* | Memvalidasi visual `olap/schema.xml` dan menjalankan kueri MDX (`olap/query.mdx`) |
| **Apache Tomcat 9** + webapp `olap` (`mondrian.war`) | Menjalankan cube Mondrian + JPivot untuk laman `04 OLAP View` |
| **DBeaver** *(opsional)* | Alternatif import dump SQL besar & ERD reverse engineering |

> **Aturan penting:** Pastikan layanan **MySQL** di XAMPP selalu menyala (**Start / hijau**) sebelum menjalankan skrip SQL, Pentaho ETL, Schema Workbench, maupun Web Dashboard.

---

### Langkah 1 — Siapkan Database Sumber (`dump-adventureworks`) & Target (`adn_kl4-v2`)

1. **Nyalakan MySQL** (dan Apache bila ingin memakai phpMyAdmin) di XAMPP Control Panel.
2. **Buat & import database sumber OLTP (`dump-adventureworks`)** dari file `NEW-dump-adventureworks.sql` (~105 MB). Karena ukuran file melebihi batas upload standar phpMyAdmin, gunakan MySQL CLI (atau DBeaver):
   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS ``dump-adventureworks`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root dump-adventureworks < "D:\path\NEW-dump-adventureworks.sql"'
   ```
   *(Tunggu 1–3 menit sampai selesai tanpa error. Database `dump-adventureworks` berisi 71 tabel dan bersifat read-only — jangan diubah isinya.)*
3. **Buat database target DW (`adn_kl4-v2`)**, pasang `dim_tanggal` standar v1.0, jalankan DDL Star Schema v2, dan buat user baca-saja `dashboard_ro`:
   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS ``adn_kl4-v2`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root adn_kl4-v2 < "sql\dim_tanggal_mysql.sql"'
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root adn_kl4-v2 < "sql\ddl_kelompok-4.sql"'
   cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root < "sql\setup_readonly_user.sql"'
   ```
   *(Jika memakai phpMyAdmin, wajib klik database `adn_kl4-v2` di panel kiri sebelum meng-import `sql/dim_tanggal_mysql.sql` dan `sql/ddl_kelompok-4.sql`.)*
4. *(Opsional)* Import ulang [`sql/ddl_kelompok-4.sql`](sql/ddl_kelompok-4.sql) sekali lagi untuk memverifikasi idempotensi, dan jalankan 3 blok [`sql/uji_constraint.sql`](sql/uji_constraint.sql) satu per satu (masing-masing wajib ditolak oleh constraint FK, CHECK, dan PK).

---

### Langkah 2 — Jalankan Pipeline ETL Pentaho (`etl/job_utama.kjb`)

1. Pastikan `mysql-connector-j.jar` sudah disalin ke folder `lib/` Pentaho Data Integration.
2. Koneksi bawaan di berkas `.kjb`/`.ktr` memakai setelan default XAMPP (`localhost:3306`, user `root`, password kosong) untuk `dump-adventureworks_kel4` (`dump-adventureworks`) dan `adn_kl4-v2` (`adn_kl4-v2`). Sesuaikan di Spoon lalu simpan bila port/password berbeda.
3. Eksekusi job utama (`START` → buat 13 tabel staging → `t01` → kosongkan fakta & dimensi Tipe 1 → `t02` → `t03` → `t04` SCD 2 → `t10` → `Success`):
   * **Via Spoon (GUI):** Buka [`etl/job_utama.kjb`](etl/job_utama.kjb) → klik **Run (▶)** → **Launch**.
   * **Via Terminal (Kitchen):**
     ```powershell
     & "C:\pentaho\data-integration\Kitchen.bat" /file:"D:\path\dw-kelompok-4\etl\job_utama.kjb" /level:Basic
     ```
4. **Uji idempotensi:** Jalankan `etl/job_utama.kjb` **kedua kalinya**. Hasil harus bersih (`E=0`, tanpa *duplicate key*) dengan jumlah baris `fact_kinerja_sales_v2` tetap **16.888 baris**.

---

### Langkah 3 — Verifikasi & Rekonsiliasi Data (SQL)

Jalankan 3 skrip ini pada database `adn_kl4-v2` (via phpMyAdmin, DBeaver, atau MySQL CLI):

1. [`sql/cek_sumber_vs_staging.sql`](sql/cek_sumber_vs_staging.sql) → pastikan seluruh **13 dari 13 tabel** berstatus **`COCOK`** (`selisih = 0`).
2. [`sql/rekonsiliasi.sql`](sql/rekonsiliasi.sql) → pastikan seluruh bagian berstatus **`COCOK`** dengan angka acuan:
   * Dimensi aktif: `dim_tanggal` (**2.192**), `dim_wilayah` (**11**), `dim_produk` (**506**), `dim_sales_person` (**18**)
   * Fakta `fact_kinerja_sales_v2`: **16.888 baris** (`163` baris target `produk_key = -2`)
   * Total realisasi: **`$80,487,704.17918800`** *(selisih `0.00000000` terhadap staging)*
   * Total unit terjual: **`214.516`** *(selisih `0`)*
   * Total target (kuota): **`$95,714,000.00000000`** *(selisih `0.00000000`)*
   * Total selisih: **`-$18,643,059.68315000`** *(selisih `0.00000000`; hanya kuartal bertarget, 2014 Q2 `target = NULL`)*
3. [`sql/uji_pertanyaan_bisnis.sql`](sql/uji_pertanyaan_bisnis.sql) → tabel pembanding SQL untuk 5 pertanyaan bisnis (Q1–Q5).

---

### Langkah 4 — Jalankan OLAP Cube Mondrian & OLAP View (Schema Workbench / Tomcat 9)

1. **Audit & Uji Kueri MDX (Pentaho Schema Workbench 3.14):**
   * Salin `mysql-connector-j.jar` ke folder `drivers/` Schema Workbench, lalu atur koneksi ke `jdbc:mysql://localhost:3306/adn_kl4-v2`.
   * Buka [`olap/schema.xml`](olap/schema.xml) (pastikan bebas elemen merah), lalu jalankan [`olap/uji_0.mdx`](olap/uji_0.mdx) (verifikasi urutan bulan `Januari`–`Desember`) serta [`olap/q1.mdx`](olap/q1.mdx)–[`olap/q5.mdx`](olap/q5.mdx) / [`olap/query.mdx`](olap/query.mdx) dan cocokkan dengan [`sql/uji_pertanyaan_bisnis.sql`](sql/uji_pertanyaan_bisnis.sql).
2. **Deploy OLAP View (Apache Tomcat 9 + `mondrian.war`):**
   * Pastikan webapp `olap` (`mondrian.war`) sudah diekstrak ke `C:\tomcat9\webapps\olap\` dan `mysql-connector-j.jar` disalin ke `C:\tomcat9\lib\`.
   * Pasang [`olap/schema.xml`](olap/schema.xml) dan konfigurasi kueri JPivot ke `C:\tomcat9\webapps\olap\` (sesuaikan password `dashboard_ro` bila diubah dari default [`sql/setup_readonly_user.sql`](sql/setup_readonly_user.sql)).
   * Jalankan Tomcat 9:
     ```powershell
     Start-Process "C:\tomcat9\bin\startup.bat" -WorkingDirectory "C:\tomcat9\bin"
     ```

---

### Langkah 5 — Konfigurasi & Buka Web Dashboard (`dashboard/`)

1. **Siapkan konfigurasi database PHP:**
   Salin [`dashboard/api/config.example.php`](dashboard/api/config.example.php) menjadi `dashboard/api/config.php` *(diabaikan oleh `.gitignore` agar kredensial tidak ter-upload ke GitHub)* lalu sesuaikan user & password dari [`sql/setup_readonly_user.sql`](sql/setup_readonly_user.sql):
   ```php
   <?php
   return [
       'dsn'  => 'mysql:host=127.0.0.1;port=3306;dbname=adn_kl4-v2;charset=utf8mb4',
       'user' => 'dashboard_ro',
       'pass' => 'PasswordAmanKl4_2026!',
   ];
   ```
   > **Peringatan keamanan:** Password default di atas hanya untuk pemakaian lokal (`localhost`). Jika dipasang ke publik/internet, wajib ganti password user `dashboard_ro`.

2. **Sambungkan Apache XAMPP + Tomcat 9 (VirtualHost `:82` — Direkomendasikan):**
   * Di `C:\xampp\apache\conf\httpd.conf`: tambahkan `Listen 82` dan aktifkan modul `mod_headers`, `mod_proxy`, `mod_proxy_http`, serta `mod_rewrite`.
   * Di `C:\xampp\apache\conf\extra\httpd-vhosts.conf`: tambahkan konfigurasi berikut *(ganti path `D:/dw-kelompok-4/dashboard` sesuai lokasi folder Anda, gunakan garis miring `/`)*:
     ```apache
     <VirtualHost *:82>
         ServerName localhost
         UseCanonicalName Off
         DocumentRoot "D:/dw-kelompok-4/dashboard"

         <Directory "D:/dw-kelompok-4/dashboard">
             Options -Indexes
             AllowOverride None
             Require all granted
         </Directory>

         <Location "/api/config.php">
             Require all denied
         </Location>

         <FilesMatch "\.(html|js|css)$">
             Header set Cache-Control "no-cache"
         </FilesMatch>

         RewriteEngine On
         RewriteRule ^/analysis$  /analysis.html [L]
         RewriteRule ^/analysis/$ /analysis [R=301,L]

         RedirectMatch 301 ^/olap$ /olap/
         ProxyPreserveHost On
         ProxyPass        /olap/ http://127.0.0.1:8080/olap/
         ProxyPassReverse /olap/ http://127.0.0.1:8080/olap/

         <LocationMatch "^/olap/(xmla|testpage\.jsp)">
             Require all denied
         </LocationMatch>

         ErrorLog  "logs/dw-kelompok4.log"
         CustomLog "logs/dw-kelompok4.log" combined
     </VirtualHost>
     ```
   * **Restart Apache** di XAMPP Control Panel (pastikan **Apache**, **MySQL**, dan **Tomcat 9** aktif).
   * *(Alternatif cepat tanpa VirtualHost: salin folder proyek ke `C:\xampp\htdocs\dw-kelompok-4` — jangan tertukar dengan `htdocs\dashboard` bawaan XAMPP — ubah `olapBaseUrl` di [`dashboard/assets/config.js`](dashboard/assets/config.js) menjadi `'http://127.0.0.1:8080/olap/view.jsp'`, lalu buka `http://localhost/dw-kelompok-4/dashboard/index.html`.)*

3. **Buka ke-4 laman di browser:**

| Laman | Alamat (VirtualHost `:82`) | Fungsi |
| :--- | :--- | :--- |
| **01 Dashboard** | `http://localhost:82/` | 5 kartu KPI, P1–P5, filter global (Tahun, Wilayah, Kategori), *cross-filter* |
| **02 Analysis** | `http://localhost:82/analysis` | Ringkasan eksekutif & analisis 4 dimensi terikat API + Penjelajah |
| **03 Eksplorasi** | `http://localhost:82/eksplorasi.html` | P6–P10 (Pareto, YoY Sub-Kategori, Ketercapaian Kuartal, Sankey, Manajer & Model) |
| **04 OLAP View** | `http://localhost:82/olap/index.jsp` | Daftar kueri MDX Mondrian + JPivot (drill-down, slice, dice, swap axis) |

4. **Checklist angka acuan (Dashboard = Analysis = OLAP View = SQL):**

| Tahun | Realisasi Total | Realisasi Bertarget | Target | Selisih | Pencapaian % (CR-01) |
| :---: | ---: | ---: | ---: | ---: | :---: |
| **2011** | `$8,778,552.00` | `$8,778,552.00` | `$14,263,000.00` | `-$5,484,448.00` | **61,55%** |
| **2012** | `$27,133,701.38` | `$27,133,701.38` | `$30,172,000.00` | `-$3,038,298.62` | **89,93%** |
| **2013** | `$32,890,351.73` | `$32,890,351.72` | `$40,920,000.00` | `-$8,029,648.28` | **80,38%** |
| **2014** | `$11,685,099.08` | `$8,268,335.22` | `$10,359,000.00` | `-$2,090,664.78` | **79,82%** |

*(Perbedaan `$0.01` pada 2013 merupakan pembulatan desimal antara baris produk vs baris target `-2`; Q2 2014 tidak masuk pembilang pencapaian karena tanpa target.)*

---

### Mematikan Layanan Setelah Selesai

1. Matikan Tomcat 9:
   ```powershell
   Start-Process "C:\tomcat9\bin\shutdown.bat" -WorkingDirectory "C:\tomcat9\bin" -Wait
   ```
2. Klik **Stop** pada **Apache** dan **MySQL** di XAMPP Control Panel.

---

## Troubleshooting Singkat

| Gejala / Pesan Error | Penyebab | Solusi |
| :--- | :--- | :--- |
| Import `NEW-dump-adventureworks.sql` (~105 MB) gagal di phpMyAdmin | Melebihi batas upload bawaan phpMyAdmin | Gunakan perintah `mysql.exe` CLI atau DBeaver (lihat Langkah 1). |
| `#1044 Access denied to database 'information_schema'` | Import/SQL dijalankan saat tab aktif masih di `information_schema` | Klik database **`adn_kl4-v2`** di panel kiri phpMyAdmin dulu sebelum Import. |
| `#2006 MySQL server has gone away` saat cek constraint | Bug MariaDB 10.4 XAMPP pada `information_schema.TABLE_CONSTRAINTS` | Pakai [`sql/ddl_kelompok-4.sql`](sql/ddl_kelompok-4.sql) versi terbaru di repo ini (memakai `SHOW CREATE TABLE`). |
| `#1030 Got error 176 ... from storage engine Aria` saat `GRANT` | Tabel sistem MariaDB korup saat `GRANT` / `FLUSH PRIVILEGES` | Jalankan di SQL phpMyAdmin (`root`): `REPAIR TABLE mysql.db, mysql.global_priv, mysql.tables_priv, mysql.columns_priv, mysql.procs_priv;` lalu ulangi `setup_readonly_user.sql`. |
| `Illegal mix of collations` di Pentaho `t04` | Collation tabel staging berbeda | Gunakan [`etl/job_utama.kjb`](etl/job_utama.kjb) dan [`etl/t04_dim_sales_person.ktr`](etl/t04_dim_sales_person.ktr) terbaru (`utf8mb4_unicode_ci`). |
| `Driver class 'com.mysql.cj.jdbc.Driver' not found` | Driver MySQL JDBC belum terpasang | Salin `mysql-connector-j.jar` ke `Pentaho\lib\`, `schema-workbench\drivers\`, dan `C:\tomcat9\lib\`, lalu restart. |
| `Gagal memuat data` di Dashboard | MySQL mati atau `config.php` belum sesuai | Pastikan MySQL aktif, cek `dashboard/api/config.php`, dan pastikan [`sql/setup_readonly_user.sql`](sql/setup_readonly_user.sql) sudah dijalankan. |
| `/olap/` menampilkan 404 atau 503 Service Unavailable | Tomcat 9 belum menyala atau `ProxyPass` belum aktif | Jalankan `startup.bat` Tomcat dan periksa `httpd.conf` + `httpd-vhosts.conf`, lalu restart Apache. |
| `Access denied` pada Apache VirtualHost | Path `DocumentRoot` / `<Directory>` salah atau memakai `\` | Pastikan path memakai `/` dan menunjuk ke folder `dw-kelompok-4/dashboard`. |
| Tampilan / grafik lama masih muncul | Cache browser menyimpan aset lama | Lakukan *hard reload* dengan **`Ctrl + F5`**. |
