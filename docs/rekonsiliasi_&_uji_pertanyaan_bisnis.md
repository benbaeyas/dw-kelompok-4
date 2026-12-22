# Laporan Rekonsiliasi Data & Pengujian Pertanyaan Bisnis

**Kelompok:** 4 (Empat)  
**Proses Bisnis:** Kinerja Sales vs Target  
**Database Target:** `adn_kl4-v2`  
**Tabel Fakta:** `fact_kinerja_sales_v2` (4 Dimensi Final: `dim_tanggal`, `dim_wilayah`, `dim_produk`, `dim_sales_person`)  
**Referensi Pipeline:** `etl/job_utama.kjb`, `sql/rekonsiliasi.sql`, `sql/uji_pertanyaan_bisnis.sql`, `docs/panduan_etl.md`  

---

## 1. Pendahuluan

Laporan ini menyajikan hasil evaluasi pasca-eksekusi pipeline ETL Pentaho Data Integration (`etl/job_utama.kjb`) yang mencakup dua pilar pengujian utama:
1. **Rekonsiliasi Integritas Data (*Data Reconciliation*):** Membuktikan bahwa pemuatan data dari 13 tabel staging ke Data Warehouse berlangsung utuh, akurat, bebas duplikasi target (CR-01), dan bebas dimensi turunan (CR-02).
2. **Pengujian Kueri SQL Pertanyaan Bisnis (*Business Questions Verification*):** Membuktikan bahwa skema 4 dimensi mampu menjawab 5 pertanyaan bisnis strategis (Q1–Q5) secara presisi sebagai *ground truth* sebelum implementasi OLAP Mondrian (`olap/schema.xml` & `olap/query.mdx`) pada Pekan 13.

> [!IMPORTANT]
> Pasca-CR-02 (penghapusan `dim_kategori_kinerja` dan penambahan atribut `model`/`warna`/`standard_cost` pada `dim_produk` serta `gender`/`manager_id`/`nama_manager` pada `dim_sales_person`), seluruh kueri SQL pada `sql/rekonsiliasi.sql` dan `sql/uji_pertanyaan_bisnis.sql` telah diperbarui agar menghitung status pencapaian secara dinamis dari `selisih_realisasi_target >= 0` pada baris `produk_key = -2`. Nilai angka agregat fakta tidak berubah (tetap 16.888 baris). Tangkapan layar di bawah merupakan hasil eksekusi baseline dan perlu diambil ulang setelah menjalankan `job_utama.kjb` versi terbaru di MySQL lokal.

---

## BAGIAN I: REKONSILIASI DATA WAREHOUSE

### 1.1. Rekonsiliasi Ukuran Utama (Staging vs Fakta DW)

Pengujian ini membandingkan agregasi total nilai transaksi reseller dan target kuota antara tabel staging mentah (`stg_salesorderdetail`, `stg_salesorderheader`, `stg_salespersonquotahistory`) dengan tabel fakta `fact_kinerja_sales_v2`:

| Ukuran Metrik | Nilai Staging | Nilai Fakta DW | Selisih | Status |
|:---|:---:|:---:|:---:|:---:|
| **Total Realisasi Penjualan (USD)** | \$80.487.704,17918800 | \$80.487.704,17918800 | \$0,00000000 | **COCOK (100%)** |
| **Total Unit Terjual** | 214.516 | 214.516 | 0 | **COCOK (100%)** |
| **Total Target (Kuota, USD)** | \$95.714.000,00 | \$95.714.000,00 | \$0,00 | **COCOK (100%)** |
| **Jumlah Salesperson-Kuartal Bertarget (`produk_key = -2`)** | 163 | 163 | 0 | **COCOK (100%)** |
| **Total Selisih (Realisasi − Target, USD)** | -\$18.643.059,68315000 | -\$18.643.059,68315000 | \$0,00000000 | **COCOK (100%)** |

> [!NOTE]
> Dengan presisi **`DECIMAL(18,8)`** pada kolom nilai uang di `fact_kinerja_sales_v2` (sesuai 8 angka desimal hasil perkalian `DECIMAL(19,4) × DECIMAL(10,4)` di `stg_salesorderdetail`), seluruh lima metrik rekonsiliasi antara staging dan tabel fakta menghasilkan selisih mutlak **`0,00000000` (COCOK 100%)**.

![Bukti Rekonsiliasi Ukuran Utama](<Bukti Gamber/rekonsiliasi 1.png>)

*Gambar 1.1: Hasil eksekusi kueri rekonsiliasi metrik utama (Staging vs Fakta).*

---

### 1.2. Rekonsiliasi Volume Baris Tabel Dimensi (4 Dimensi Final)

Verifikasi volume baris pada seluruh 4 tabel dimensi murni OLTP (ditambah baris sentinel `-1` dan `-2`) untuk memastikan tidak ada data master yang hilang atau terduplikasi:

| Nama Tabel Dimensi | Jumlah Baris Terbentuk | Rincian Baris | Status |
|:---|:---:|:---|:---:|
| `dim_tanggal` | 2.192 | 2.191 tanggal kalender (2010–2015) + 1 baris `-1` (standar dosen v1.0) | **COCOK** |
| `dim_wilayah` | 11 | 10 wilayah AdventureWorks + 1 baris `-1` (Tidak diketahui) | **COCOK** |
| `dim_produk` | 506 | 504 produk AdventureWorks + 1 baris `-1` + 1 baris `-2` (Baris Target / CR-01) | **COCOK** |
| `dim_sales_person` (Baris Aktif) | 18 | 17 salesperson aktif (ID 274–290) + 1 baris `-1` (Tidak diketahui) | **COCOK** |

*(Catatan CR-02: Tabel `dim_kategori_kinerja` telah dihapus dari arsitektur DW sehingga tidak lagi menjadi bagian dari tabel dimensi.)*

![Bukti Rekonsiliasi Dimensi](<Bukti Gamber/rekonsiliasi 2.png>)

*Gambar 1.2: Tangkapan layar baseline verifikasi jumlah baris dimensi (ambil ulang pasca-CR-02 agar menampilkan 4 dimensi final).*

---

### 1.3. Audit Kualitas Kunci Asing & Penanganan Nilai Tak Diketahui (`-1`)

Pemeriksaan integritas referensial 4 *foreign key* pada `fact_kinerja_sales_v2`:

| Pemeriksaan Kunci Asing | Jumlah Baris `-1` | Total Baris Fakta | Analisis Temuan |
|:---|:---:|:---:|:---|
| **Tanggal Tidak Diketahui (`tanggal_kuartal_key = -1`)** | **0** | 16.888 | Seluruh periode kuartal (2011 Q2–2014 Q2) terpetakan valid ke `dim_tanggal` standar dosen. |
| **Salesperson Tidak Diketahui (`sales_person_key = -1`)** | **0** | 16.888 | Seluruh baris fakta terpetakan ke 17 staf penjualan valid. |
| **Wilayah Tidak Diketahui (`wilayah_key = -1`)** | **1.225** | 16.888 | Berasal dari transaksi & kuota 3 Sales Manager (ID 274, 285, 287) yang tidak memiliki `TerritoryID` tunggal di OLTP. |
| **Produk Tidak Diketahui (`produk_key = -1`)** | **0** | 16.888 | Seluruh barang pesanan terpetakan ke 250 produk aktif valid; 163 baris kuota memakai sentinel `produk_key = -2`. |

![Bukti Audit Foreign Key dan Wilayah Tak Diketahui](<Bukti Gamber/rekonsiliasi 3.png>)

*Gambar 1.3: Hasil kueri audit keberadaan foreign key default `-1` pada tabel fakta.*

---

### 1.4. Rekonsiliasi Distribusi Status Pencapaian (Perhitungan Dinamis, Tanpa Dimensi Turunan)

Sesuai CR-02, distribusi status pencapaian pada tingkat salesperson × kuartal dihitung langsung dari kolom fakta (`target_penjualan`, `realisasi_penjualan`, `selisih_realisasi_target`) pada `sql/rekonsiliasi.sql` Bagian D:

| Status Pencapaian (Dinamis) | Jumlah Salesperson-Kuartal | Keterangan Logika Bisnis |
|:---|:---:|:---|
| `BELUM_TERCAPAI` | 124 | Ada target & ada realisasi, `selisih_realisasi_target < 0` (< 100%). |
| `TERCAPAI` | 37 | Ada target & `selisih_realisasi_target >= 0` (≥ 100%). |
| `TANPA_TARGET` | 16 | Realisasi penjualan pada kuartal 2014 Q2 (`target_penjualan IS NULL`). |
| `TARGET_SAJA` | 2 | Penetapan kuota target tanpa transaksi realisasi (Staf 274 pada 2011 Q2 & Staf 285 pada 2013 Q2). |
| **Total Periode Teramati** | **179** | **Cocok 100% dengan hasil profiling data OLTP.** |

![Bukti Distribusi Status Pencapaian](<Bukti Gamber/rekonsiliasi 4.png>)

*Gambar 1.4: Hasil kueri rekonsiliasi distribusi status pencapaian kuartalan.*

---

### 1.5. Audit Khusus Kuartal Tanpa Target (2014 Q2)

Verifikasi penanganan khusus untuk Kuartal 2 Tahun 2014 (`tanggal_kuartal_key = 20140401`):

* **Jumlah Baris Fakta 2014 Q2:** 1.549 baris (seluruhnya baris realisasi produk; 0 baris `produk_key = -2`).
* **Baris dengan Target `NULL`:** 1.549 baris (100%).
* **Kesimpulan:** Seluruh transaksi 2014 Q2 tersimpan sebagai realisasi murni dengan `target_penjualan = NULL` dan `selisih_realisasi_target = NULL`, sehingga aman dari *division by zero* maupun bias persentase pencapaian target.

![Bukti Audit Kuartal 2014 Q2](<Bukti Gamber/rekonsiliasi 5.png>)

*Gambar 1.5: Hasil verifikasi integritas baris kuartal 2014 Q2.*

---

### 1.6. Audit Integritas SCD Tipe 2 (`dim_sales_person`)

Pengecekan konsistensi rentang tanggal berlaku (`row_effective_date`, `row_expiry_date`) dan kelengkapan hierarki atasan (`manager_id`, `nama_manager`) pada `dim_sales_person`:

* Kueri pemeriksaan baris anomali (tumpang tindih tanggal atau lebih dari satu baris aktif per `business_entity_id`) menghasilkan **0 baris**.
* Seluruh 17 salesperson aktif (ditambah baris `-1`) valid secara temporal dan terpetakan ke manajernya (Brian S Welcker, Stephen Y Jiang, Syed E Abbas, Amy E Alberts).

![Bukti Integritas SCD Tipe 2](<Bukti Gamber/rekonsiliasi 6.png>)

*Gambar 1.6: Hasil kueri audit validitas rentang tanggal SCD Tipe 2.*

---

## BAGIAN II: PENGUJIAN 5 PERTANYAAN BISNIS (SQL VS DW)

Seluruh 5 pertanyaan bisnis dieksekusi memakai `sql/uji_pertanyaan_bisnis.sql` pada `fact_kinerja_sales_v2` (4 dimensi murni OLTP) untuk memvalidasi *ground truth* sebelum dibandingkan dengan kueri MDX pada Pekan 13.

> [!NOTE]
> Sesuai CR-01 & CR-02:
> * **Formula Persentase Pencapaian Kuota:**
>   $$\text{Pencapaian (\%)} = \frac{\sum(\text{target}) + \sum(\text{selisih})}{\sum(\text{target})} \times 100\%$$
>   Aman dari *fan-out target* dan otomatis mengecualikan kuartal tanpa target (2014 Q2).
> * **Status Kuartal Tercapai:** Dihitung dinamis dari baris `produk_key = -2 AND target_penjualan IS NOT NULL AND selisih_realisasi_target >= 0`.

---

### 2.1. Pertanyaan Bisnis 1 (Q1): Tren Pencapaian Target Kuartalan Keseluruhan dan per Grup Wilayah

* **Rumusan:** *"Bagaimana perkembangan pencapaian target penjualan dari kuartal ke kuartal, baik secara keseluruhan maupun di setiap wilayah?"*
* **Kueri SQL:**
  ```sql
  SELECT t.tahun, t.kuartal,
         '(SEMUA WILAYAH)' AS grup_wilayah,
         SUM(f.realisasi_penjualan)                        AS realisasi_total,
         SUM(f.target_penjualan)                           AS target,
         SUM(f.selisih_realisasi_target)                   AS selisih,
         ROUND(100 * (SUM(f.target_penjualan) + SUM(f.selisih_realisasi_target))
               / NULLIF(SUM(f.target_penjualan), 0), 2)    AS pencapaian_pct
  FROM fact_kinerja_sales_v2 f
  JOIN dim_tanggal t ON t.tanggal_key = f.tanggal_kuartal_key
  GROUP BY t.tahun, t.kuartal

  UNION ALL

  SELECT t.tahun, t.kuartal,
         w.grup_wilayah,
         SUM(f.realisasi_penjualan),
         SUM(f.target_penjualan),
         SUM(f.selisih_realisasi_target),
         ROUND(100 * (SUM(f.target_penjualan) + SUM(f.selisih_realisasi_target))
               / NULLIF(SUM(f.target_penjualan), 0), 2)
  FROM fact_kinerja_sales_v2 f
  JOIN dim_tanggal t ON t.tanggal_key = f.tanggal_kuartal_key
  JOIN dim_wilayah w ON w.wilayah_key = f.wilayah_key
  GROUP BY t.tahun, t.kuartal, w.grup_wilayah
  ORDER BY tahun, kuartal, grup_wilayah;
  ```
* **Bukti Eksekusi:**

![Bukti Uji Pertanyaan Bisnis 1](<Bukti Gamber/uji_pertanyaan_bisnis 1.png>)

*Gambar 2.1: Hasil eksekusi kueri SQL Q1 (53 baris × 7 kolom).*

* **Temuan Analitik:**
  * **Korporat Keseluruhan:** Pulih dari **12,59%** di **2011 Q2** (Realisasi \$489.328,58 vs Target \$3.886.000,00) ke **63,07%** (2011 Q3), **99,79%** (2011 Q4), dan mencapai puncak **128,42%** pada **2012 Q1** (Surplus +\$1.440.085,99).
  * **North America:** Penggerak utama perusahaan, menembus puncak **129,77%** pada 2012 Q1.
  * **Europe:** Mulai tercatat di **2012 Q2** (61,31%), melonjak ke 93,90% (2012 Q3), dan melampaui kuota di **2012 Q4** sebesar **110,89%** (+\$55.015,35).
  * **Tidak diketahui (3 Manajer Korporat):** Kuota relatif kecil (\$7.000–\$169.000) sehingga rasio persentase lebih volatil (322,64% di 2011 Q3; 147,82% di 2012 Q4).

---

### 2.2. Pertanyaan Bisnis 2 (Q2): Wilayah Terbaik dan Tertinggal per Tahun serta Kinerja Salesperson di Dalamnya

* **Rumusan:** *"Wilayah mana yang paling melampaui target dan wilayah mana yang paling tertinggal dari target pada setiap tahun, serta bagaimana kinerja tiap salesperson di dalamnya?"*
* **Kueri SQL:**
  ```sql
  WITH sp AS (
      SELECT t.tahun, w.grup_wilayah, w.nama_negara, w.nama_wilayah,
             s.business_entity_id, MAX(s.nama_lengkap) AS nama_lengkap,
             SUM(f.realisasi_penjualan)                AS realisasi_total,
             SUM(f.target_penjualan)                   AS target,
             SUM(f.selisih_realisasi_target)           AS selisih
      FROM fact_kinerja_sales_v2 f
      JOIN dim_tanggal t      ON t.tanggal_key      = f.tanggal_kuartal_key
      JOIN dim_wilayah w      ON w.wilayah_key      = f.wilayah_key
      JOIN dim_sales_person s ON s.sales_person_key = f.sales_person_key
      WHERE f.sales_person_key <> -1
      GROUP BY t.tahun, w.grup_wilayah, w.nama_negara, w.nama_wilayah, s.business_entity_id
      HAVING SUM(f.target_penjualan) IS NOT NULL
  ),
  wil AS (
      SELECT sp.*,
             SUM(realisasi_total) OVER (PARTITION BY tahun, nama_wilayah) AS wil_realisasi,
             SUM(target)          OVER (PARTITION BY tahun, nama_wilayah) AS wil_target,
             SUM(selisih)         OVER (PARTITION BY tahun, nama_wilayah) AS wil_selisih
      FROM sp
  ),
  hit AS (
      SELECT wil.*,
             ROUND(100 * (wil_target + wil_selisih) / NULLIF(wil_target, 0), 2) AS wil_pencapaian_pct,
             ROUND(100 * (target + selisih)         / NULLIF(target, 0), 2)     AS sp_pencapaian_pct
      FROM wil
  )
  SELECT tahun, grup_wilayah, nama_negara, nama_wilayah,
         wil_realisasi, wil_target, wil_selisih, wil_pencapaian_pct,
         DENSE_RANK() OVER (PARTITION BY tahun ORDER BY wil_pencapaian_pct DESC) AS wil_rank_terbaik,
         DENSE_RANK() OVER (PARTITION BY tahun ORDER BY wil_pencapaian_pct ASC)  AS wil_rank_terburuk,
         nama_lengkap,
         realisasi_total AS sp_realisasi, target AS sp_target, selisih AS sp_selisih,
         sp_pencapaian_pct
  FROM hit
  ORDER BY tahun, wil_rank_terbaik, nama_wilayah, sp_pencapaian_pct DESC;
  ```
* **Bukti Eksekusi:**

![Bukti Uji Pertanyaan Bisnis 2 - Bagian Wilayah](<Bukti Gamber/uji_pertanyaan_bisnis 2.1.png>)

*Gambar 2.2a: Hasil kueri SQL Q2 bagian wilayah & peringkat.*

![Bukti Uji Pertanyaan Bisnis 2 - Bagian Salesperson](<Bukti Gamber/uji_pertanyaan_bisnis 2.2.png>)

*Gambar 2.2b: Hasil kueri SQL Q2 bagian rincian kinerja tiap salesperson.*

* **Temuan Analitik:**
  * **Tahun 2011:** Wilayah terbaik adalah **Northwest** (71,06%: Pamela O Ansman-Wolfe 72,21%, David R Campbell 69,85%); wilayah operasional paling tertinggal adalah **Central** (57,45%: Jillian Carson) selain kelompok korporat *Tidak diketahui* (22,96%).
  * **Tahun 2012:** **Northwest** kembali memimpin dengan capaian **106,03%** (surplus +\$166.972,70), ditopang Pamela O Ansman-Wolfe (130,34%) dan David R Campbell (103,71%), diikuti **Southeast** (97,11%) dan **Southwest** (91,85%).

---

### 2.3. Pertanyaan Bisnis 3 (Q3): Evaluasi Kinerja Salesperson (Peringkat, Gap, & Konsistensi Kuartal Tercapai)

* **Rumusan:** *"Siapa salesperson dengan persentase pencapaian tertinggi, siapa yang berada di bawah target dan seberapa jauh, serta berapa kuartal masing-masing berhasil mencapai target?"*
* **Kueri SQL (Diperbarui CR-02 — Tanpa `dim_kategori_kinerja`):**
  ```sql
  SELECT s.business_entity_id,
         MAX(s.nama_lengkap)                                 AS nama_lengkap,
         MAX(s.nama_manager)                                 AS nama_manager,
         SUM(f.realisasi_penjualan)                          AS realisasi_total,
         SUM(f.target_penjualan)                             AS target,
         SUM(f.selisih_realisasi_target)                     AS selisih,
         ROUND(100 * (SUM(f.target_penjualan) + SUM(f.selisih_realisasi_target))
               / NULLIF(SUM(f.target_penjualan), 0), 2)      AS pencapaian_pct,
         CASE WHEN SUM(f.selisih_realisasi_target) >= 0 THEN 'DI ATAS/SESUAI TARGET'
              ELSE 'DI BAWAH TARGET' END                     AS status_total,
         COUNT(DISTINCT CASE WHEN f.produk_key = -2 AND f.target_penjualan IS NOT NULL
                             THEN f.tanggal_kuartal_key END) AS kuartal_bertarget,
         COUNT(DISTINCT CASE WHEN f.produk_key = -2
                              AND f.target_penjualan IS NOT NULL
                              AND f.selisih_realisasi_target >= 0
                             THEN f.tanggal_kuartal_key END) AS kuartal_tercapai
  FROM fact_kinerja_sales_v2 f
  JOIN dim_sales_person s ON s.sales_person_key = f.sales_person_key
  WHERE f.sales_person_key <> -1
  GROUP BY s.business_entity_id
  HAVING SUM(f.target_penjualan) IS NOT NULL
  ORDER BY pencapaian_pct DESC;
  ```
* **Bukti Eksekusi:**

![Bukti Uji Pertanyaan Bisnis 3](<Bukti Gamber/uji_pertanyaan_bisnis 3.png>)

*Gambar 2.3: Hasil baseline Q3 (17 salesperson; nilai numerik identik pasca-CR-02, dengan tambahan kolom `nama_manager`).*

* **Temuan Analitik:**
  * **Top 3 Pencapaian Kumulatif:** **Pamela O Ansman-Wolfe (89,38%)**, **David R Campbell (89,14%)**, dan **Linda C Mitchell (85,56%** dengan kuota terbesar \$11.786.000).
  * **Paling Konsisten Mencapai Target Kuartalan:** **David R Campbell** dan **Linda C Mitchell** (masing-masing **5 dari 12 kuartal** tercapai), diikuti **Stephen Y Jiang** (4 kuartal).
  * **Peringkat Terbawah:** **Rachel B Valdez (73,90%)** dan **Lynn N Tsoflias (70,80%)**, keduanya 0 dari 4 kuartal tercapai.

---

### 2.4. Pertanyaan Bisnis 4 (Q4): Volume Unit Terjual vs Realisasi Finansial & Bauran Kategori Produk

* **Rumusan:** *"Apakah salesperson dengan unit terjual terbanyak selalu menghasilkan realisasi tertinggi, berapa rata-rata realisasi per unit untuk tiap salesperson, serta kategori produk apa yang paling berkontribusi terhadap realisasi mereka?"*
* **Kueri SQL (Bagian 4A — Perbandingan Unit vs Realisasi per Salesperson; Bagian 4B di `sql/uji_pertanyaan_bisnis.sql` menambahkan rincian per `p.kategori` dari `dim_produk`):**
  ```sql
  WITH base AS (
      SELECT t.tahun, w.nama_wilayah,
             s.business_entity_id, MAX(s.nama_lengkap) AS nama_lengkap,
             SUM(f.jumlah_terjual)                     AS unit_terjual,
             SUM(f.realisasi_penjualan)                AS realisasi
      FROM fact_kinerja_sales_v2 f
      JOIN dim_tanggal t      ON t.tanggal_key      = f.tanggal_kuartal_key
      JOIN dim_wilayah w      ON w.wilayah_key      = f.wilayah_key
      JOIN dim_sales_person s ON s.sales_person_key = f.sales_person_key
      WHERE f.sales_person_key <> -1
        AND f.produk_key > 0
      GROUP BY t.tahun, w.nama_wilayah, s.business_entity_id
  ),
  urut AS (
      SELECT base.*,
             ROW_NUMBER() OVER (PARTITION BY tahun, nama_wilayah ORDER BY unit_terjual DESC) AS n_unit,
             ROW_NUMBER() OVER (PARTITION BY tahun, nama_wilayah ORDER BY realisasi DESC)    AS n_real
      FROM base
  )
  SELECT nama_lengkap,
         SUM(unit_terjual)                                                    AS unit_terjual,
         SUM(realisasi)                                                       AS realisasi,
         ROUND(SUM(realisasi) / NULLIF(SUM(unit_terjual), 0), 2)              AS realisasi_per_unit,
         COUNT(*)                                                             AS jumlah_periode,
         SUM(n_unit = 1)                                                      AS periode_unit_terbanyak,
         SUM(n_real = 1)                                                      AS periode_realisasi_tertinggi,
         SUM(n_unit = 1 AND n_real = 1)                                       AS periode_keduanya,
         CASE WHEN SUM(n_unit = 1) = 0 THEN '-'
              WHEN SUM(n_unit = 1 AND n_real = 1) = SUM(n_unit = 1) THEN 'SELALU SAMA'
              ELSE 'TIDAK SELALU' END                                         AS unit_terbanyak_juga_realisasi_tertinggi
  FROM urut
  GROUP BY business_entity_id, nama_lengkap
  ORDER BY unit_terjual DESC;
  ```
* **Bukti Eksekusi:**

![Bukti Uji Pertanyaan Bisnis 4](<Bukti Gamber/uji_pertanyaan_bisnis 4.png>)

*Gambar 2.4: Hasil pengujian Q4 hubungan unit terjual terbanyak vs realisasi finansial tertinggi (17 baris × 9 kolom).*

* **Temuan Analitik:**
  * **Hipotesis:** **TIDAK SELALU.** Terbukti **Shu K Ito** (1 periode unggul unit, 0 periode unggul realisasi) dan **Pamela O Ansman-Wolfe** (2 periode unggul unit, hanya 1 periode unggul realisasi) berstatus `TIDAK SELALU`.
  * **Rata-rata Realisasi per Unit:** Tertinggi pada **David R Campbell (\$456,43/unit)** dan **Pamela O Ansman-Wolfe (\$451,78/unit)** karena bauran produknya lebih terkonsentrasi pada kategori **Bikes** bernilai tinggi, sedangkan terendah pada **Syed E Abbas (\$209,12/unit)** dan **Rachel B Valdez (\$259,78/unit)**.
  * **Kontribusi Kategori Produk (Q4B di `sql/uji_pertanyaan_bisnis.sql`):** Drill-down ke `dim_produk.kategori` menunjukkan mayoritas realisasi berasal dari kategori **Bikes**, diikuti **Components**, **Clothing**, dan **Accessories**.

---

### 2.5. Pertanyaan Bisnis 5 (Q5): Hubungan Kelompok Tingkat Komisi dengan Pencapaian Target

* **Rumusan:** *"Kelompok salesperson dengan tingkat komisi mana yang paling sering mencapai target dan memiliki rata-rata selisih terbaik?"*
* **Kueri SQL (Diperbarui CR-02 — Tanpa `dim_kategori_kinerja`):**
  ```sql
  WITH dasar_kuartal AS (
      SELECT s.business_entity_id,
             s.komisi_pct,
             s.bonus,
             t.tahun,
             f.selisih_realisasi_target,
             CASE WHEN f.selisih_realisasi_target >= 0 THEN 1 ELSE 0 END AS is_tercapai
      FROM fact_kinerja_sales_v2 f
      JOIN dim_sales_person s ON s.sales_person_key = f.sales_person_key
      JOIN dim_tanggal t      ON t.tanggal_key      = f.tanggal_kuartal_key
      WHERE f.produk_key = -2
        AND f.target_penjualan IS NOT NULL
        AND f.sales_person_key <> -1
  ),
  rekap_komisi AS (
      SELECT komisi_pct,
             COUNT(DISTINCT business_entity_id)            AS jml_salesperson,
             CONCAT(MIN(tahun), ' - ', MAX(tahun))         AS periode_tahun,
             COUNT(*)                                      AS jml_kuartal_bertarget,
             SUM(is_tercapai)                              AS jml_kuartal_tercapai,
             COUNT(*) - SUM(is_tercapai)                   AS jml_kuartal_belum_tercapai,
             ROUND(100.0 * SUM(is_tercapai) / COUNT(*), 2) AS persen_tercapai,
             ROUND(AVG(selisih_realisasi_target), 2)       AS rata_rata_selisih,
             ROUND(AVG(bonus), 2)                          AS rata_rata_bonus
      FROM dasar_kuartal
      GROUP BY komisi_pct
  )
  SELECT CONCAT(ROUND(komisi_pct * 100, 2), '%') AS `Tingkat Komisi`,
         jml_salesperson                         AS `Jumlah Salesperson`,
         periode_tahun                           AS `Periode Tahun`,
         jml_kuartal_bertarget                   AS `Total Kuartal Bertarget`,
         jml_kuartal_tercapai                    AS `Kuartal Tercapai`,
         jml_kuartal_belum_tercapai              AS `Kuartal Belum Tercapai`,
         persen_tercapai                         AS `% Kuartal Tercapai`,
         rata_rata_selisih                       AS `Rata-rata Selisih per Kuartal`,
         rata_rata_bonus                         AS `Rata-rata Bonus`
  FROM rekap_komisi
  ORDER BY persen_tercapai DESC, rata_rata_selisih DESC;
  ```
* **Bukti Eksekusi:**

![Bukti Uji Pertanyaan Bisnis 5](<Bukti Gamber/uji_pertanyaan_bisnis 5.png>)

*Gambar 2.5: Distribusi frekuensi pencapaian target, rata-rata selisih, dan rata-rata bonus per kelompok tingkat komisi (8 baris × 9 kolom).*

* **Temuan Analitik:**
  * **Komisi 0,00% (3 Manajer Penjualan):** Rasio keberhasilan tertinggi **33,33%** (8 dari 24 kuartal tercapai) dengan rata-rata defisit paling kecil (-\$17.935,11/kuartal).
  * **Staf Lapangan Terbaik:** Kelompok **Komisi 1,50%** (**27,78%**, 10/36 kuartal), **1,20%** (**25,00%**, 6/24 kuartal), dan **1,00%** (**20,83%**, 10/48 kuartal).
  * **Komisi Tinggi (1,60%–2,00%):** Justru mencatat rasio terendah (0,00%–14,29%) dengan defisit terdalam pada komisi **2,00%** (-\$306.305,68/kuartal).
  * **Kesimpulan Bisnis:** Besaran tingkat komisi tidak berkorelasi linier positif dengan konsistensi pencapaian kuota; kelompok komisi moderat (1,0%–1,5%) jauh lebih konsisten.

---

## 3. Kesimpulan & Rekomendasi

1. **Keberhasilan Rekonsiliasi:** Total target kuota (\$95.714.000,00), unit terjual (214.516 unit), dan realisasi penjualan (\$80.487.704,18; presisi 8 desimal `80.487.704,17918800`, selisih `0,00000000`) cocok 100% dengan OLTP AdventureWorks. Seluruh 4 dimensi murni OLTP terisi lengkap tanpa dimensi turunan.
2. **Kesiapan Menuju OLAP Pekan 13:** Seluruh kueri SQL Q1–Q5 menjadi *ground truth* resmi untuk memverifikasi akurasi `olap/schema.xml` dan `olap/query.mdx`.
