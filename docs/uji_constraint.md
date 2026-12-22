# Dokumentasi Pengujian Integritas Constraint Database (Pekan 11 — Final 4 Dimensi)

**Kelompok:** 4 (Empat)  
**Database Target:** `adn_kl4-v2` (MySQL/MariaDB)  
**Skrip DDL:** [`sql/ddl_kelompok-4.sql`](../sql/ddl_kelompok-4.sql)  
**Skrip Pengujian:** [`sql/uji_constraint.sql`](../sql/uji_constraint.sql)

---

## 1. Ringkasan Constraint yang Dipasang pada `fact_kinerja_sales_v2`

| Jenis Constraint | Jumlah | Daftar Constraint |
|---|:---:|---|
| **PRIMARY KEY** | 1 | `(tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key)` |
| **FOREIGN KEY** | 4 | `fk_fkjs_tanggal`, `fk_fkjs_sales_person`, `fk_fkjs_wilayah`, `fk_fkjs_produk` |
| **CHECK** | 4 | `ck_fkjs_jumlah`, `ck_fkjs_realisasi`, `ck_fkjs_target`, `ck_fkjs_selisih` |
| **Index FK** | 3 (+PK) | `ix_fkjs_sales_person`, `ix_fkjs_wilayah`, `ix_fkjs_produk` (`tanggal_kuartal_key` tercakup PK) |

---

## 2. Skenario & Hasil Pengujian Wajib

Setiap perintah di [`sql/uji_constraint.sql`](../sql/uji_constraint.sql) dijalankan satu per satu di `adn_kl4-v2` setelah `dim_tanggal_mysql.sql` dan `ddl_kelompok-4.sql`. Setiap pengujian wajib **DITOLAK** oleh database:

### Uji 1a & 1b — Foreign Key (`fk_fkjs_produk` & `fk_fkjs_tanggal`)
```sql
-- Uji 1a: produk_key 99999 tidak ada di dim_produk
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES (20100101, -1, -1, 99999, NULL, 100.0000, NULL, 1);

-- Uji 1b: tanggal_kuartal_key 20990101 tidak ada di dim_tanggal standar dosen
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES (20990101, -1, -1, -1, NULL, 100.0000, NULL, 1);
```
* **Harapan:** GAGAL — `ERROR 1452 (23000): Cannot add or update a child row: a foreign key constraint fails`.
* **Bukti Screenshot:** ![Uji Constraint 1 (Foreign Key)](<Bukti Gamber/uji_constraint 1.jpeg>)

### Uji 2 — CHECK Constraint (`ck_fkjs_jumlah`)
```sql
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES (20100101, -1, -1, -1, NULL, 100.0000, NULL, -5);
```
* **Harapan:** GAGAL — `ERROR 3819 / 4025: CONSTRAINT ck_fkjs_jumlah failed`.
* **Bukti Screenshot:** ![Uji Constraint 2 (CHECK)](<Bukti Gamber/uji_constraint 2.jpeg>)

### Uji 3 — Composite Primary Key (Idempotensi Anti-Duplikasi)
```sql
-- Jalankan 2 kali berturut-turut:
INSERT INTO fact_kinerja_sales_v2
    (tanggal_kuartal_key, sales_person_key, wilayah_key, produk_key,
     target_penjualan, realisasi_penjualan, selisih_realisasi_target, jumlah_terjual)
VALUES (20100101, -1, -1, -1, NULL, 100.0000, NULL, 1);
```
* **Harapan:** Eksekusi pertama berhasil; eksekusi kedua GAGAL — `ERROR 1062 (23000): Duplicate entry '20100101--1--1--1' for key 'PRIMARY'`.
* **Bukti Screenshot:** ![Uji Constraint 3 (Primary Key)](<Bukti Gamber/uji_constraint 3.jpeg>)

### Uji Tambahan (NOT NULL, UNIQUE, & CHECK SCD Tipe 2)
* **Uji A (`NOT NULL`):** Memasukkan `wilayah_key = NULL` ditolak (`ERROR 1048`).
* **Uji B (`UNIQUE`):** Memasukkan `product_id = -1` ganda di `dim_produk` ditolak (`ERROR 1062`).
* **Uji C (`CHECK SCD 2`):** Memasukkan `row_effective_date > row_expiry_date` di `dim_sales_person` ditolak (`ERROR 3819 / 4025`).
* Setelah selesai, bersihkan data uji dengan `DELETE FROM fact_kinerja_sales_v2 WHERE tanggal_kuartal_key = 20100101;`.

> **Catatan Pembaruan CR-02:** Jalankan ulang [`sql/uji_constraint.sql`](../sql/uji_constraint.sql) setelah mengeksekusi `sql/ddl_kelompok-4.sql` versi 4 dimensi terbaru dan perbarui tangkapan layar pada folder `docs/Bukti Gamber/` bila ingin menampilkan hasil error 8-kolom terbaru.
