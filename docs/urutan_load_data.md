# Urutan Load Data (Staging sampai Tabel Fakta — Final 4 Dimensi)

## 1. Alur Orkestrasi ETL (`etl/job_utama.kjb`)

```text
[MySQL dump-adventureworks (Read-Only)]          [MySQL adn_kl4-v2 (DW Target)]
               |
               |  (Prasyarat 1x: sql/dim_tanggal_mysql.sql + sql/ddl_kelompok-4.sql)
               v
  1. SQL buat staging (sql/staging_ddl.sql)   --> 13 tabel stg_* tanpa constraint
  2. t01_ekstrak.ktr (Paralel, Truncate)      --> Salin 13 tabel OLTP ke stg_*
  3. SQL kosongkan DW (sql/kosongkan_dw.sql)  --> Kosongkan fakta & dimensi Tipe 1
                                                  (dim_tanggal & riwayat SCD 2 aman)
  4. t02_dim_wilayah.ktr (SCD Tipe 1)         --> Muat dim_wilayah
  5. t03_dim_produk.ktr  (SCD Tipe 1)         --> Muat dim_produk (+ model, warna, standard_cost)
  6. t04_dim_sales_person.ktr (SCD Tipe 2)    --> Muat dim_sales_person (+ gender, manager)
  7. t10_fact_kinerja_sales.ktr               --> Lookup 4 dimensi (termasuk dim_tanggal, default -1)
                                                  & muat fact_kinerja_sales_v2 (realisasi + target -2)
  8. Rekonsiliasi (sql/rekonsiliasi.sql)      --> Verifikasi selisih = 0 & idempotensi (uji 2x)
```

> **Prinsip Urutan Load:**
> * Seluruh tabel dimensi dimuat **sebelum** `fact_kinerja_sales_v2` karena fakta memerlukan *surrogate key* dari 4 dimensi (`tanggal_kuartal_key`, `sales_person_key`, `wilayah_key`, `produk_key`).
> * `dim_tanggal` standar dosen dipasang **sekali** lewat `sql/dim_tanggal_mysql.sql` (2.192 baris) dan **tidak pernah dihapus/diisi ulang** oleh Pentaho. Pada `t10_fact_kinerja_sales.ktr`, tanggal awal kuartal dari OLTP (`OrderDate` & `QuotaDate`) dicocokkan melalui `Database Lookup` (`lookup_tanggal`) ke `dim_tanggal.tanggal` untuk mengambil `tanggal_key` (default `-1`), lalu dikunci oleh *Foreign Key* `fk_fkjs_tanggal`.

---

## 2. Tabel Ringkas Urutan Load

| Urutan | Langkah / File | Target | Sumber | Dependensi | Strategi Muat |
|:--:|---|---|---|---|---|
| 0a | `sql/dim_tanggal_mysql.sql` | `dim_tanggal` | Skrip standar sponsor v1.0 | - | Pasang 1x (SCD Tipe 0, 2.192 baris) |
| 0b | `sql/ddl_kelompok-4.sql` | 3 dimensi + fakta | DDL tim | 0a | Jalankan ulang aman (baris `-1` & `-2` otomatis dibuat) |
| 1 | `sql/staging_ddl.sql` | 13 tabel `stg_*` | DDL staging | 0b | `CREATE TABLE IF NOT EXISTS` / siapkan struktur |
| 2 | `etl/t01_ekstrak.ktr` | 13 tabel `stg_*` | `dump-adventureworks` | 1 | `Truncate table` + muat penuh paralel |
| 3 | `sql/kosongkan_dw.sql` | Fakta & dimensi Tipe 1 | - | 2 | Hapus fakta dulu, lalu `dim_produk` (`NOT IN (-1,-2)`) & `dim_wilayah` (`<> -1`); **pertahankan** `dim_tanggal` & `dim_sales_person` |
| 4 | `etl/t02_dim_wilayah.ktr` | `dim_wilayah` | `stg_salesterritory`, `stg_countryregion`, `stg_salesperson`, `stg_salesterritoryhistory` | 3 | SCD Tipe 1 (full reload setelah kosongkan) |
| 5 | `etl/t03_dim_produk.ktr` | `dim_produk` | `stg_product`, `stg_productsubcategory`, `stg_productcategory`, `stg_productmodel` | 3 | SCD Tipe 1 (full reload setelah kosongkan) |
| 6 | `etl/t04_dim_sales_person.ktr` | `dim_sales_person` | `stg_salesperson`, `stg_person`, `stg_employee` | 3 | **SCD Tipe 2** (`jabatan`, `komisi_pct`, `bonus`, `manager_id`, `nama_manager`) & Tipe 1 (`nama_lengkap`, `tanggal_masuk`, `gender`) |
| 7 | `etl/t10_fact_kinerja_sales.ktr` | `fact_kinerja_sales_v2` | `stg_salesorderdetail`, `stg_salesorderheader`, `stg_salespersonquotahistory`, `stg_salesterritoryhistory`, `stg_salesperson` + 4 dimensi | 0a, 4, 5, 6 | `UNION ALL` (realisasi per produk + target pada `-2`) → **4 `Database Lookup`** (default `-1`) → muat penuh |
| 8 | `sql/rekonsiliasi.sql` | Validasi & Laporan | `stg_*`, `dim_*`, `fact_kinerja_sales_v2` | 7 | Bandingkan total realisasi, unit, target, selisih, jumlah baris dimensi, key `-1`, & bukti SCD 2 |

---

## 3. Aturan Idempotensi (Uji Jalan Dua Kali)
* Menjalankan `etl/job_utama.kjb` **dua kali berturut-turut** harus menghasilkan:
  1. **0 error** (*no duplicate primary key*, *no foreign key violation*).
  2. **Jumlah baris fakta sama persis** (tidak berlipat ganda).
  3. **Jumlah baris aktif dimensi sama persis** (`dim_tanggal = 2.192`, `dim_wilayah = 11`, `dim_produk = 506`, `dim_sales_person aktif = 18`).
  4. **Selisih rekonsiliasi = 0** (atau dalam toleransi pembulatan desimal `< 0,02`).
