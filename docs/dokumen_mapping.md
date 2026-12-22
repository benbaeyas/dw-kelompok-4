# Dokumen Pemetaan Staging (Pekan 11 & 12 — Final 4 Dimensi)
**Kelompok:** 4 (Empat)  
**Proses Bisnis:** Kinerja Sales vs Target  
**Database DW:** `adn_kl4-v2` (`dw_kelompok_4`)  
**Database Sumber:** `dump-adventureworks` (`adventureworks2`, MySQL/MariaDB)  

---

## 1. Peran dan Ketentuan Tabel Staging

1. **Salinan Mentah (*Raw Copy*):**
   - Kolom dan tipe data mengikuti tabel sumber OLTP (`dump-adventureworks`).
   - **Tanpa constraint:** Tidak ada `PRIMARY KEY`, `FOREIGN KEY`, `UNIQUE`, maupun `CHECK` di staging agar ekstraksi cepat dan tidak gagal oleh anomali sumber.
   - **Dikosongkan setiap ETL berjalan:** Setiap langkah `Table output` pada `t01_ekstrak.ktr` mengaktifkan `Truncate table`.
2. **Satu Database (*Single Database Architecture*):**
   - Seluruh 13 tabel `stg_*` berada di database target `adn_kl4-v2` sehingga transformasi dimensi dan fakta dapat memakai `JOIN` SQL standar di dalam satu koneksi.
3. **Rekonsiliasi Mudah:**
   - Total realisasi, unit terjual, dan kuota di staging dapat langsung dibandingkan terhadap `fact_kinerja_sales_v2` dalam satu query rekonsiliasi (`sql/rekonsiliasi.sql`).

---

## 2. Daftar Tabel Staging (13 Tabel)

### 2.1. Ringkasan Kelompok Staging

| Tabel Staging | Sumber (`dump-adventureworks`) | Dipakai Untuk |
|---|---|---|
| `stg_salesorderheader`, `stg_salesorderdetail` | `sales_salesorderheader`, `sales_salesorderdetail` | **Fakta** (`fact_kinerja_sales_v2`) |
| `stg_salespersonquotahistory` | `sales_salespersonquotahistory` | **Fakta** (`fact_kinerja_sales_v2`) |
| `stg_salesperson`, `stg_person`, `stg_employee` | `sales_salesperson`, `person_person`, `humanresources_employee` | **`dim_sales_person`** (SCD Tipe 2) & Fakta |
| `stg_salesterritory`, `stg_countryregion` | `sales_salesterritory`, `person_countryregion` | **`dim_wilayah`** |
| `stg_salesterritoryhistory` | `sales_salesterritoryhistory` | **Fakta** & **`dim_wilayah`** |
| `stg_product`, `stg_productsubcategory`, `stg_productcategory`, `stg_productmodel` | `production_product*` | **`dim_produk`** (*Conformed*) |

### 2.2. Rincian Pemetaan Kolom per Tabel Staging

| No | Tabel Staging | Sumber OLTP | Dipakai Untuk | Kolom yang Disalin | Keterangan & Peran di DW |
|:--:|---|---|---|---|---|
| 1 | `stg_salesorderheader` | `sales_salesorderheader` | Fakta | `SalesOrderID`, `OrderDate`, `SalesPersonID`, `TerritoryID`, `OnlineOrderFlag` | Filter reseller (`OnlineOrderFlag = 0`, `SalesPersonID IS NOT NULL`), tanggal kuartal (`DATE_FORMAT`). |
| 2 | `stg_salesorderdetail` | `sales_salesorderdetail` | Fakta | `SalesOrderID`, `SalesOrderDetailID`, `ProductID`, `OrderQty`, `UnitPrice`, `UnitPriceDiscount` | Perhitungan `realisasi_penjualan` & `jumlah_terjual`, relasi `ProductID`. |
| 3 | `stg_salespersonquotahistory` | `sales_salespersonquotahistory` | Fakta | `BusinessEntityID`, `QuotaDate`, `SalesQuota` | Sumber `target_penjualan` kuartalan (CR-01 pada `produk_key = -2`). |
| 4 | `stg_salesperson` | `sales_salesperson` | `dim_sales_person` & Fakta | `BusinessEntityID`, `TerritoryID`, `SalesQuota`, `Bonus`, `CommissionPct` | Atribut SCD Tipe 2 (`komisi_pct`, `bonus`) dan fallback `TerritoryID`. |
| 5 | `stg_salesterritory` | `sales_salesterritory` | `dim_wilayah` | `TerritoryID`, `Name`, `CountryRegionCode`, `Group` (alias `grup`) | Master wilayah (`nama_wilayah`, `grup_wilayah`). |
| 6 | `stg_salesterritoryhistory` | `sales_salesterritoryhistory` | Fakta & `dim_wilayah` | `BusinessEntityID`, `TerritoryID`, `StartDate`, `EndDate` | Menentukan wilayah penugasan historis per kuartal. |
| 7 | `stg_person` | `person_person` | `dim_sales_person` | `BusinessEntityID`, `FirstName`, `MiddleName`, `LastName` | Membentuk `nama_lengkap` salesperson dan `nama_manager` atasannya. |
| 8 | `stg_employee` | `humanresources_employee` | `dim_sales_person` | `BusinessEntityID`, `JobTitle`, `HireDate`, `Gender`, `OrganizationNode` | Membentuk `jabatan`, `tanggal_masuk`, `gender`, serta relasi atasan `manager_id` via `OrganizationNode`. |
| 9 | `stg_countryregion` | `person_countryregion` | `dim_wilayah` | `CountryRegionCode`, `Name` | Lookup `nama_negara`. |
| 10 | `stg_product` | `production_product` | `dim_produk` | `ProductID`, `Name`, `ProductNumber`, `Color`, `StandardCost`, `ListPrice`, `ProductSubcategoryID`, `ProductModelID` | Master produk (`nama_produk`, `nomor_produk`, `warna`, `standard_cost`, `list_price`). |
| 11 | `stg_productsubcategory` | `production_productsubcategory` | `dim_produk` | `ProductSubcategoryID`, `ProductCategoryID`, `Name` | Lookup `sub_kategori`. |
| 12 | `stg_productcategory` | `production_productcategory` | `dim_produk` | `ProductCategoryID`, `Name` | Lookup `kategori`. |
| 13 | `stg_productmodel` | `production_productmodel` | `dim_produk` | `ProductModelID`, `Name` | Lookup `model` produk. |

---

## 3. Query Rekonsiliasi Satu Query (Staging vs Fakta)

```sql
SELECT ukuran, staging, fakta, staging - fakta AS selisih,
       CASE WHEN ABS(staging - fakta) < 0.01 THEN 'COCOK' ELSE 'TIDAK COCOK' END AS status
FROM (
  SELECT 'Total realisasi (LineTotal reseller ber-salesperson)' AS ukuran,
         (SELECT SUM(d.orderqty * d.unitprice * (1 - d.unitpricediscount))
            FROM stg_salesorderdetail d JOIN stg_salesorderheader h ON h.salesorderid = d.salesorderid
           WHERE h.onlineorderflag = 0 AND h.salespersonid IS NOT NULL) AS staging,
         (SELECT SUM(realisasi_penjualan) FROM fact_kinerja_sales_v2) AS fakta
  UNION ALL
  SELECT 'Total unit terjual',
         (SELECT SUM(d.orderqty)
            FROM stg_salesorderdetail d JOIN stg_salesorderheader h ON h.salesorderid = d.salesorderid
           WHERE h.onlineorderflag = 0 AND h.salespersonid IS NOT NULL),
         (SELECT SUM(jumlah_terjual) FROM fact_kinerja_sales_v2)
  UNION ALL
  SELECT 'Total target (kuota)',
         (SELECT SUM(salesquota) FROM stg_salespersonquotahistory),
         (SELECT SUM(target_penjualan) FROM fact_kinerja_sales_v2)
) r;
```

---

## 4. Penyelarasan Dokumen Proyek (CR-01 & CR-02)

| # | Temuan | Tindakan Penyelarasan |
|---|---|---|
| 1 | Penambahan `dim_produk` beserta atribut `model`, `warna`, `standard_cost` dan atribut `manager`/`gender` pada `dim_sales_person` | Menjadi 13 tabel staging (`+ stg_productmodel` dan kolom ekstra di `stg_product` & `stg_employee`). |
| 2 | Standardisasi Surrogate Key "Tidak Diketahui" | Seluruh 4 dimensi konsisten memakai key `-1` (dan `-2` pada `dim_produk` untuk baris target CR-01). |
| 3 | Penghapusan `dim_kategori_kinerja` (CR-02) | Seluruh dimensi kini 100% murni dari master OLTP + `dim_tanggal` standar dosen; status kinerja dihitung dinamis di SQL/MDX/Dashboard. |
| 4 | Penguncian `dim_tanggal` di ETL | Langkah `lookup_tanggal` (`DBLookup` ke `dim_tanggal.tanggal`, default `-1`) dipasangkan dengan constraint `fk_fkjs_tanggal`. |
