# PROSES BISNIS & PERTANYAAN BISNIS

## Pemilihan Proses Bisnis
Kelompok 4 secara definitif memilih proses bisnis: **Kinerja Sales vs Target**. Pemilihan ini didasarkan pada urgensi strategis manajemen Adventure Works yang memerlukan visibilitas langsung terhadap efektivitas tim penjualan. Berbeda dari proses penjualan transaksional biasa yang hanya mencatat apa yang terjual, proses ini mengevaluasi kesenjangan (*gap*) antara ekspektasi manajemen (kuota target kuartalan) dengan pencapaian aktual di lapangan beserta rincian produk yang menopangnya.

---

## Perumusan Pertanyaan Bisnis
Mengikuti prinsip Kimball Lifecycle, perancangan data warehouse didorong oleh kebutuhan analitik bisnis yang terukur. Tim merumuskan **5 pertanyaan bisnis utama** yang harus dijawab oleh OLAP cube dan dashboard web di atas skema bintang **4 dimensi murni dari sumber OLTP + standar kalender** (`dim_tanggal`, `dim_wilayah`, `dim_sales_person`, dan `dim_produk` — tanpa tabel dimensi buatan `dim_kategori_kinerja`):

### Perumusan Pertanyaan Bisnis (Final — Selaras 4 Dimensi, CR-01 & CR-02)

| No | Rumusan Pertanyaan Bisnis | Fakta (Ukuran) Terkait | Dimensi Terkait |
|:--:|:---|:---|:---|
| 1 | Bagaimana perkembangan pencapaian target penjualan dari kuartal ke kuartal, baik secara keseluruhan maupun di setiap wilayah? | `realisasi_penjualan`, `target_penjualan`, `selisih_realisasi_target`, `Persentase Pencapaian` | **Tanggal** (`tahun`, `kuartal`), **Wilayah** (`grup_wilayah`) |
| 2 | Wilayah mana yang paling melampaui target dan wilayah mana yang paling tertinggal dari target pada setiap tahun, serta bagaimana kinerja tiap salesperson di dalamnya? | `realisasi_penjualan`, `target_penjualan`, `selisih_realisasi_target`, `Persentase Pencapaian` | **Wilayah** (`grup_wilayah`, `nama_negara`, `nama_wilayah`), **Sales Person**, **Tanggal** (`tahun`) |
| 3 | Siapa salesperson dengan persentase pencapaian tertinggi, siapa yang berada di bawah target dan seberapa jauh, serta berapa kuartal masing-masing berhasil mencapai target? | `realisasi_penjualan`, `target_penjualan`, `selisih_realisasi_target`, `Persentase Pencapaian`, *Kuartal Tercapai* (dihitung dinamis dari `target > 0` & `selisih >= 0` pada baris `produk_key = -2`) | **Sales Person** (`nama_lengkap`, `jabatan`, `nama_manager`), **Tanggal** (`tahun`, `kuartal`), **Produk** (sentinel `-2` untuk baris target) |
| 4 | Apakah salesperson dengan unit terjual terbanyak selalu menghasilkan realisasi tertinggi, dan berapa rata-rata realisasi per unit untuk tiap salesperson (serta bauran produknya)? | `jumlah_terjual`, `realisasi_penjualan`, `Realisasi Rata-rata per Unit` | **Sales Person**, **Produk** (`kategori`, `sub_kategori`, `model`, `nama_produk`), **Wilayah**, **Tanggal** (`tahun`, `kuartal`) |
| 5 | Kelompok salesperson dengan tingkat komisi mana yang paling sering mencapai target dan memiliki rata-rata selisih terbaik? | `target_penjualan`, `selisih_realisasi_target`, *% Kuartal Tercapai*, *Rata-rata Selisih per Kuartal* | **Sales Person** (`komisi_pct`, `bonus`), **Tanggal** (`tahun`, `kuartal`), **Produk** (sentinel `-2` untuk baris target) |

### Riwayat Perumusan Awal (Versi 1 — Sebelum Penambahan `dim_produk` & Penyederhanaan 4 Dimensi)

| No | Rumusan Pertanyaan Bisnis | Fakta Terkait | Dimensi Terkait |
|:--:|:---|:---|:---|
| 1 | Bagaimana tren pencapaian target penjualan dari kuartal ke kuartal, secara keseluruhan dan per wilayah? | Realisasi, target | Tanggal, Wilayah |
| 2 | Wilayah mana yang kinerjanya paling baik atau paling tertinggal terhadap target, dan bagaimana kinerja tiap sales person di dalamnya? | Realisasi, target, selisih | Wilayah (grup, negara), Sales Person, Tanggal |
| 3 | Siapa sales person dengan persentase pencapaian tertinggi, siapa yang di bawah target dan seberapa jauh, serta berapa kuartal mereka mencapai target? | Realisasi, target, selisih | Sales Person, Tanggal, Wilayah |
| 4 | Apakah sales person dengan pesanan terbanyak selalu menghasilkan realisasi tertinggi, dan berapa nilai rata-rata per pesanannya? | Jumlah pesanan, realisasi | Sales Person, Wilayah, Tanggal |
| 5 | Apakah semakin tinggi komisi (%) sales person berhubungan dengan target dan realisasinya? | Realisasi, target | Sales Person (atribut komisi), Tanggal |

---

## Spesifikasi Parameter Dashboard & Nilai Awal
Agar dashboard analitik bersifat dinamis dan interaktif bagi manajemen, pertanyaan bisnis dilengkapi dengan parameter pengguna dan nilai awal (*default*):

| No | Pertanyaan Terkait | Parameter yang Dapat Diatur Pengguna | Nilai Awal (Default) |
|:--:|:---|:---|:---|
| 1 | Pertanyaan 1 (Tren Pencapaian per Kuartal) | Rentang periode (`tahun` atau `kuartal`); tampilan keseluruhan atau per `grup_wilayah`; saring/sembunyikan wilayah “Tidak diketahui” (`-1`). | Seluruh kuartal bertarget (2011 Q2 s.d. 2014 Q1); tampilan keseluruhan; 2014 Q2 ditampilkan sebagai realisasi murni tanpa target. |
| 2 | Pertanyaan 2 (Wilayah Terbaik dan Tertinggal) | Filter `tahun`; tingkat rincian (`grup_wilayah`, `nama_negara`, `nama_wilayah`, `sales_person`); saring/sembunyikan wilayah “Tidak diketahui” (`-1`). | Seluruh tahun bertarget; tingkat wilayah; wilayah “Tidak diketahui” disaring dari peringkat wilayah operasional. |
| 3 | Pertanyaan 3 (Pencapaian Salesperson) | Jumlah peringkat (Top N / seluruh 17 salesperson); filter `tahun` atau `kuartal`; ambang batas pencapaian target (%); penanda pencilan (*outlier*). | Seluruh 17 salesperson; agregat kuartal bertarget (2011 Q2 s.d. 2014 Q1) dan opsi per kuartal; ambang 100% tercapai. |
| 4 | Pertanyaan 4 (Unit Terjual vs Realisasi) | Jumlah peringkat (Top N / seluruh salesperson); filter `tahun`, `wilayah`, dan **`kategori` produk**. | Seluruh periode; seluruh wilayah; seluruh kategori produk (baris produk riil, `produk_key > 0`). |
| 5 | Pertanyaan 5 (Kelompok Komisi) | Rentang periode bertarget; status ketercapaian dinamis (`Tercapai` bila `selisih >= 0` vs `Belum Tercapai` bila `selisih < 0`); urutan peringkat (% kuartal tercapai atau rata-rata selisih). | Seluruh kuartal bertarget (2011 Q2 s.d. 2014 Q1); diurutkan menurut % kuartal tercapai tertinggi. |

---

## Definisi Operasional Metrik & Aturan Agregasi
Untuk menjamin kesamaan angka antara SQL, OLAP Cube (Mondrian), dan Dashboard Web, seluruh metrik didefinisikan secara tegas:

* **Realisasi Penjualan (`realisasi_penjualan`):** `SUM(OrderQty × UnitPrice × (1 − UnitPriceDiscount))` (setara `LineTotal`) dari rincian pesanan *reseller* ber-salesperson (`OnlineOrderFlag = 0 AND SalesPersonID IS NOT NULL`), dikelompokkan per `sales person × kuartal × produk` (dengan `wilayah_key` menunjuk wilayah tugas sales person pada kuartal terkait).
* **Target Penjualan (`target_penjualan`):** `SalesQuota` dari `sales_salespersonquotahistory` sesuai kuartal tanggal penetapan. Sesuai **CR-01**, target disimpan **satu kali** per `sales person × kuartal` pada baris khusus `produk_key = -2` (*Tanpa Produk / Baris Target*), sedangkan pada baris produk riil bernilai `NULL` agar tidak terjadi penggandaan (*double counting*).
* **Selisih Realisasi–Target (`selisih_realisasi_target`):** Total realisasi salesperson pada kuartal tersebut dikurangi `target_penjualan`, disimpan pada baris `produk_key = -2`. Bernilai `NULL` pada baris produk riil dan pada kuartal tanpa target (2014 Q2).
* **Jumlah Unit Terjual (`jumlah_terjual`):** `SUM(OrderQty)` pada baris produk riil (`produk_key > 0`). Bernilai `0` pada baris target (`produk_key = -2`).
* **Realisasi Rata-rata per Unit (`Realisasi Rata-rata per Unit`):** `SUM(realisasi_penjualan) ÷ NULLIF(SUM(jumlah_terjual), 0)`. Dihitung sebagai *Calculated Member* di OLAP Cube dan API Dashboard.
* **Persentase Pencapaian (`Persentase Pencapaian`):** Dihitung memakai formula **CR-01**:
  $$\text{Persentase Pencapaian} = \frac{\sum(\text{target\_penjualan}) + \sum(\text{selisih\_realisasi\_target})}{\sum(\text{target\_penjualan})} \times 100\%$$
  Rumus ini memastikan kuartal tanpa target (2014 Q2, yang memiliki realisasi tetapi `target` dan `selisih` bernilai `NULL`) **otomatis tidak ikut mendongkrak** persentase pencapaian pada agregasi lintas tahun maupun total keseluruhan.
* **Status Pencapaian Target (Dihitung Dinamis, Tanpa Dimensi Terpisah — CR-02):**
  Status kinerja per `salesperson × kuartal` dihitung langsung dari ukuran fakta pada lapisan query SQL/MDX/API (tidak memakai tabel dimensi buatan `dim_kategori_kinerja`):
  * **Tercapai:** `target_penjualan > 0` dan `selisih_realisasi_target >= 0` (pencapaian ≥ 100%)
  * **Belum Tercapai:** `target_penjualan > 0` dan `selisih_realisasi_target < 0` (pencapaian < 100%)
  * **Tanpa Target:** `realisasi_penjualan > 0` dan `target_penjualan IS NULL` (contoh: 2014 Q2)
  * **Target Tanpa Realisasi:** `target_penjualan > 0` dan realisasi kuartal = `0`
* **Jumlah Kuartal Tercapai:** `COUNT(DISTINCT tanggal_kuartal_key)` pada baris target (`produk_key = -2`) yang memenuhi `target_penjualan > 0 AND selisih_realisasi_target >= 0`. Dihitung di level kuartal unik agar tidak berlipat ganda oleh jumlah baris produk.
* **Rata-rata Selisih per Kuartal:** `SUM(selisih_realisasi_target) ÷ NULLIF(COUNT(*), 0)` pada baris target (`produk_key = -2`) berkuota untuk kelompok komisi yang dianalisis.

---

## Verifikasi & Pengujian Kelayakan Pertanyaan terhadap Data Sumber & DW
Kelima pertanyaan bisnis telah diuji langsung terhadap data operasional AdventureWorks (`dump-adventureworks`) dan hasil pemuatan DW `fact_kinerja_sales_v2`:

| No | Pertanyaan Bisnis | Hasil Uji Kelayakan & Temuan Empiris Terverifikasi |
|:--:|:---|:---|
| 1 | Perkembangan pencapaian target per kuartal, keseluruhan dan per wilayah | **DAPAT DIJAWAB.** Tren bertarget mencakup 12 kuartal berturut-turut (2011 Q2 s.d. 2014 Q1), dari capaian awal **12,59%** (2011 Q2) hingga puncak **128,42%** (2012 Q1). Kuartal **2014 Q2** disajikan sebagai transaksi realisasi murni tanpa target (`target = NULL`). |
| 2 | Wilayah terbaik dan tertinggal per tahun, serta kinerja salesperson di dalamnya | **DAPAT DIJAWAB.** Pada data terisi DW, terdapat **1.225 dari 16.888 baris fakta** dengan `wilayah_key = -1` (*Tidak diketahui*, milik 3 manajer korporat tanpa teritori tunggal: ID 274, 285, 287). Pada wilayah operasional resmi yang dilaporkan, **Northwest** memimpin di 2011 (71,06%) dan 2012 (**106,03%**), sedangkan pada 2011 wilayah tertinggal antara lain **Central** (57,45%) dan **Southwest** (59,39%). |
| 3 | Salesperson dengan persentase pencapaian tertinggi, yang di bawah target, dan jumlah kuartal tercapai | **DAPAT DIJAWAB.** Secara kumulatif seluruh periode bertarget, 3 besar persentase pencapaian tertinggi adalah **Pamela O Ansman-Wolfe (89,38%)**, **David R Campbell (89,14%; 5/12 kuartal tercapai)**, dan **Linda C Mitchell (85,56%; 5/12 kuartal tercapai)**. Pada evaluasi satu kuartal tertentu, manajer berkuota kecil muncul sebagai pencilan (*outlier*), misalnya ID 287 pada 2014 Q1 dan ID 285 pada 2013 Q4 (521%). |
| 4 | Unit terjual vs realisasi, dan rata-rata realisasi per unit | **DAPAT DIJAWAB.** Jawabannya **TIDAK SELALU**: dari 17 salesperson, **2 orang** (`Shu K Ito` dan `Pamela O Ansman-Wolfe`) pernah memimpin volume unit terbanyak di suatu periode tahun-wilayah tetapi kalah pada total realisasi omzet. Rata-rata realisasi per unit tertinggi dicapai **David R Campbell (\$456,43/unit)** dan **Pamela O Ansman-Wolfe (\$451,78/unit)** karena bauran produk didominasi lini bernilai tinggi (*Bikes*), sedangkan volume unit tertinggi dipegang **Linda C Mitchell (27.229 unit; \$380,73/unit)** dan **Jillian Carson (27.051 unit; \$372,10/unit)**. |
| 5 | Kelompok komisi yang paling sering mencapai target dan rata-rata selisih terbaik | **DAPAT DIJAWAB.** Kelompok komisi **0,00%** (3 manajer non-komisi) mencatat frekuensi tercapai **33,33%** (8 dari 24 kuartal; rata-rata selisih **-\$17.935,11**). Di antara *sales representative* lapangan, kelompok **komisi 1,50%** paling sering mencapai target (**27,78%**; 10 dari 36 kuartal), disusul **1,20%** (**25,00%**) dan **1,00%** (**20,83%**), sedangkan kelompok komisi tinggi (**1,60%–2,00%**) justru lebih rendah (**0,00%–14,29%**). *(Catatan: nilai `komisi_pct` dan `bonus` di OLTP hanya kondisi terkini, sehingga analisis komisi bersifat estimasi).* |
