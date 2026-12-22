# Spesifikasi dan Wireframe Dashboard Kinerja Sales vs Target (Versi Lama)

**Proses Bisnis:** Kinerja Sales vs Target (*AdventureWorks Data Warehouse*)  
**Kelompok:** 4 (Empat)  
**Star Schema:** Versi 2 Final (4 Dimensi Murni OLTP: `dim_tanggal`, `dim_wilayah`, `dim_sales_person`, `dim_produk`)  
**Gambar Wireframe Versi Lama (Hitam-Putih Low-Fidelity):** [`WIRAFRAME DASHBOARD.png`](WIRAFRAME%20DASHBOARD.png)  
**Versi Baru (Sidebar Kiri, Mode Gelap/Terang, & OLAP View Selaras):** [`wireframe-dashboard-new.md`](wireframe-dashboard-new.md) | [`WIREFRAME_DASHBOARD_NEW.png`](WIREFRAME_DASHBOARD_NEW.png) | [`perbandingan_wireframe_old_vs_new.png`](perbandingan_wireframe_old_vs_new.png)  
**Dokumen Terkait:** [Pertanyaan Bisnis](../docs/pertanyaan_bisnis.md) | [Desain Cube](../docs/desain_cube.md) | [Source-to-Target Mapping](../docs/mapping.md)

> **Catatan Pembaruan:** Dokumen ini mendokumentasikan **rancangan wireframe versi lama** (navigasi *top bar* horizontal, penanda `[P1]`–`[P5]`, dan *scatter plot* pada P4). Untuk spesifikasi desain akhir setelah pembaruan antarmuka (*sidebar kiri*, mode *Gelap/Terang*, *kicker* `01`–`05`, dan penyelarasan OLAP View), lihat [`wireframe-dashboard-new.md`](wireframe-dashboard-new.md).

---

## 1. Prinsip Tata Letak & Navigasi (Rancangan Awal Pertemuan 10)

Dashboard dirancang mengikuti urutan baca *top-down* (**Ringkasan KPI di atas -> Tren & Perbandingan Wilayah di tengah -> Peringkat Salesperson, Produktivitas Unit/Produk, & Efektivitas Komisi di bawah**), serta terhubung melalui bilah navigasi atas (*top navbar*) ke 4 laman:
1. **`1. Dashboard`** - Pemantauan cepat 5 pertanyaan bisnis (**P1–P5**) dengan filter global & *cross-filter* wilayah.
2. **`2. Analysis`** - Narasi temuan terikat API (`data-v` & `data-expect`), catatan data, rekomendasi, dan penjelajah rincian.
3. **`3. Eksplorasi`** - Pertanyaan bisnis lanjutan di luar P1–P5 (Pareto, YoY Subkategori, Sebaran Status Kuartalan, Arus Sankey).
4. **`4. OLAP View`** - Tabel pivot interaktif Mondrian + JPivot di Tomcat 9 (`olap/schema.xml`).

---

## 2. Gambar Wireframe Hitam-Putih Versi Lama

![Wireframe Dashboard Versi Lama (Hitam-Putih Low-Fidelity)](WIRAFRAME%20DASHBOARD.png)

*Gambar: Wireframe Hitam-Putih Low-Fidelity Versi Lama (`WIRAFRAME DASHBOARD.png`) dengan navigasi atas, placeholder kotak silang `[ X ]` grafik, serta blok placeholder angka/tabel.*

---

## 3. Struktur Grid Wireframe Versi Lama (Teks ASCII)

```text
+---------------------------------------------------------------------------------------------------+
| [ X ] DW Kelompok 4 - AdventureWorks     [ 1. Dashboard ] [ 2. Analysis ] [ 3. Eksplorasi ] [ 4. OLAP View ] |
+---------------------------------------------------------------------------------------------------+
| Dashboard Kinerja Sales vs Target      Tahun: [ Semua v ]  Wilayah: [ Semua v ]  Kategori: [ Semua v ] [Reset] |
| [Catatan Konteks: Periode Parsial / Cross-Filter Wilayah / Catatan Target CR-01]                  |
+-------------------+-------------------+-------------------+-------------------+-------------------+
| Realisasi (P1)(i) | Target    (P1)(i) | Selisih   (P1)(i) | Pencapaian(P3)(i) | Unit&Sales(P4)(i) |
| [===============] | [===============] | [===============] | [===============] | [===============] |
| [---------]       | [---------]       | [---------]       | [---------]       | [---------]       |
+-------------------+-------------------+-------------------+-------------------+-------------------+
| [P1] Tren Realisasi vs Target per Kuartal                 | [P2] Kinerja Wilayah vs Target/Tahun  |
| +-------------------------------------------------------+ | +-----------------------------------+ |
| | \                                                   / | | | \                               / | |
| |             [ X ] Clustered Bar Chart                 | | |      [ X ] Horizontal Bar Chart   | |
| | /                                                   \ | | | /                               \ | |
| +-------------------------------------------------------+ | +-----------------------------------+ |
+-----------------------------------------------------------+---------------------------------------+
| [P3] Peringkat Pencapaian & Kuartal Tercapai Salesperson  | [P5] Efektivitas Kelompok Komisi      |
| | Salesperson | Jabatan | Realisasi | Target | Capai | Q | | +-----------------------------------+ |
| | [=========] | [=====] | [=======] | [====] | [===] | = | | |      [ X ] Combo Bar + Line       | |
| | [=========] | [=====] | [=======] | [====] | [===] | = | | +-----------------------------------+ |
+-----------------------------------------------------------+---------------------------------------+
| [P4] Perbandingan Unit vs Realisasi & Rata-rata/Unit      | [P4] Bauran Kategori Produk           |
| +---------------------+ +-------------------------------+ | +-----------------------------------+ |
| | [ X ] Scatter Plot  | | Sales | Unit | $/Unit | Stat  | | |       [ X ] Bar Chart Kategori    | |
| |                     | | [===] | [==] | [====] | [===] | | |                                   | |
| +---------------------+ +-------------------------------+ | +-----------------------------------+ |
+---------------------------------------------------------------------------------------------------+
| Footer: [=================================================================================]       |
+---------------------------------------------------------------------------------------------------+
```

---

## 4. Pemetaan Setiap Visual ke 5 Pertanyaan Bisnis (P1–P5)

| Label | Pertanyaan Bisnis yang Dijawab | Jenis Visual | Sumber Dimensi & Fakta DW | Endpoint API |
|:-:|:---|:---|:---|:---|
| **Global** | Filter semua visual (wilayah terpilih ditonjolkan untuk *cross-filter*) | 3 Dropdown (`Tahun`, `Wilayah`, `Kategori`) | `dim_tanggal`, `dim_wilayah`, `dim_produk` | `q=tahun`, `q=wilayah`, `q=kategori` |
| **KPI 1–3 (P1)** | Ringkasan total Realisasi, Target, & Selisih (dengan pembanding tahun lalu setara) | 3 Kartu KPI + *hover tooltip* presisi | `realisasi_penjualan`, `target_penjualan`, `selisih_realisasi_target` | `q=kpi` |
| **KPI 4 (P3)** | Ringkasan Persentase Pencapaian Target (rumus CR-01) | 1 Kartu KPI | `(Target + Selisih) / Target` | `q=kpi` |
| **KPI 5 (P4)** | Ringkasan Volume Unit Terjual & Jumlah Sales Aktif | 1 Kartu KPI | `jumlah_terjual`, `COUNT(DISTINCT business_entity_id)` | `q=kpi` |
| **Chart 1 (P1)** | Perkembangan pencapaian target per kuartal (keseluruhan & per grup wilayah) | Clustered Bar Chart (`beginAtZero: true`) | `dim_tanggal` (`tahun`, `kuartal`), `dim_wilayah`, `realisasi`, `target`, `selisih` | `q=tren` |
| **Chart 2 (P2)** | Wilayah paling melampaui & tertinggal target per tahun (*clickable cross-filter*) | Horizontal Bar Chart Realisasi vs Target per Wilayah | `dim_wilayah` (`grup_wilayah`, `nama_wilayah`), `dim_tanggal` (`tahun`), `realisasi`, `target` | `q=wilayah_kinerja` |
| **Tabel 1 (P3)** | Salesperson pencapaian tertinggi, di bawah target, & jumlah kuartal tercapai | Tabel Peringkat (17 Salesperson) | `dim_sales_person`, `realisasi`, `target`, `selisih`, `% Pencapaian`, `kuartal_tercapai` | `q=sales_ranking` |
| **Chart 3 & 4 (P4)** | Apakah unit terbanyak selalu realisasi tertinggi, rata-rata per unit, & bauran produk | Scatter Plot + Tabel Ringkas & Bar Kategori Produk | `dim_sales_person`, `dim_produk` (`kategori`, `sub_kategori`), `jumlah_terjual`, `realisasi_penjualan` | `q=unit_vs_realisasi`, `q=kategori` |
| **Chart 5 (P5)** | Kelompok komisi paling sering mencapai target & rata-rata selisih terbaik | Combo Bar (% Tercapai) + Line (Rata-rata Selisih) | `dim_sales_person` (`komisi_pct`, `bonus`), `selisih_realisasi_target`, baris target `-2` | `q=komisi` |

---

## 5. Aturan Visual yang Jujur (Sesuai Materi Pertemuan 14)
1. **Sumbu Y/X pada seluruh bar chart wajib mulai dari 0 (`beginAtZero: true`).**
2. **Tahun parsial (2011 Q2–Q4 & 2014 Q1–Q2):** KPI membandingkan hanya kuartal yang setara dengan tahun sebelumnya, dan kuartal tanpa data diisi `null` (bukan `0`).
3. **Kuartal tanpa target (2014 Q2):** Dikecualikan dari rasio `Persentase Pencapaian` dan `Selisih` (memakai rumus CR-01), tetapi realisasi penjualannya tetap ditampilkan utuh.
4. **Filter Kategori Produk:** Saat pengguna memilih kategori produk tertentu (misal `Bikes`), sistem menampilkan catatan eksplisit bahwa target kuota berada di level total salesperson (`produk_key = -2`), bukan target per kategori produk.
