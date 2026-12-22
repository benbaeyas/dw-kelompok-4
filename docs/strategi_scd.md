# Strategi SCD (Slowly Changing Dimension) — Final 4 Dimensi

## 1. Ringkasan Strategi per Dimensi

| Dimensi | Atribut | Tipe SCD | Alasan |
|---|---|---|---|
| **`dim_sales_person`** | `jabatan`, `komisi_pct`, `bonus`, `manager_id`, `nama_manager` | **Tipe 2** | Kinerja penjualan harus dibaca sesuai jabatan, skema komisi, bonus, dan atasan manajer yang berlaku pada periode tersebut. Bila ditimpa (Tipe 1), riwayat kinerja kuartal lampau ikut berubah mengikuti kondisi terbaru. |
| **`dim_sales_person`** | `nama_lengkap`, `tanggal_masuk`, `gender` | **Tipe 1** | Perubahan hanya berupa koreksi administratif (*typo*), riwayatnya tidak memengaruhi analisis kinerja. |
| **`dim_produk`** | `nama_produk`, `nomor_produk`, `sub_kategori`, `kategori`, `model`, `warna`, `standard_cost`, `list_price` | **Tipe 1** | Analisis proyek berfokus pada pencapaian target dan bauran produk terkini; SCD Tipe 2 sudah diterapkan penuh pada `dim_sales_person`. |
| **`dim_wilayah`** | `nama_wilayah`, `kode_negara`, `nama_negara`, `grup_wilayah`, `is_active` | **Tipe 1** | Dimensi referensi geografis yang stabil; riwayat mutasi wilayah salesperson dilacak per kuartal di fakta melalui `sales_salesterritoryhistory`. |
| **`dim_tanggal`** | Seluruh kolom (`tanggal_key` s.d. `is_akhir_pekan`) | **Tipe 0** | Dimensi kalender standar sponsor v1.0 bersifat statis (*immutable*) dan tidak pernah diubah. |

*(Catatan CR-02: `dim_kategori_kinerja` telah dihapus karena bukan tabel master OLTP; klasifikasi status kinerja dihitung dinamis di SQL, MDX, dan Dashboard).*

---

## 2. Rancangan SCD Tipe 2 pada `dim_sales_person`

Kolom pelacak versi: `row_effective_date` (mulai berlaku, inklusif) dan `row_expiry_date` (hari terakhir berlaku, inklusif).

| Aturan | Nilai |
|---|---|
| Versi pertama | `row_effective_date = '1900-01-01'` (agar fakta mulai 2011 menemukan barisnya) |
| Versi perubahan berikutnya | `row_effective_date = CURDATE()` (tanggal ETL berjalan) |
| Baris aktif terkini | `row_expiry_date = '9999-12-31'` |
| Versi lama yang ditutup | `row_expiry_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)` |
| Pencocokan key di fakta (`t10`) | `business_entity_id = sp_id` AND `row_effective_date <= tanggal_kuartal` AND `row_expiry_date >= tanggal_kuartal` |

Atribut pemicu versi baru (Tipe 2): **`jabatan`**, **`komisi_pct`**, **`bonus`**, **`manager_id`**, **`nama_manager`**.  
Atribut ditimpa langsung (Tipe 1): **`nama_lengkap`**, **`tanggal_masuk`**, **`gender`**.

---

## 3. Alur Eksekusi di Pentaho (`etl/t04_dim_sales_person.ktr`)

Transformasi `t04_dim_sales_person.ktr` membandingkan hasil join `stg_salesperson` + `stg_person` + `stg_employee` (termasuk self-join `OrganizationNode` untuk `manager_id` & `nama_manager`) terhadap baris aktif `dim_sales_person` (`row_expiry_date = '9999-12-31'`):
1. **`status_scd = 'BARU'`:** Insert baris baru dengan `row_effective_date = '1900-01-01'` dan `row_expiry_date = '9999-12-31'`.
2. **`status_scd = 'UBAH_TIPE2'`:** Tutup baris lama (`UPDATE row_expiry_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)`) lalu sisipkan baris versi baru (`row_effective_date = CURDATE()`, `row_expiry_date = '9999-12-31'`).
3. **`status_scd = 'UBAH_TIPE1'`:** Timpa langsung (`UPDATE`) kolom `nama_lengkap`, `tanggal_masuk`, `gender` pada baris aktif.
4. **`status_scd = 'SAMA'`:** Diabaikan (*no-op*), sehingga aman dijalankan ulang berkali-kali (idempoten).

---

## 4. Skenario Demo Pembuktian SCD Tipe 2 (Tanpa Mengubah Database Sumber)

Karena AdventureWorks tidak menyimpan riwayat perubahan jabatan/komisi secara bawaan, pembuktian SCD Tipe 2 disimulasikan pada tabel staging (`stg_salesperson` / `stg_employee`):
1. Jalankan `etl/job_utama.kjb` penuh pertama kali. `dim_sales_person` berisi 18 baris (17 salesperson aktif + 1 baris `-1`).
2. Ubah nilai di staging DW (bukan di database sumber!):
   ```sql
   UPDATE stg_salesperson SET bonus = bonus + 1000, commissionpct = 0.0250 WHERE businessentityid = 275;
   ```
3. Jalankan ulang hanya transformasi `etl/t04_dim_sales_person.ktr` di Spoon.
4. Verifikasi hasilnya melalui bagian F pada `sql/rekonsiliasi.sql`:
   ```sql
   SELECT sales_person_key, business_entity_id, nama_lengkap, jabatan, manager_id, nama_manager,
          komisi_pct, bonus, row_effective_date, row_expiry_date
   FROM dim_sales_person
   WHERE business_entity_id = 275
   ORDER BY row_effective_date;
   ```
   Hasilnya akan menampilkan **2 baris versi** untuk `business_entity_id = 275`: versi lama tertutup (`row_expiry_date = CURDATE() - 1`) dan versi baru aktif (`row_expiry_date = '9999-12-31'`). Fakta kuartal lama (2011–2014) tetap merujuk ke `sales_person_key` versi lama.
