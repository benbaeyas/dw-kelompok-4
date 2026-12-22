# Spesifikasi dan Wireframe Dashboard & OLAP View (Versi Baru / Final)

**Proses Bisnis:** Kinerja Sales vs Target (*AdventureWorks Data Warehouse*)  
**Kelompok:** 4 (Empat)  
**Star Schema:** Versi 2 Final (4 Dimensi Murni OLTP: `dim_tanggal`, `dim_wilayah`, `dim_sales_person`, `dim_produk`)  
**Arsip Versi Lama (Tidak Ditimpa):** [`wireframe-dashboard.md`](wireframe-dashboard.md) | [`WIRAFRAME DASHBOARD.png`](WIRAFRAME%20DASHBOARD.png)  
**Wireframe Versi Baru & Perbandingan:** [`WIREFRAME_DASHBOARD_NEW.png`](WIREFRAME_DASHBOARD_NEW.png) | [`WIREFRAME_OLAP_VIEW_NEW.png`](WIREFRAME_OLAP_VIEW_NEW.png) | [`perbandingan_wireframe_old_vs_new.png`](perbandingan_wireframe_old_vs_new.png)  
**Dokumen Terkait:** [Pertanyaan Bisnis](../docs/pertanyaan_bisnis.md) | [Desain Cube](../docs/desain_cube.md) | [Source-to-Target Mapping](../docs/mapping.md)

---

## 1. Perbandingan Perubahan Desain Wireframe (Versi Lama vs Versi Baru)

![Perbandingan Wireframe Versi Lama vs Versi Baru](perbandingan_wireframe_old_vs_new.png)

*Gambar: Perbandingan langsung rancangan Wireframe Versi Lama (`WIRAFRAME DASHBOARD.png`) dengan Wireframe Versi Baru (`WIREFRAME_DASHBOARD_NEW.png`).*

| Aspek Desain | Wireframe Versi Lama ([`wireframe-dashboard.md`](wireframe-dashboard.md)) | Wireframe Versi Baru (Implementasi Final) |
| :--- | :--- | :--- |
| **Navigasi 4 Laman** | Bilah atas (*top navbar*) horizontal di atas header. | **Sidebar kiri tetap (`248px`)** berisi `01 Dashboard`, `02 Analysis`, `03 Eksplorasi`, dan `04 OLAP View ↗` (otomatis turun ke atas pada layar sempit `<= 960px`). |
| **Tema Tampilan** | Satu mode tampilan standar. | **Dual Mode (`Gelap` & `Terang`)** tersinkronisasi lewat `localStorage` (`dw_kl4_theme`) di semua 4 laman, lengkap dengan pop-up/tooltip adaptif di kedua mode. |
| **Penyelarasan OLAP View** | OLAP View Tomcat 9 masih memakai header atas bawaan terpisah. | OLAP View (`index.jsp` & `view.jsp`) memakai **sidebar kiri, font, tombol aksi, dan toggle `Gelap | Terang` yang identik** dengan Dashboard, Analysis, dan Eksplorasi. |
| **Label Kartu Pertanyaan** | Memakai awalan kode **`[P1]` s.d. `[P5]`** pada judul kartu. | Memakai **kicker bernomor `01` s.d. `05` berisi pernyataan bisnis ringkas** di bagian atas kartu di atas judul utama. |
| **Palet Warna Grafik** | Masih memakai variasi warna tambahan per elemen. | **Palet semantik konsisten:** Biru (Realisasi), Kuning/Amber (Target), Hijau (Positif / Tercapai), Merah (Negatif / Defisit), Slate (Pembanding / Netral). |
| **Visualisasi Chart 02 & 04** | Chart 02 berupa bar horizontal; Chart 04 kiri berupa scatter plot + tabel ringkas. | Chart 02 memakai bar vertikal Wilayah vs Target; Chart 04 kiri menampilkan **Tabel penuh 17 Salesperson** (Unit, Realisasi, Rata-rata/Unit, dan kolom konsistensi Unit vs Realisasi). |
| **Perilaku Cross-Filter** | Klik batang Wilayah memfilter data; klik Tren memfilter 1 tahun penuh (`Q1-Q4`). | Klik 1 batang pada **Tren**, **Wilayah**, **Kategori**, **Sebaran Wilayah**, atau **Arus Sankey** **hanya menonjolkan elemen terpilih dan meredupkan sisanya** (chart tidak terpotong). |

---

## 2. Gambar Wireframe Hitam-Putih Versi Baru

### 2.1 Wireframe Versi Baru Dashboard (`WIREFRAME_DASHBOARD_NEW.png`)

![Wireframe Hitam-Putih Versi Baru - Dashboard Kinerja Sales vs Target](WIREFRAME_DASHBOARD_NEW.png)

*Gambar: Wireframe Hitam-Putih Low-Fidelity Versi Baru untuk Laman Utama Dashboard (kotak silang placeholder grafik, baris placeholder abu-abu, sidebar kiri tetap, toggle Gelap/Terang, dan kicker bernomor 01-05).*

### 2.2 Wireframe Versi Baru OLAP View (`WIREFRAME_OLAP_VIEW_NEW.png`)

![Wireframe Hitam-Putih Versi Baru - OLAP View](WIREFRAME_OLAP_VIEW_NEW.png)

*Gambar: Wireframe Hitam-Putih Low-Fidelity Laman OLAP View setelah penyelarasan sidebar kiri, toggle Gelap/Terang, tombol kembali ke Analysis, serta area tabel/grafik JPivot.*

### 2.3 Arsip Wireframe Versi Lama (`WIRAFRAME DASHBOARD.png`)

![Wireframe Hitam-Putih Versi Lama - Dashboard Kinerja Sales vs Target](WIRAFRAME%20DASHBOARD.png)

*Gambar: Arsip Wireframe Hitam-Putih Low-Fidelity Versi Lama (navigasi atas, `[P1]`–`[P5]`, dan scatter plot P4) sebelum pembaruan desain sidebar kiri, mode Gelap/Terang, dan penyelarasan OLAP View.*

---

## 3. Struktur Grid Wireframe Versi Baru (Teks ASCII)

### 3.1 Tata Letak Laman Utama Dashboard (`index.html`)

```text
+--------------------+-----------------------------------------------------------------------------+
| [X] DW Kelompok 4  | Dashboard Kinerja Sales vs Target                                           |
| [----------------] | Tahun: [ v ]   Wilayah: [ v ]   Kategori: [ v ]   [ Reset ]                 |
|--------------------|-----------------------------------------------------------------------------|
| NAVIGASI           | [Pita Catatan Konteks: Filter Aktif / Tahun Parsial / Catatan Target CR-01] |
| [> 01 Dashboard  ] +--------------+--------------+--------------+--------------+---------------+
|   02 Analysis      | Realisasi(01)| Target   (01)| Selisih  (01)| Capai %  (03)| Unit&Sales(04)|
|   03 Eksplorasi    | [==========] | [==========] | [==========] | [==========] | [===========] |
|   04 OLAP View     | [------]     | [------]     | [------]     | [------]     | [------]      |
|                    +--------------+--------------+--------------+--------------+---------------+
|                    | 01 · Perkembangan target kuartalan   | 02 · Kinerja wilayah per tahun       |
|                    | Grafik Tren Realisasi vs Target      | Grafik Kinerja Wilayah vs Target     |
|                    | +----------------------------------+ | +----------------------------------+ |
|                    | | \                              / | | | \                              / | |
|                    | |       [ X ] Clustered Bar        | | |       [ X ] Vertical Bar         | |
|                    | | /                              \ | | | /                              \ | |
|                    | +----------------------------------+ | +----------------------------------+ |
|                    +--------------------------------------+--------------------------------------+
|                    | 03 · Peringkat pencapaian salesperson| 05 · Efektivitas kelompok komisi     |
|                    | | Sales | Mgr | Real | Tgt | % | Q | | +----------------------------------+ |
|                    | | [===] | [=] | [==] | [=] | = | = | | |     [ X ] Combo Bar + Line       | |
|                    | | [===] | [=] | [==] | [=] | = | = | | +----------------------------------+ |
|                    +--------------------------------------+--------------------------------------+
|--------------------| 04 · Unit terjual vs realisasi       | 04 · Kontribusi kategori produk      |
| TAMPILAN           | | Sales | Unit | Real | $/U | Stat | | +----------------------------------+ |
| [ Gelap | Terang ] | | [===] | [==] | [==] | [=] | [==] | | |       [ X ] Bar Kategori         | |
| [----------------] | | [===] | [==] | [==] | [=] | [==] | | +----------------------------------+ |
| [------------]     +--------------------------------------+--------------------------------------+
|                    | Footer: [=================================================================] |
+--------------------+-----------------------------------------------------------------------------+
```

### 3.2 Tata Letak Laman OLAP View yang Diselaraskan (`olap-view/buat_query.py`)

```text
+--------------------+-----------------------------------------------------------------------------+
| [X] DW Kelompok 4  | OLAP VIEW - CUBE PENJUALAN                                                  |
| (Sidebar Kiri      | Judul Kueri OLAP Terpilih                                                   |
|  identik: 01-04 &  | [ Daftar Kueri OLAP ]   [ <- Kembali Analysis ]                             |
|  Toggle Gelap/     +-----------------------------------------------------------------------------+
|  Terang sinkron)   | Toolbar: [Cube] [MDX] [Sort] | [Drill+] [Swap] | [Chart] | [PDF] [XLS]        |
|                    | +-------------------------------------------------------------------------+ |
|                    | | Hierarki (+ / -) | Ukuran A | Ukuran B | Ukuran C | Ukuran D              | |
|                    | | [==============] | [======] | [======] | [======] | [======]              | |
| [----------------] | | [==============] | [======] | [======] | [======] | [======]              | |
| [------------]     | +-------------------------------------------------------------------------+ |
|                    | +-------------------------------------------------------------------------+ |
|                    | | \                                                                       / | |
|                    | |          [ X ] Area Grafik JPivot / Editor MDX (Opsional)               | |
|                    | | /                                                                       \ | |
|                    | +-------------------------------------------------------------------------+ |
|                    | Slicer: [===========================]                                       |
+--------------------+-----------------------------------------------------------------------------+
```

---

## 4. Pemetaan Komponen Visual Versi Baru ke Pertanyaan Bisnis

| Penanda Kartu | Pertanyaan Bisnis yang Dijawab | Jenis Visual | Sumber Dimensi & Fakta DW | Endpoint API |
| :---: | :--- | :--- | :--- | :--- |
| **Filter Global** | Saring Tahun, Wilayah, Kategori + tombol Reset Filter | 3 Dropdown + tombol Reset | `dim_tanggal`, `dim_wilayah`, `dim_produk` | `q=tahun`, `q=wilayah`, `q=kategori` |
| **5 Kartu KPI** | Ringkasan Realisasi, Target, Selisih, Pencapaian %, Unit & Sales Aktif | 5 Kartu + pop-up hover `(i)` adaptif tema | `realisasi_penjualan`, `target_penjualan`, `selisih_realisasi_target`, `jumlah_terjual` | `q=kpi` |
| **Kicker `01`** | Perkembangan pencapaian target dari kuartal ke kuartal | Clustered Bar (`beginAtZero: true`) + cross-filter sorot 1 kuartal | `dim_tanggal` (`tahun`, `kuartal`), `realisasi`, `target` | `q=tren` |
| **Kicker `02`** | Wilayah paling melampaui & tertinggal dari target per tahun | Clustered Bar Vertikal + cross-filter sorot wilayah | `dim_wilayah`, `dim_tanggal`, `realisasi`, `target` | `q=wilayah_kinerja` |
| **Kicker `03`** | Salesperson pencapaian tertinggi, jarak selisih, & kuartal tercapai | Tabel Peringkat 17 Salesperson + kolom Manajer | `dim_sales_person`, `realisasi`, `target`, `selisih`, `kuartal_tercapai` | `q=sales_ranking` |
| **Kicker `04` (Kiri)** | Unit terjual terbanyak vs realisasi & rata-rata per unit | Tabel 17 Salesperson + badge `SELALU SAMA` / `TIDAK SELALU` | `dim_sales_person`, `dim_produk > 0`, `jumlah_terjual`, `realisasi_penjualan` | `q=unit_vs_realisasi` |
| **Kicker `04` (Kanan)** | Kontribusi kategori produk penopang realisasi penjualan | Bar Chart 4 Kategori + cross-filter sorot kategori | `dim_produk` (`kategori`), `realisasi_penjualan` | `q=kategori` |
| **Kicker `05`** | Kelompok tingkat komisi paling konsisten mencapai target & selisihnya | Combo Bar (`% Kuartal Tercapai`) + Line (`Rata-rata Selisih $`) | `dim_sales_person` (`komisi_pct`), `selisih_realisasi_target`, baris `-2` | `q=komisi` |
