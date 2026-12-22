# Project Charter (Piagam Proyek)

## Informasi Proyek

| Atribut | Keterangan |
| :--- | :--- |
| **Tanggal** | Pekan 9 (Diperbarui sesuai CR-01 & CR-02) |
| **No. Proyek** | DW-KEL-04 |
| **Nama Proyek** | Perancangan Data Warehouse Evaluasi Kinerja Penjualan dan Pencapaian Target Adventure Works |
| **Pimpinan Proyek** | Project Manager (Andreas Benaya) |
| **Klien** | Project Sponsor (Mohamad Irwan Afandi, ST, M.Sc.) |

---

## Pendahuluan

Manajemen penjualan Adventure Works menetapkan target penjualan tiap sales person per kuartal, tetapi target dan realisasinya tersimpan di tabel yang terpisah dan ternormalisasi (target di `sales_salespersonquotahistory`, realisasi di `sales_salesorderheader` dan `sales_salesorderdetail`). Untuk mengetahui siapa, wilayah mana, dan bauran produk apa yang mendorong pencapaian target, analis harus menggabungkan banyak tabel secara manual, dan kueri analisis yang berat dapat memperlambat sistem transaksi. Proyek ini memindahkan data ke data warehouse terpisah agar pencapaian dapat dipantau dan dibandingkan antarwaktu, antarwilayah, antarsales person, dan antarproduk.

---

## Tahapan yang Diliputi

* **Pekan 9:** Perencanaan dan desain data warehouse (Star Schema v1)
* **Pekan 10:** Desain ETL, cube, dashboard, dan penyempurnaan Star Schema v2
* **Pekan 11:** Implementasi data warehouse di RDBMS (DDL, `dim_tanggal` standar, uji constraint, kamus data, ERD)
* **Pekan 12:** ETL dengan Pentaho Data Integration (staging, SCD Tipe 2, lookup dimensi, rekonsiliasi)
* **Pekan 13:** OLAP cube Mondrian (`schema.xml`, MDX vs SQL)
* **Pekan 14:** Dashboard web, laman Analysis, Eksplorasi, dan OLAP View (Tomcat 9 + JPivot)
* **Pekan 15:** Pengumpulan akhir proyek (Repositori `v1.0`, Laporan PDF, Video Paparan)
* **Pekan 16:** EAS

---

## Tujuan Proyek

Membangun solusi Data Warehouse terintegrasi untuk mengukur dan menganalisis kinerja pencapaian target penjualan (*sales quota*) oleh sales person secara berkala (kuartalan) beserta kontribusi produknya, guna mendukung pengambilan keputusan manajemen Adventure Works terkait evaluasi performa, pemberian insentif, dan alokasi strategi wilayah penjualan.

Secara spesifik, proyek ini bertujuan untuk:
* Membangun data warehouse Adventure Works khusus untuk proses bisnis **Kinerja Sales vs Target**
* Membandingkan realisasi penjualan dengan target secara cepat dan akurat tanpa duplikasi kuota
* Menemukan wilayah dan sales person yang melampaui maupun tertinggal dari target
* Membedah volume unit terjual, rata-rata realisasi per unit, dan kontribusi lini produk terhadap omzet
* Mengevaluasi efektivitas tingkat komisi terhadap konsistensi pencapaian target
* Memisahkan beban komputasi analisis dari database operasional agar sistem transaksi harian tidak terganggu

---

## Deskripsi Produk / Proyek

* **Sumber dan target data warehouse:** Mengintegrasikan database OLTP MySQL/MariaDB `dump-adventureworks` (`adventureworks2`) dengan format nama tabel `schema_tabel`, menuju target data warehouse berarsitektur star schema `adn_kl4-v2` (`dw_kelompok_4`) di MySQL/MariaDB.
* **Tabel sumber OLTP (13 tabel pada Star Schema v2 Final):**
  * Transaksi & Kuota: `sales_salespersonquotahistory`, `sales_salesorderheader`, `sales_salesorderdetail`
  * Salesperson & Organisasi: `sales_salesperson`, `person_person`, `humanresources_employee`
  * Wilayah: `sales_salesterritory`, `sales_salesterritoryhistory`, `person_countryregion`
  * Produk (*Conformed*): `production_product`, `production_productsubcategory`, `production_productcategory`, `production_productmodel`
* **Struktur data warehouse (Final 4 Dimensi — CR-01 & CR-02):** Memuat satu tabel fakta `fact_kinerja_sales_v2` yang dikelilingi oleh **4 dimensi murni dari master OLTP & standar kalender**: `dim_tanggal` (standar dosen v1.0), `dim_wilayah`, `dim_sales_person` (SCD Tipe 2), dan `dim_produk` (dengan sentinel `-2` untuk baris target). *(Catatan evolusi: desain awal Pekan 9 menggunakan 3 dimensi & 8 tabel sumber; pada v2 ditambahkan `dim_produk` dan 5 tabel terkait untuk menjawab Q4, sementara dimensi buatan `dim_kategori_kinerja` dihapus pada CR-02 agar 100% dimensi bersumber dari master OLTP).*
* **Proses ETL dan granularitas:** Menggunakan Pentaho Data Integration (PDI) untuk ekstraksi ke 13 tabel staging (`stg_*`), transformasi dimensi (termasuk SCD Tipe 2), lookup ke `dim_tanggal` standar & seluruh dimensi, dan agregasi fakta dengan grain: *satu baris per sales person per kuartal per produk (dengan satu baris khusus untuk target kuota per sales person per kuartal pada `produk_key = -2`)*.
* **Penyajian dan visualisasi data analitik:** Disalurkan melalui skema Mondrian OLAP (`olap/schema.xml`) dengan query MDX serta aplikasi web 3 laman (Dashboard, Analysis, OLAP View + Eksplorasi).

---

## Sasaran Proyek dan Batasan

### Sasaran Proyek
* Menghasilkan rancangan Star Schema versi final (4 dimensi) yang disetujui dan dikunci oleh Project Sponsor serta diimplementasikan ke dalam skrip DDL yang dapat dijalankan ulang dari database kosong tanpa error.
* Mengembangkan transformasi dan job utama Pentaho (`etl/job_utama.kjb`) yang memuat minimal satu dimensi dengan SCD Tipe 2 (`dim_sales_person`), mengunci fakta ke `dim_tanggal` standar lewat `Database Lookup`, bebas duplikasi saat dijalankan 2x, dan mencapai rekonsiliasi akurat terhadap sumber.
* Menyusun file schema Mondrian (`olap/schema.xml`) bebas elemen merah dilengkapi *calculated member* serta membuktikan angka hasil 5 query MDX (Q1–Q5) sama persis dengan query SQL pembanding.
* Membangun aplikasi web (Dashboard, Analysis, OLAP View) yang konsisten angkanya dengan SQL & MDX dan dapat dijalankan ulang dari nol mengikuti `README.md`.

### Batasan

#### Lingkup Proses
* Hanya pesanan *reseller* yang memiliki sales person (`OnlineOrderFlag = 0 AND SalesPersonID IS NOT NULL`, 3.806 pesanan / 60.919 baris detail)
* Grain v2: *Satu baris per sales person per kuartal per produk (dengan satu baris khusus untuk target kuota per sales person per kuartal pada `produk_key = -2` sesuai CR-01; `wilayah_key` merujuk wilayah penugasan pada kuartal terkait)*
* Di luar lingkup: pesanan online (`OnlineOrderFlag = 1`), dimensi pelanggan/reseller individu, pajak (`TaxAmt`), ongkos kirim (`Freight`), dan peramalan (*forecasting*)

#### Data
* Rentang data transaksi: 31 Mei 2011 sampai 30 Juni 2014 (163 baris kuota pada 2011 Q2 s.d. 2014 Q1)
* Target hanya sampai 2014 Q1, sehingga 2014 Q2 memiliki realisasi murni tanpa target (`target_penjualan = NULL`)
* Target kuota di OLTP tidak tersedia per produk, sehingga `dim_produk` membedah sumber realisasi & unit terjual di balik pencapaian target total salesperson
* Kolom `TIMESTAMP` di sumber bergeser -5 jam 30 menit dan ditangani saat ekstraksi/koreksi tanggal
* Komisi dan bonus di sumber hanya mencerminkan kondisi terkini, sehingga evaluasi komisi historis bersifat estimasi (sementara perubahan masa depan dilacak melalui SCD Tipe 2)

#### Analisis
* Hasil bersifat deskriptif dan tidak membuktikan sebab-akibat kausal

#### Teknis dan Waktu
* Database sumber (`dump-adventureworks`) hanya dibaca (*read-only*), tidak boleh diubah
* Alat yang dipakai: MySQL/MariaDB, Pentaho Data Integration (Spoon/Kitchen), Pentaho Schema Workbench (Mondrian 3), PHP/Chart.js, dan Apache Tomcat 9 (JPivot)
* Perubahan desain setelah pekan 11 dicatat melalui dokumen *Change Request* (`docs/perubahan/CR-01.md` dan `CR-02.md`)

---

## Tanggung Jawab dan Peran pada Proyek

| Peran & Personel | Tanggung Jawab |
| :--- | :--- |
| **Project Sponsor**<br>(Mohamad Irwan Afandi, ST, M.Sc.) | Menyampaikan pertanyaan bisnis yang harus dijawab. Memimpin Steering Review tiap pekan. Menyetujui atau menolak keputusan desain. Membantu jika status tim merah. |
| **Project Manager**<br>(Andreas Benaya) | Menjaga target mingguan. Menyusun dan menyampaikan laporan progres. Mencatat kendala dan keputusan. Mengatur pembagian tugas. |
| **Data Modeler**<br>(Nalendra Fadilah Saskara) | Menerjemahkan kebutuhan bisnis menjadi star schema. Menjaga kamus data dan keselarasan ERD. |
| **ETL Developer**<br>(Muhammad Alvian Jaya) | Membuat transformasi dan job di Pentaho. Menjaga kualitas, lookup `dim_tanggal`, SCD Tipe 2, dan rekonsiliasi data. |
| **OLAP Developer**<br>(Christian Starly) | Menyusun schema Mondrian (`olap/schema.xml`), query MDX, dan OLAP View JPivot yang menjawab pertanyaan bisnis. |
| **Dashboard Developer**<br>(Wahyu Pratama Andhika M.) | Merancang wireframe dan membangun dashboard web, laman Analysis, dan visualisasi interaktif. |
