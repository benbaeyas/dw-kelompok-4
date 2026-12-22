# Desain OLAP Cube: Kinerja Sales vs Target (Final 4 Dimensi)
**Proyek:** Data Warehouse Evaluasi Kinerja Penjualan dan Pencapaian Target  
**Kelompok:** Kelompok 4  
**Tabel Fakta Sumber:** `fact_kinerja_sales_v2`  
**Basis Data Target:** `adn_kl4-v2` (`dw_kelompok_4`)  
**Implementasi XML:** [olap/schema.xml](../olap/schema.xml) | **Kueri MDX:** [olap/query.mdx](../olap/query.mdx)  
**Dokumentasi Terkait:** [mapping.md](mapping.md) | [CR-01](perubahan/CR-01.md) | [CR-02](perubahan/CR-02.md)

---

## 1. Tabel Desain Cube Utama

| Elemen | Desain untuk Kinerja Sales vs Target | Asal di DW | Keterangan / Formula |
|---|---|---|---|
| **Nama Cube** | `Kinerja Sales vs Target` | `fact_kinerja_sales_v2` | Cube analitik evaluasi performa penjualan terhadap target kuota |
| **Dimensi Waktu** *(Shared)* | `Tahun > Kuartal > Bulan > Tanggal` | `dim_tanggal` lewat `<DimensionUsage>` (`tanggal_kuartal_key`) | Didefinisikan 1x di tingkat `<Schema>` (`type="TimeDimension"`); `ordinalColumn="bulan"` agar bulan urut kalender |
| **Dimensi Wilayah** | `Grup Wilayah > Negara > Wilayah` | `dim_wilayah` lewat `wilayah_key` (SCD Tipe 1) | Hierarki kawasan regional geografis penjualan |
| **Dimensi Produk** *(Conformed)* | `Kategori > Subkategori > Produk` *(+ Hierarki `Berdasarkan Model`: `Model > Produk`)* | `dim_produk` lewat `produk_key` (SCD Tipe 1) | Memakai `column="product_id"` & `nameColumn="nama_produk"`, dilengkapi properti `Warna` & `Model` |
| **Dimensi Sales Person** | 1. Utama: `Jabatan > Sales Person`<br>2. `Berdasarkan Manajer`: `Manajer > Sales Person`<br>3. `Berdasarkan Komisi`: `Persentase Komisi > Sales Person` | `dim_sales_person` lewat `sales_person_key` (SCD Tipe 2) | Memakai `column="business_entity_id"` & `nameColumn="nama_lengkap"` agar versi SCD Tipe 2 salesperson yang sama bergabung rapi di cube |
| **Measure 1** | `Realisasi Penjualan` (`sum`) | `realisasi_penjualan` | Total omzet penjualan bersih reseller (`#,##0.00`) |
| **Measure 2** | `Target Penjualan` (`sum`) | `target_penjualan` | Total kuota target kuartalan dari baris `produk_key = -2` (`#,##0.00`) |
| **Measure 3** | `Selisih Realisasi` (`sum`) | `selisih_realisasi_target` | Akumulasi selisih (`Realisasi − Target`) kuartal bertarget (`#,##0.00`) |
| **Measure 4** | `Jumlah Unit Terjual` (`sum`) | `jumlah_terjual` | Total kuantitas unit barang fisik terjual (`#,##0`) |
| **Measure 5** | `Jumlah Baris` (`count`) | `tanggal_kuartal_key` | Menghitung frekuensi baris (dipakai bersama sentinel `-2` untuk menghitung jumlah kuartal bertarget) |
| **Calculated Member 1** | `Realisasi Bertarget` | Dihitung di cube | `[Measures].[Target Penjualan] + [Measures].[Selisih Realisasi]` |
| **Calculated Member 2** | `Persentase Pencapaian` | Dihitung di cube (CR-01) | `IIf(IsEmpty([Measures].[Target Penjualan]) OR [Measures].[Target Penjualan] = 0, NULL, ([Measures].[Target Penjualan] + [Measures].[Selisih Realisasi]) / [Measures].[Target Penjualan])` |
| **Calculated Member 3** | `Realisasi Rata-rata per Unit` | Dihitung di cube | `IIf(IsEmpty([Measures].[Jumlah Unit Terjual]) OR [Measures].[Jumlah Unit Terjual] = 0, NULL, [Measures].[Realisasi Penjualan] / [Measures].[Jumlah Unit Terjual])` |

*(Catatan CR-02: Dimensi `Kategori Kinerja` tidak dipakai di cube; status kuartal tercapai dihitung langsung pada query MDX Q3 & Q5 dari baris target `produk_key = -2` dengan syarat `Target Penjualan > 0 AND Selisih Realisasi >= 0`).*

---

## 2. Rincian Hierarki, Level, & Keputusan Desain Schema Mondrian

| Nama Dimensi | Tipe SCD | Nama Hierarki | Level (Urutan Drill-Down) | Kolom Sumber (`column` / `nameColumn`) | `uniqueMembers` |
|---|---|---|---|---|---|
| **Waktu** *(Shared)* | Tipe 0 | *(Default)* | 1. `Tahun` (`TimeYears`)<br>2. `Kuartal` (`TimeQuarters`, `CONCAT('Q', kuartal)`)<br>3. `Bulan` (`TimeMonths`, `ordinalColumn="bulan"`)<br>4. `Tanggal` (`TimeDays`) | `tahun`<br>`kuartal`<br>`bulan` / `nama_bulan`<br>`tanggal_dalam_bulan` | `true`<br>`false`<br>`false`<br>`false` |
| **Wilayah** | Tipe 1 | *(Default)* | 1. `Grup Wilayah`<br>2. `Negara`<br>3. `Wilayah` | `grup_wilayah`<br>`nama_negara`<br>`nama_wilayah` | `true`<br>`true`<br>`true` |
| **Produk** | Tipe 1 | *(Default)* | 1. `Kategori`<br>2. `Subkategori`<br>3. `Produk` | `kategori`<br>`sub_kategori`<br>`product_id` / `nama_produk` | `true`<br>`true`<br>`true` |
| **Produk** | Tipe 1 | `Berdasarkan Model` | 1. `Model`<br>2. `Produk` | `model`<br>`product_id` / `nama_produk` | `true`<br>`false` |
| **Sales Person** | Tipe 2 | *(Default)* | 1. `Jabatan`<br>2. `Sales Person` | `jabatan`<br>`business_entity_id` / `nama_lengkap` | `true`<br>`false` |
| **Sales Person** | Tipe 2 | `Berdasarkan Manajer` | 1. `Manajer`<br>2. `Sales Person` | `nama_manager`<br>`business_entity_id` / `nama_lengkap` | `true`<br>`false` |
| **Sales Person** | Tipe 2 | `Berdasarkan Komisi` | 1. `Persentase Komisi`<br>2. `Sales Person` | `komisi_pct`<br>`business_entity_id` / `nama_lengkap` | `true`<br>`false` |

---

## 3. Pemetaan Cube terhadap 5 Pertanyaan Bisnis (Q1–Q5)

| No | Pertanyaan Bisnis | Dimensi & Level Cube | Measure & Calculated Member | Operasi OLAP Utama |
|:-:|:---|:---|:---|:---|
| **Q1** | Perkembangan pencapaian target per kuartal (keseluruhan & per grup wilayah) | `Waktu` (`Kuartal`), `Wilayah` (`Semua Wilayah`, `Grup Wilayah`) | `Realisasi Penjualan`, `Target Penjualan`, `Selisih Realisasi`, `Persentase Pencapaian` | **CrossJoin** Kuartal × Grup Wilayah, **Drill-down** Tahun → Kuartal |
| **Q2** | Wilayah paling melampaui & tertinggal per tahun + kinerja tiap salesperson | `Waktu` (`Tahun`), `Wilayah` (`Wilayah`), `Sales Person` (`Sales Person`) | `Realisasi Penjualan`, `Target Penjualan`, `Selisih Realisasi`, `Persentase Pencapaian` (+ agregat wilayah) | **Slice** per Tahun, **Order** (`BDESC`), **Drill-down** Wilayah → Sales Person |
| **Q3** | Salesperson % pencapaian tertinggi, di bawah target, & jumlah kuartal tercapai | `Sales Person` (`Sales Person`), `Waktu` (`Kuartal`), `Produk` (`-2`) | `Realisasi Penjualan`, `Target Penjualan`, `Selisih Realisasi`, `Persentase Pencapaian`, `Kuartal Bertarget`, `Kuartal Tercapai` | **Filter** baris `-2` dengan `Target > 0 AND Selisih >= 0`, **Order** (`BDESC`) |
| **Q4** | Unit terjual terbanyak vs realisasi tertinggi, rata-rata per unit, & bauran produk | `Sales Person` (`Sales Person`), `Produk` (`Kategori > Subkategori > Produk`) | `Jumlah Unit Terjual`, `Realisasi Penjualan`, `Realisasi Rata-rata per Unit` | **Order** Unit Terjual, **Drill-down** ke Kategori/Subkategori Produk |
| **Q5** | Kelompok komisi paling sering mencapai target & rata-rata selisih terbaik | `Sales Person.Berdasarkan Komisi` (`Persentase Komisi`), `Waktu` (`Kuartal`), `Produk` (`-2`) | `Kuartal Bertarget`, `Kuartal Tercapai`, `Persen Tercapai`, `Rata-rata Selisih per Kuartal` | **CrossJoin** Kuartal × Anggota Komisi, **Filter** `Selisih >= 0`, **Order** (`BDESC`) |

---

## 4. Cetak Biru Skema Mondrian (`olap/schema.xml`)
Implementasi XML lengkap yang telah diuji strukturnya berada pada [olap/schema.xml](../olap/schema.xml) dan kueri pengujian MDX berada pada [olap/query.mdx](../olap/query.mdx).
