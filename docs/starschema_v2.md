# PERANCANGAN STAR SCHEMA VERSI 2 (FINAL — 4 DIMENSI)

## 1. Latar Belakang & Alasan Evolusi Skema
Pada iterasi awal (Versi 1), tabel fakta dirancang dengan granularitas agregat kuartalan murni per staf penjualan tanpa memperhitungkan rincian produk. Berdasarkan evaluasi *Steering Review* bersama Project Sponsor, kebutuhan analitik bisnis Q1–Q5, serta penyelarasan *Change Request* (**CR-01** dan **CR-02**), skema bintang disempurnakan menjadi **Star Schema Versi 2 Final** (`fact_kinerja_sales_v2`) dengan poin pembaruan utama sebagai berikut:
1. **Penambahan Dimensi Produk (`dim_produk` — *Conformed Dimension*):** Memungkinkan manajemen membedah bauran lini produk (`kategori`, `sub_kategori`, `model`, `warna`, `standard_cost`, `list_price`), volume unit terjual, dan rata-rata realisasi per unit di balik pencapaian target tiap salesperson (Q4).
2. **Penghapusan Dimensi Buatan `dim_kategori_kinerja` (CR-02):** Seluruh 4 dimensi pada Star Schema final dijamin 100% bersumber dari entitas master OLTP dan standar kalender sponsor — tanpa dimensi buatan hasil klasifikasi dua measure. Status *Tercapai / Belum Tercapai* dihitung dinamis pada SQL, MDX, dan Dashboard.
3. **Pengayaan Atribut Murni OLTP Tanpa *Over-Splitting* (CR-02):** Menambahkan atribut `gender`, `manager_id`, dan `nama_manager` pada `dim_sales_person` (dari `humanresources_employee` + `person_person`) serta `model`, `warna`, dan `standard_cost` pada `dim_produk` (dari `production_product` + `production_productmodel`), tanpa membuat tabel dimensi baru yang memecah grain.
4. **Penyelarasan Dimensi Tanggal Standar Enterprise (`dim_tanggal` v1.0):** Mengadopsi skrip standar sponsor (`sql/dim_tanggal_mysql.sql`, 2.192 baris, format key `YYYYMMDD`, baris `-1` = Tidak diketahui) dan menguncinya melalui *Foreign Key* `fk_fkjs_tanggal` serta `Database Lookup` di ETL.
5. **Penanganan Multi-Granularitas Target (CR-01):** Target kuota ditetapkan per sales person per kuartal tanpa rincian produk, sehingga target hanya dicatat **1 kali** per `(sales person, kuartal)` pada baris *surrogate key* khusus produk `produk_key = -2` (*Tanpa Produk / Baris Target*) demi mencegah penggandaan nilai target (*double counting*). Wilayah penugasan sales person pada kuartal terkait ditautkan melalui `wilayah_key` tanpa memecah baris.
6. **Pergantian Measure `jumlah_pesanan` → `jumlah_terjual`:** Karena satu nota pesanan dapat berisi banyak produk berbeda, ukuran kuantitas pada grain produk menggunakan `jumlah_terjual` (`SUM(OrderQty)`) yang 100% aditif.

---

## 2. Penerapan Metodologi 4 Langkah Kimball (Versi 2 Final)

### Langkah 1: Memilih Proses Bisnis (*Select the Business Process*)
Proses bisnis yang dimodelkan: **Kinerja Sales vs Target (*Sales Performance vs Quota Evaluation*)**, yang memadukan penetapan kuota kuartalan staf penjualan dengan realisasi transaksi pesanan *reseller* (B2B) hingga rincian produknya.

### Langkah 2: Menyatakan Grain (*Declare the Grain*)
> [!IMPORTANT]
> **PERNYATAAN GRAIN VERSI 2 FINAL (SATU KALIMAT):**  
> *"Satu baris per sales person per kuartal per produk (dengan satu baris khusus untuk target kuota per sales person per kuartal)."*

### Langkah 3: Mengidentifikasi Dimensi (*Identify the Dimensions*)
Model dimensional Versi 2 Final didukung oleh **4 tabel dimensi murni** (tanpa dimensi buatan/olahan):
1. **Dimensi Tanggal (`dim_tanggal` — SCD Tipe 0):** Kalender standar sponsor v1.0 via `tanggal_kuartal_key` (format `YYYYMMDD`, baris `-1`).
2. **Dimensi Wilayah (`dim_wilayah` — SCD Tipe 1):** Kawasan regional, negara, dan teritori penugasan (`sales_salesterritory` + `person_countryregion`, baris `-1` untuk manajer tanpa teritori).
3. **Dimensi Produk (`dim_produk` — SCD Tipe 1, *Conformed*):** Katalog barang, kategori, subkategori, model, warna, biaya standar, dan harga katalog (`production_product*`, baris `-1` Unknown & `-2` Baris Target).
4. **Dimensi Sales Person (`dim_sales_person` — SCD Tipe 2):** Profil staf penjualan, manajer atasan, jabatan, komisi, dan bonus (`sales_salesperson` + `person_person` + `humanresources_employee`, baris `-1`).

### Langkah 4: Mengidentifikasi Fakta (*Identify the Facts*)
Ukuran metrik numerik pada tabel fakta `fact_kinerja_sales_v2` terdiri atas **4 measure**:
* **`target_penjualan`** (`DECIMAL(18,8) NULL`): Kuota target kuartalan dari `sales_salespersonquotahistory`. Terisi hanya pada baris `produk_key = -2`; bernilai `NULL` pada baris produk riil dan pada kuartal tanpa target (2014 Q2).
* **`realisasi_penjualan`** (`DECIMAL(18,8) NOT NULL`): Akumulasi nilai bersih (`OrderQty × UnitPrice × (1 − UnitPriceDiscount)`, setara `LineTotal`) pesanan *reseller*. Bernilai `0` pada baris target `produk_key = -2`.
* **`selisih_realisasi_target`** (`DECIMAL(18,8) NULL`): Total realisasi kuartal salesperson dikurangi `target_penjualan`, tersimpan pada baris `produk_key = -2`. Bernilai `NULL` pada baris produk riil dan pada kuartal tanpa target.
* **`jumlah_terjual`** (`INT NOT NULL`): Akumulasi kuantitas unit barang terjual (`SUM(OrderQty)`). Bernilai `0` pada baris target `produk_key = -2`.

---

## 3. Diagram Arsitektur Star Schema Versi 2 Final
Struktur arsitektur relasional Star Schema Versi 2 Final menempatkan tabel fakta `fact_kinerja_sales_v2` di pusat yang terhubung langsung ke **4 dimensi** melalui *Foreign Key*:

![Diagram Arsitektur Star Schema Versi 2 Final](<Bukti Gamber/starschema_v2.png>)

*Gambar: Diagram Arsitektur Star Schema Versi 2 Final (`fact_kinerja_sales_v2` — 4 Dimensi)*

---

## 4. Perbandingan Evolusi Arsitektur: Versi 1 vs Versi 2 Final

| Aspek Rancangan | Star Schema Versi 1 (`fact_kinerja_sales`) | Star Schema Versi 2 Final (`fact_kinerja_sales_v2`) | Justifikasi Perubahan |
|:---|:---|:---|:---|
| **Grain Fakta** | Satu baris per sales person per kuartal | **Satu baris per sales person per kuartal per produk** (dengan 1 baris khusus target kuota per sales person per kuartal di `produk_key = -2`) | Mengakomodasi analisis unit terjual, rata-rata per unit (Q4), dan bauran produk. |
| **Jumlah Dimensi** | 3 Dimensi (`dim_tanggal`, `dim_sales_person`, `dim_wilayah`) | **4 Dimensi Murni OLTP** (`+ dim_produk`; tanpa `dim_kategori_kinerja`) | Memenuhi *conformed dimension* produk & menghapus dimensi buatan (CR-02). |
| **Dimensi Tanggal** | Dimensi kuartalan khusus (`sk_tanggal_kuartal`) | **`dim_tanggal` Standar Sponsor v1.0** (`tanggal_key` = `YYYYMMDD`, 2.192 baris) | Standarisasi *shared dimension* lintas seluruh tim kelas DW. |
| **Penanganan Target** | 1 target per baris agregat kuartalan | **CR-01:** Target & selisih hanya pada baris `produk_key = -2` (`NULL` di baris produk) | Mencegah penggandaan target (*double counting*) saat di-`SUM` lintas produk. |
| **Ukuran Kuantitas** | `jumlah_pesanan` (non-aditif di level produk) | **`jumlah_terjual`** (`SUM(OrderQty)`, 100% aditif) | Menghindari hitungan nota ganda ketika 1 pesanan memuat >1 produk. |
| **Atribut Organisasi & Produk** | Dasar (`jabatan`, `komisi_pct`, `bonus`) | **Diperkaya murni OLTP:** `+ gender, manager_id, nama_manager` & `+ model, warna, standard_cost` | Menambah kedalaman analisis hierarki manajer & karakteristik produk tanpa *over-splitting*. |
| **Presisi Finansial** | `DECIMAL(15,2)` | **`DECIMAL(18,8)`** | Menyimpan 8 desimal penuh hasil perkalian `unitprice × (1 − discount)` sehingga rekonsiliasi staging vs fakta tepat `0.00000000`. |

---

## 5. Ringkasan Tabel & Constraint Fisik (`sql/ddl_kelompok-4.sql`)

1. **Composite Primary Key Fakta:**
   ```sql
   PRIMARY KEY (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key)
   ```
2. **4 Foreign Key Fakta:**
   * `fk_fkjs_tanggal` → `dim_tanggal (tanggal_key)`
   * `fk_fkjs_sales_person` → `dim_sales_person (sales_person_key)`
   * `fk_fkjs_wilayah` → `dim_wilayah (wilayah_key)`
   * `fk_fkjs_produk` → `dim_produk (produk_key)`
3. **4 CHECK Constraint Fakta:**
   * `ck_fkjs_jumlah`: `jumlah_terjual >= 0`
   * `ck_fkjs_realisasi`: `realisasi_penjualan >= 0`
   * `ck_fkjs_target`: `target_penjualan IS NULL OR target_penjualan >= 0`
   * `ck_fkjs_selisih`: `target_penjualan IS NOT NULL OR selisih_realisasi_target IS NULL`
4. **Index Fakta:**
   * `ix_fkjs_sales_person (sales_person_key)`
   * `ix_fkjs_wilayah (wilayah_key)`
   * `ix_fkjs_produk (produk_key)`
   *(Kolom `tanggal_kuartal_key` sudah dicakup sebagai kolom terdepan pada Composite Primary Key).*
