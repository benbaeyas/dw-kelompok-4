# ENTERPRISE DATA WAREHOUSE BUS MATRIX

## Baris Bus Matrix Tim Kelompok 4
Dalam arsitektur *Enterprise Data Warehouse* Kimball, *Enterprise Bus Matrix* berfungsi sebagai peta jalan arsitektural yang memastikan setiap proses bisnis terintegrasi secara harmonis melalui dimensi-dimensi yang terstandarisasi (*conformed dimensions*).

Berikut adalah posisi proses bisnis **Kinerja Sales vs Target (Kelompok 4 — Final Versi 2)** di dalam matriks enterprise Adventure Works:

| Proses Bisnis | Tgl | Prd | Plg | Wil | Prm | Mata | Kirim | Sales | Kary |
|:---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **Kinerja Sales vs Target (Kelompok 4)** | ● | ● | | ● | | | | ● | |
| **Penjualan Reseller (B2B)** | ● | ● | ● | ● | ● | ● | ● | ● | |
| **Penjualan Online (B2C)** | ● | ● | ● | ● | ● | ● | ● | | |
| **Pengadaan / Pembelian** | ● | ● | | | | | ● | | ● |
| **Manufaktur / Produksi** | ● | ● | | | | | | | ● |
| **Manajemen Inventaris** | ● | ● | | ● | | | | | |

> [!NOTE]
> **Keterangan Simbol & Evolusi:**  
> Simbol (●) menunjukkan dimensi yang digunakan langsung oleh tabel fakta. Pada iterasi awal (v1), Kelompok 4 memakai 3 dimensi (`Tgl`, `Wil`, `Sales`). Pada **Star Schema v2 (Final)**, tim menambahkan dimensi bersama **`Prd` (`dim_produk`)** untuk menjawab analisis volume unit & bauran produk (Q4) serta memenuhi kesepakatan *conformed dimension* kelas, sementara dimensi buatan `dim_kategori_kinerja` dihapus (CR-02) agar seluruh dimensi murni berasal dari master data OLTP + kalender standar.

### Keterangan Singkatan Kolom Dimensi:
* **Tgl:** Dimensi Tanggal (`dim_tanggal` — Standar Kelas v1.0)
* **Prd:** Dimensi Produk (`dim_produk` — *Conformed Dimension*)
* **Plg:** Dimensi Pelanggan (`dim_pelanggan` / *Customer*)
* **Wil:** Dimensi Wilayah (`dim_wilayah` / *Territory*)
* **Prm:** Dimensi Promosi (`dim_promosi`)
* **Mata:** Dimensi Mata Uang (`dim_mata_uang` / *Currency*)
* **Kirim:** Dimensi Metode Kirim (`dim_metode_kirim` / *Ship Method*)
* **Sales:** Dimensi Sales Person (`dim_sales_person`)
* **Kary:** Dimensi Karyawan (`dim_karyawan` / *Employee*)

---

## Analisis Dimensi Conformed (*Conformed Dimensions*)
Tabel fakta `fact_kinerja_sales_v2` menggunakan **4 dimensi konformasi** yang seluruhnya bersumber murni dari entitas master OLTP dan standar kalender kelas:

1. **Dimensi Tanggal (`dim_tanggal`):**
   * *Conformed Lintas Seluruh Enterprise.*
   * Memakai skrip standar sponsor versi 1.0 (2.192 baris, key `YYYYMMDD`, baris `-1` untuk Tidak diketahui) dengan struktur kalender seragam (`tahun`, `semester`, `kuartal`, `bulan`, `nama_bulan`, `minggu_dalam_tahun`, dst.).
2. **Dimensi Produk (`dim_produk`):**
   * *Conformed Lintas Seluruh Proses Penjualan, Pembelian, Produksi, dan Persediaan.*
   * Menyimpan hierarki katalog (`kategori`, `sub_kategori`, `model`, `nama_produk`), atribut produk (`warna`, `standard_cost`, `list_price`), baris `-1` (*Tidak diketahui*), serta baris sentinel `-2` (*Tanpa Produk / Baris Target*, CR-01).
3. **Dimensi Wilayah (`dim_wilayah`):**
   * *Conformed dengan Penjualan Reseller & Penjualan Online.*
   * Menggunakan hierarki geografis yang identik (`grup_wilayah > nama_negara > nama_wilayah`), dilengkapi baris `-1` untuk manajer korporat tanpa wilayah tunggal.
4. **Dimensi Sales Person (`dim_sales_person`):**
   * *Conformed dengan Penjualan Reseller.*
   * Menyimpan master profil staf penjualan beserta riwayat SCD Tipe 2 (`jabatan`, `komisi_pct`, `bonus`, `manager_id`, `nama_manager`) dan atribut profil (`nama_lengkap`, `gender`, `tanggal_masuk`).

---

## Peran Conformed Dimensions dalam Integrasi DW Masa Depan
Dengan diterapkannya keempat dimensi konformasi ini, manajemen Adventure Works dapat melakukan kueri lintas proses (*drill-across queries*), misalnya membandingkan pencapaian target penjualan salesperson (`Kinerja Sales vs Target`) dengan performa penjualan produk per kategori di kanal *Reseller* maupun *Online*, atau membandingkan volume barang terjual dengan stok persediaan pada wilayah regional yang sama.
