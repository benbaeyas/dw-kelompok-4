# Spesifikasi dan Wireframe Dashboard Kinerja Sales vs Target (Final — 5 Pertanyaan Bisnis)

**Proses Bisnis:** Kinerja Sales vs Target (*AdventureWorks Data Warehouse*)  
**Kelompok:** 4 (Empat)  
**Star Schema:** Versi 2 Final (4 Dimensi: `dim_tanggal`, `dim_wilayah`, `dim_sales_person`, `dim_produk` — tanpa `dim_kategori_kinerja`)  
**Gambar Wireframe (Hitam-Putih):** [`WIRAFRAME DASHBOARD.png`](WIRAFRAME%20DASHBOARD.png)  
**Dokumen Terkait:** [Pertanyaan Bisnis](../docs/pertanyaan_bisnis.md) | [Desain Cube](../docs/desain_cube.md) | [Source-to-Target Mapping](../docs/mapping.md)

---

## 1. Prinsip Tata Letak & Navigasi (Mengacu Materi Pertemuan 10 & 14)

Dashboard web dirancang mengikuti urutan baca *top-down* (**Ringkasan KPI di atas → Tren & Perbandingan Wilayah di tengah → Peringkat Salesperson, Produktivitas Unit/Produk, & Efektivitas Komisi di bawah**), serta terhubung melalui bilah navigasi satu klik ke 4 laman:
1. **`1. Dashboard`** — Pemantauan cepat 5 pertanyaan bisnis (**P1–P5**) dengan filter global & *cross-filter* wilayah.
2. **`2. Analysis`** — Narasi temuan terikat API (`data-v` & `data-expect`), catatan data, rekomendasi, dan penjelajah rincian.
3. **`3. Eksplorasi`** — Pertanyaan bisnis lanjutan di luar P1–P5 (Pareto, Waterfall Subkategori, Sebaran Status Kuartalan, Arus Sankey).
4. **`4. OLAP View`** — Tabel pivot interaktif Mondrian + JPivot di Tomcat 9 (`olap/schema.xml`).

---

## 2. Gambar Wireframe Hitam-Putih

![Wireframe Dashboard Kinerja Sales vs Target (Hitam-Putih)](WIRAFRAME%20DASHBOARD.png)

*Gambar: Wireframe Hitam-Putih Laman Utama Dashboard (`index.html`) yang memetakan seluruh 5 Pertanyaan Bisnis (P1–P5).*

---

## 3. Struktur Grid Wireframe (Teks ASCII)

```text
+---------------------------------------------------------------------------------------------------+
| [DW] DW Kelompok 4 — AdventureWorks       [ 1. Dashboard ] [ 2. Analysis ] [ 3. Eksplorasi ] [ 4. OLAP View ] |
+---------------------------------------------------------------------------------------------------+
| Dashboard Kinerja Sales vs Target      Tahun: [ Semua v ]  Wilayah: [ Semua v ]  Kategori: [ Semua v ] |
| [Catatan Parsial / Cross-Filter Wilayah / Catatan Filter Kategori (Target tetap level Salesperson)] |
+-------------------+-------------------+-------------------+-------------------+-------------------+
| Realisasi (P1)    | Target/Kuota (P1) | Selisih (P1)      | Pencapaian % (P3) | Unit & Sales (P4) |
| $XX,XX jt         | $XX,XX jt         | +/-$XX,XX jt      | XX,X%             | XXX.XXX unit      |
| ▲/▼ vs thn lalu   | ▲/▼ vs thn lalu   | Status target     | ▲/▼ poin vs lalu  | 17 sales aktif    |
+-------------------+-------------------+-------------------+-------------------+-------------------+
| [P1] TREN REALISASI VS TARGET PER KUARTAL & GRUP WILAYAH  | [P2] KINERJA WILAYAH VS TARGET/TAHUN |
| Clustered Bar (Realisasi & Target) + Toggle/Line Grup     | Bar Horizontal / Clustered per Wilayah|
| (Sumbu Y mulai dari 0; 2014 Q2 tanpa target ditandai)     | *Klik batang = Cross-Filter Dashboard*|
+-----------------------------------------------------------+---------------------------------------+
| [P3] PERINGKAT PENCAPAIAN & KUARTAL TERCAPAI SALESPERSON  | [P5] EFEKTIVITAS KELOMPOK KOMISI      |
| Tabel / Bar: Nama | Jabatan | Realisasi | Target |        | Combo Bar + Line:                     |
| Selisih | % Pencapaian | Kuartal Tercapai / Bertarget     | Batang = % Kuartal Tercapai           |
| (Tanpa dim_kategori_kinerja; hitung dari Selisih >= 0)    | Garis/Label = Rata-rata Selisih ($)   |
+-----------------------------------------------------------+---------------------------------------+
| [P4] UNIT TERJUAL VS REALISASI & RATA-RATA PER UNIT       | [P4] BAURAN KATEGORI PRODUK           |
| Scatter / Dual-Bar: Unit Terjual vs Realisasi + Tabel     | Bar Chart: Realisasi & Unit per       |
| Rank Unit, Rank Realisasi, Realisasi Rata-rata per Unit   | Kategori (Bikes, Components, dll.)    |
+-----------------------------------------------------------+---------------------------------------+
| Footer: Sumber DW adn_kl4-v2 (4 Dimensi). Baris target (produk_key = -2) dipisah agar tidak ganda.|
+---------------------------------------------------------------------------------------------------+
```

---

## 4. Pemetaan Setiap Visual ke 5 Pertanyaan Bisnis (P1–P5)

| Label | Pertanyaan Bisnis yang Dijawab | Jenis Visual | Sumber Dimensi & Fakta DW | Endpoint API (Rencana Pekan 14) |
|:-:|:---|:---|:---|:---|
| **Global** | Filter semua visual (kecuali chart wilayah yang dipudarkan untuk *cross-filter*) | 3 Dropdown (`Tahun`, `Wilayah`, `Kategori`) | `dim_tanggal`, `dim_wilayah`, `dim_produk` | `q=tahun`, `q=wilayah`, `q=kategori` |
| **KPI 1–3 (P1)** | Ringkasan total Realisasi, Target, & Selisih (dengan pembanding tahun lalu setara) | 3 Kartu KPI + *hover tooltip* presisi | `realisasi_penjualan`, `target_penjualan`, `selisih_realisasi_target` | `q=kpi` |
| **KPI 4 (P3)** | Ringkasan Persentase Pencapaian Target (rumus CR-01) | 1 Kartu KPI | `(Target + Selisih) / Target` | `q=kpi` |
| **KPI 5 (P4)** | Ringkasan Volume Unit Terjual & Jumlah Sales Aktif | 1 Kartu KPI | `jumlah_terjual`, `COUNT(DISTINCT business_entity_id)` | `q=kpi` |
| **Chart 1 (P1)** | Perkembangan pencapaian target per kuartal (keseluruhan & per grup wilayah) | Clustered Bar / Combo Chart (`beginAtZero: true`) | `dim_tanggal` (`tahun`, `kuartal`), `dim_wilayah` (`grup_wilayah`), `realisasi`, `target`, `selisih` | `q=tren` |
| **Chart 2 (P2)** | Wilayah paling melampaui & tertinggal target per tahun (*clickable cross-filter*) | Bar Chart Realisasi vs Target & Selisih per Wilayah | `dim_wilayah` (`grup_wilayah`, `nama_wilayah`), `dim_tanggal` (`tahun`), `realisasi`, `target`, `selisih` | `q=wilayah_kinerja` |
| **Tabel 1 (P3)** | Salesperson pencapaian tertinggi, di bawah target, & jumlah kuartal tercapai | Tabel Peringkat (17 Salesperson) | `dim_sales_person` (`nama_lengkap`, `jabatan`, `nama_manager`), `realisasi`, `target`, `selisih`, `% Pencapaian`, `kuartal_tercapai` | `q=sales_ranking` |
| **Chart 3 & 4 (P4)** | Apakah unit terbanyak selalu realisasi tertinggi, rata-rata per unit, & bauran produk | Bar/Scatter Unit vs Realisasi (+ tabel rata-rata/unit) & Bar Kategori Produk | `dim_sales_person`, `dim_produk` (`kategori`, `sub_kategori`), `jumlah_terjual`, `realisasi_penjualan` | `q=unit_vs_realisasi`, `q=kategori` |
| **Chart 5 (P5)** | Kelompok komisi paling sering mencapai target & rata-rata selisih terbaik | Bar (% Kuartal Tercapai) + Label/Line (Rata-rata Selisih) per `komisi_pct` | `dim_sales_person` (`komisi_pct`, `bonus`), `selisih_realisasi_target`, baris target `-2` | `q=komisi` |

---

## 5. Aturan Visual yang Jujur (Sesuai Materi Pertemuan 14)
1. **Sumbu Y/X pada seluruh bar chart wajib mulai dari 0 (`beginAtZero: true`).**
2. **Tahun parsial (2011 Q2–Q4 & 2014 Q1–Q2):** KPI membandingkan hanya kuartal yang setara dengan tahun sebelumnya, dan kuartal tanpa data diisi `null` (bukan `0`).
3. **Kuartal tanpa target (2014 Q2):** Dikecualikan dari rasio `Persentase Pencapaian` dan `Selisih` (memakai rumus CR-01), tetapi realisasi penjualannya tetap ditampilkan utuh.
4. **Filter Kategori Produk:** Saat pengguna memilih kategori produk tertentu (misal `Bikes`), sistem menampilkan catatan eksplisit bahwa target kuota berada di level total salesperson (`produk_key = -2`), bukan target per kategori produk.
