# Dokumentasi Teknis Skema Mondrian (`schema.xml`) & Kueri Analitik (`query.mdx`)

**Kelompok:** 4 (Empat)  
**Proses Bisnis:** Kinerja Sales vs Target  
**Database Target:** `adn_kl4-v2` (Tabel Fakta: `fact_kinerja_sales_v2`)  

> **Catatan Sumber Dokumen:**  
> Dokumentasi ini disusun dari dua berkas implementasi OLAP Cube Mondrian pada Pentaho Schema Workbench 3.14 (skema final 4 dimensi murni OLTP pasca-CR-02):
> 1. **`olap/schema.xml`** — Mendefinisikan struktur kubus multidimensi (*cube*), pemetaan 4 tabel dimensi dan tabel fakta, hierarki *drill-down* (termasuk `Berdasarkan Model` pada `Produk` serta `Berdasarkan Manajer` dan `Berdasarkan Komisi` pada `Sales Person`), *base measure*, serta *calculated member*.
> 2. **`olap/query.mdx`** — Berisi 8 blok perintah kueri MDX (*Multidimensional Expressions*) untuk memvalidasi urutan bulan kalender (Uji 0) dan menjawab 5 pertanyaan bisnis utama (Q1, Q2 Ringkas, Q2 Lengkap, Q3, Q4A, Q4B, Q5).

---

## Bagian I — Penjelasan Struktur Skema OLAP (`olap/schema.xml`)

### 1. Kamus Singkat Tag & Atribut XML Mondrian

| Tag / Atribut XML | Maksud & Fungsi |
| :--- | :--- |
| `<Schema name="...">` | Wadah induk paling luar dari seluruh desain skema OLAP Mondrian. |
| `<Dimension type="TimeDimension">` | Mendefinisikan dimensi khusus waktu agar fungsi kalender MDX (seperti `Descendants`) dapat bekerja. |
| `<DimensionUsage>` | Memanggil dimensi yang didefinisikan di tingkat `<Schema>` ke dalam `<Cube>` tanpa menulis ulang strukturnya. |
| `<Hierarchy hasAll="true">` | Jalur penelusuran data (*drill-down*) dari umum ke rinci, dilengkapi anggota puncak (`allMemberName`) sebagai total keseluruhan. |
| `primaryKey` & `foreignKey` | Menghubungkan kolom kunci utama di tabel dimensi (`primaryKey`) dengan kunci asing di tabel fakta (`foreignKey`). |
| `<Level>` | Tingkatan hierarki dari atas ke bawah (misalnya: `Tahun` $\rightarrow$ `Kuartal` $\rightarrow$ `Bulan` $\rightarrow$ `Tanggal`). |
| `column` | Kolom asli di tabel database yang menjadi nilai identitas/kunci level tersebut. |
| `nameColumn` | Kolom teks yang ditampilkan ke pengguna di layar (misalnya `column` memakai ID angka, tetapi yang tampil adalah nama produk/bulan). |
| `ordinalColumn` | Kolom patokan pengurutan baris agar urutan tampil mengikuti angka/urutan logis, bukan urutan abjad. |
| `uniqueMembers` | Bernilai `true` jika nilai level tidak berulang lintas induk, atau `false` jika satu anggota bisa muncul di beberapa induk/versi. |
| `<Measure>` | Metrik angka dasar yang diambil langsung dari kolom tabel fakta dan dihitung dengan fungsi agregasi (`sum` atau `count`). |
| `<CalculatedMember>` | Metrik hitungan baru yang dibuat menggunakan rumus MDX dari gabungan *measure* yang sudah ada. |

### 2. Penjelasan Bagian per Bagian `olap/schema.xml`

#### A. Header Skema & Dimensi Bersama `Waktu` (`dim_tanggal`)
- **`<Schema name="AdventureWorksDW_Kelompok4">`**: Memberi nama skema Mondrian untuk proyek Data Warehouse Kelompok 4.
- **`<Dimension name="Waktu" type="TimeDimension">`**: Diletakkan di luar `<Cube>` (di level `<Schema>`) sebagai *shared dimension* agar bisa dipakai ulang oleh cube mana pun.
- **`<Hierarchy ... allMemberName="Semua Waktu" primaryKey="tanggal_key">`**: Membaca tabel `dim_tanggal` dengan kunci utama `tanggal_key`.
- **4 Level Waktu:**
  1. **`Tahun` (`column="tahun"`, `levelType="TimeYears"`)**: Level tertinggi berdasarkan angka tahun (`2011`–`2014`).
  2. **`Kuartal` (`column="kuartal"`, `levelType="TimeQuarters"`)**: Menggunakan `<NameExpression>` berisi SQL `CONCAT('Q', kuartal)` agar angka `1, 2, 3, 4` di database tampil rapi menjadi `Q1, Q2, Q3, Q4`.
  3. **`Bulan` (`column="bulan"`, `nameColumn="nama_bulan"`, `ordinalColumn="bulan"`)**: Menampilkan teks `nama_bulan` (`Januari`–`Desember`), tetapi tetap mengurutkannya berdasarkan angka bulan (`1`–`12`) lewat `ordinalColumn`.
  4. **`Tanggal` (`column="tanggal_dalam_bulan"`, `levelType="TimeDays"`)**: Level paling rinci per tanggal dalam bulan.

#### B. Definisi Cube & Koneksi ke Tabel Fakta
- **`<Cube cache="true" enabled="true" name="Kinerja Sales vs Target">`**: Mendefinisikan kubus analisis utama dan mengaktifkan *cache* agar query berulang berjalan lebih cepat.
- **`<Table name="fact_kinerja_sales_v2">`**: Menunjuk tabel fakta utama tempat seluruh angka penjualan, target, dan unit tersimpan.
- **`<DimensionUsage foreignKey="tanggal_kuartal_key" name="Waktu" source="Waktu">`**: Menghubungkan dimensi bersama `Waktu` ke kolom `tanggal_kuartal_key` di tabel fakta `fact_kinerja_sales_v2`.

#### C. Tiga Dimensi di Dalam Cube (`Wilayah`, `Produk`, `Sales Person`)
1. **Dimensi `Wilayah` (`foreignKey="wilayah_key"` $\rightarrow$ `dim_wilayah`):**
   - Memiliki anggota puncak `Semua Wilayah` dan jalur *drill-down* 3 tingkat: **`Grup Wilayah`** (`grup_wilayah`) $\rightarrow$ **`Negara`** (`nama_negara`) $\rightarrow$ **`Wilayah`** (`nama_wilayah`).
2. **Dimensi `Produk` (`foreignKey="produk_key"` → `dim_produk`):**
   - Memiliki **2 hierarki**:
     - **Hierarki Utama (tanpa `name`):** Anggota puncak `Semua Produk`, jalur *drill-down* 3 tingkat: **`Kategori`** (`kategori`) → **`Subkategori`** (`sub_kategori`) → **`Produk`** (`product_id` / `nama_produk`) yang dilengkapi `<Property>` untuk atribut **`Warna`** (`warna`) dan **`Model`** (`model`).
     - **Hierarki Kedua (`name="Berdasarkan Model"`):** Anggota puncak `Semua Model`, jalur **`Model`** (`model`) → **`Produk`** (`product_id` / `nama_produk`).
3. **Dimensi `Sales Person` (`foreignKey="sales_person_key"` → `dim_sales_person`):**
   - Memiliki **3 hierarki** pada satu dimensi yang sama (tanpa over-splitting tabel dimensi):
     - **Hierarki Utama (tanpa atribut `name`):** Puncaknya `Semua Sales Person`, turun ke **`Jabatan`** (`jabatan`) lalu **`Sales Person`** (`business_entity_id` dengan tampilan `nama_lengkap`). Atribut `uniqueMembers="false"` dipasang karena satu *salesperson* bisa memiliki lebih dari satu baris riwayat perubahan (*SCD Type 2*).
     - **Hierarki Kedua (`name="Berdasarkan Manajer"`):** Puncaknya `Semua Manajer`, turun ke **`Manajer`** (`nama_manager`) lalu **`Sales Person`**. Memungkinkan analisis agregat pencapaian target per manajer penjualan (Brian S Welcker, Stephen Y Jiang, Syed E Abbas, Amy E Alberts) lewat sintaks `[Sales Person.Berdasarkan Manajer]`.
     - **Hierarki Ketiga (`name="Berdasarkan Komisi"`):** Puncaknya `Semua Komisi`, turun ke **`Persentase Komisi`** (`komisi_pct`) lalu **`Sales Person`**. Dipanggil pada query Q5 memakai sintaks `[Sales Person.Berdasarkan Komisi]`.

#### D. Lima *Base Measure* (Metrik Dasar Tabel Fakta)
- **`Realisasi Penjualan`**: Menjumlahkan (`aggregator="sum"`) kolom `realisasi_penjualan` dengan format 2 angka di belakang koma (`#,##0.00`).
- **`Target Penjualan`**: Menjumlahkan (`sum`) kolom `target_penjualan` dengan format `#,##0.00`.
- **`Selisih Realisasi`**: Menjumlahkan (`sum`) kolom `selisih_realisasi_target` dengan format `#,##0.00`.
- **`Jumlah Unit Terjual`**: Menjumlahkan (`sum`) kolom `jumlah_terjual` dalam format bilangan bulat (`#,##0`).
- **`Jumlah Baris`**: Menghitung banyaknya baris transaksi (`aggregator="count"`) melalui kolom `tanggal_kuartal_key` (dimanfaatkan di Q3 dan Q5 untuk menghitung jumlah kuartal bertarget).

#### E. Tiga *Calculated Member* (Metrik Hitungan Otomatis)
- **`Realisasi Bertarget`**: Rumus `[Measures].[Target Penjualan] + [Measures].[Selisih Realisasi]`. Menghitung total realisasi khusus untuk transaksi yang memiliki target.
- **`Persentase Pencapaian`**: Rumus `IIf(IsEmpty([Measures].[Target Penjualan]) OR [Measures].[Target Penjualan] = 0, NULL, ([Measures].[Target Penjualan] + [Measures].[Selisih Realisasi]) / [Measures].[Target Penjualan])` berformat `0.00%`. Bagian `IIf(...)` mencegah error pembagian dengan nol jika target kosong, sedangkan rumus pembilangnya menerapkan aturan CR-01 agar perhitungan persentase cocok dengan SQL.
- **`Realisasi Rata-rata per Unit`**: Rumus `IIf(IsEmpty([Measures].[Jumlah Unit Terjual]) OR [Measures].[Jumlah Unit Terjual] = 0, NULL, [Measures].[Realisasi Penjualan] / [Measures].[Jumlah Unit Terjual])` berformat `#,##0.00`. Membagi total omzet realisasi dengan total unit terjual untuk menghasilkan rata-rata pendapatan per unit (dipakai langsung di Q4).

---

## Bagian II — Penjelasan Kueri Analitik (`olap/query.mdx`)

### 1. Kamus Singkat Kata Kunci & Fungsi MDX

| Sintaks / Fungsi | Maksud & Cara Kerja |
| :--- | :--- |
| `SELECT { ... } ON COLUMNS` | Menentukan daftar metrik/angka apa saja yang tampil mendatar sebagai **header kolom**. |
| `... ON ROWS` | Menentukan dimensi/kategori apa saja yang tampil berderet ke bawah sebagai **baris**. |
| `FROM [Kinerja Sales vs Target]` | Menentukan nama **OLAP Cube** sumber data yang dibaca. |
| `NON EMPTY` | Membuang baris yang seluruh nilai metriknya kosong (`NULL`), sehingga hasil tabel bersih dari baris kosong. |
| `Descendants(induk, level)` | Mengambil seluruh anggota turunan pada `level` tertentu di bawah `induk` (contoh: semua `Bulan` di bawah tahun `2012`). |
| `CrossJoin(set1, set2)` | Mengalikan/memasangkan setiap anggota `set1` dengan setiap anggota `set2` (mirip `CROSS JOIN` di SQL). |
| `Generate(set, ekspresi)` | Melakukan perulangan (*looping*) untuk tiap anggota di `set`, menjalankan `ekspresi` di dalamnya, lalu menggabungkan hasilnya menjadi satu daftar baris utuh. |
| `CurrentMember` | Mengambil satu anggota yang sedang diproses pada putaran `Generate` atau `Filter` saat itu. |
| `Order(set, patokan, BDESC)` | Mengurutkan baris berdasarkan `patokan` dari terbesar ke terkecil. **`BDESC`** (*Break Descending*) berarti mengurutkan secara bebas tanpa terkungkung pengelompokan hierarki induknya. |
| `Filter(set, syarat)` | Menyaring `set` agar hanya menyisakan baris yang memenuhi `syarat` logika tertentu (mirip `WHERE`/`HAVING` di SQL). |
| `Except(set1, set2)` | Mengambil seluruh anggota `set1` **kecuali** anggota yang disebut di `set2` (dipakai untuk membuang data `Tidak diketahui`). |
| `WITH MEMBER ... AS ...` | Membuat **kolom hitungan sementara** (*Calculated Member*) khusus di dalam query ini saja, dilengkapi `FORMAT_STRING` untuk mengatur tampilan angka/persen. |
| `NOT IsEmpty(x)` | Memastikan nilai sel `x` ada isinya (tidak `NULL`). |
| `IIf(syarat, benar, salah)` | Percabangan logika (mirip rumus `IF` di Excel) untuk mencegah error pembagian dengan nol. |

### 2. Penjelasan Baris per Baris Setiap Kueri di `olap/query.mdx`

#### A. Uji 0 — Validasi Urutan Bulan Kalender
- **`SELECT {[Measures].[Realisasi Penjualan]} ON COLUMNS`**: Menampilkan 1 kolom angka, yaitu `Realisasi Penjualan`.
- **`Descendants([Waktu].[2012], [Waktu].[Bulan]) ON ROWS`**: Mengambil semua anggota level `Bulan` yang ada di bawah tahun `2012` untuk membuktikan bahwa atribut `ordinalColumn="bulan"` membuat bulan tampil urut kalender (`Januari` s.d. `Desember`), bukan urut abjad.

#### B. Pertanyaan Bisnis 1 (`Q1` — 53 Baris)
- **`SELECT { Realisasi, Target, Selisih, Persentase Pencapaian } ON COLUMNS`**: Menampilkan 4 kolom kinerja utama.
- **`NON EMPTY`**: Menyembunyikan kombinasi kuartal dan wilayah yang tidak memiliki transaksi.
- **`CrossJoin([Waktu].[Kuartal].Members, {[Wilayah].[Semua Wilayah], [Wilayah].[Grup Wilayah].Members}) ON ROWS`**: Memasangkan setiap kuartal yang tersedia dengan baris agregat keseluruhan (`Semua Wilayah`) serta masing-masing grup wilayah (`North America`, `Europe`, `Pacific`, `Tidak diketahui`).

#### C. Pertanyaan Bisnis 2 Versi Ringkas (`Q2` — 38 Baris)
- **`SELECT { 4 metrik utama } ON COLUMNS`**: Menampilkan 4 kolom kinerja.
- **`NON EMPTY Generate([Waktu].[Tahun].Members, ...)`**: Melakukan perulangan untuk setiap tahun (`2011`, `2012`, `2013`, `2014`).
- **`CrossJoin({[Waktu].CurrentMember}, [Wilayah].[Wilayah].Members)`**: Di dalam tahun yang sedang diproses (`CurrentMember`), pasangkan tahun tersebut dengan seluruh daftar `Wilayah` (Northwest, Southwest, dll.).
- **`Filter(..., NOT IsEmpty([Measures].[Target Penjualan]))`**: Membuang wilayah yang tidak memiliki target pada tahun tersebut (misalnya tahun tanpa kuota target).
- **`Order(..., [Measures].[Persentase Pencapaian], BDESC)`**: Mengurutkan peringkat wilayah pada tahun tersebut dari persentase pencapaian tertinggi ke terendah (`BDESC`).

#### D. Pertanyaan Bisnis 2 Versi Lengkap (`Q2` — 61 Baris)
- **`WITH MEMBER [Measures].[Wil Realisasi] AS ([Sales Person].[Semua Sales Person], [Measures].[Realisasi Penjualan])`** *(dan 3 member `Wil ...` lainnya)*: Mengunci konteks perhitungan ke tingkat `[Semua Sales Person]`. Tujuannya agar meskipun baris tabel nanti dipecah per nama *salesperson*, keempat kolom `Wil ...` ini tetap menampilkan total agregat satu wilayah penuh (fungsinya sama seperti *window function* `SUM() OVER (PARTITION BY wilayah)` di SQL).
- **`SELECT { 4 kolom Wil ..., 4 kolom individu } ON COLUMNS`**: Menampilkan 8 kolom berdampingan (4 kolom kinerja agregat wilayah + 4 kolom kinerja individu *salesperson*).
- **`Generate([Waktu].[Tahun].Members, ...)`**: Perulangan tingkat 1 untuk tiap `Tahun`.
- **`Generate(Order(Filter(CrossJoin({[Waktu].CurrentMember}, [Wilayah].[Wilayah].Members), ...), ..., BDESC), ...)`**: Perulangan tingkat 2—mengurutkan seluruh `Wilayah` bertarget dari pencapaian tertinggi ke terendah di tahun tersebut, lalu masuk ke tiap wilayah satu per satu.
- **`Order(Filter(CrossJoin({([Waktu].CurrentMember, [Wilayah].CurrentMember)}, Except([Sales Person].[Sales Person].Members, {...Tidak diketahui...})), NOT IsEmpty([Measures].[Target Penjualan])), [Measures].[Persentase Pencapaian], BDESC)`**: Di dalam kombinasi `(Tahun, Wilayah)` yang sedang aktif, ambil semua *salesperson* kecuali `Tidak diketahui`, saring hanya yang punya target, lalu urutkan *salesperson*-nya dari pencapaian tertinggi ke terendah.

#### E. Pertanyaan Bisnis 3 (`Q3` — 17 Baris)
- **`MEMBER [Measures].[Kuartal Bertarget] AS ([Measures].[Jumlah Baris], [Produk].[Tidak berlaku].[Tidak berlaku].[Tanpa Produk (baris target)])`**: Karena di tabel fakta setiap kuota target disimpan sebagai 1 baris dengan anggota produk `Tanpa Produk (baris target)` (`produk_key = -2`), menghitung `Jumlah Baris` khusus pada anggota produk ini otomatis menghasilkan **berapa banyak kuartal bertarget** yang dimiliki *salesperson*.
- **`MEMBER [Measures].[Kuartal Tercapai] AS Count(Filter(Descendants([Waktu].CurrentMember, [Waktu].[Kuartal]), ... Target > 0 AND ... Selisih >= 0))`**: Mengambil seluruh kuartal, menyaring hanya kuartal bertarget (`Target Penjualan > 0`) yang realisasinya menyamai atau melampaui target (`Selisih Realisasi >= 0`), lalu menghitung jumlah kuartalnya dengan `Count(...)`.
- **`SELECT { 4 metrik utama, Kuartal Bertarget, Kuartal Tercapai } ON COLUMNS`**: Menampilkan 6 kolom evaluasi per *salesperson*.
- **`NON EMPTY Order(Except([Sales Person].[Sales Person].Members, {...Tidak diketahui...}), [Measures].[Persentase Pencapaian], BDESC) ON ROWS`**: Menampilkan 17 *salesperson* aktif (tanpa `Tidak diketahui`) yang diurutkan dari persentase pencapaian tertinggi ke terendah.

#### F. Pertanyaan Bisnis 4 (`Q4A` — 17 Baris & `Q4B` — Bauran Kategori Produk)
- **`Q4A` (`SELECT { [Jumlah Unit Terjual], [Realisasi Penjualan], [Realisasi Rata-rata per Unit] } ON COLUMNS`)**: Menampilkan 17 *salesperson* aktif diurutkan berdasarkan jumlah unit terjual terbanyak (`BDESC`) untuk membandingkan volume unit, omzet, dan rata-rata realisasi per unit.
- **`Q4B` (`CrossJoin` Salesperson × `[Produk].[Kategori]`)**: Membedah kontribusi tiap kategori produk (`Bikes`, `Components`, `Clothing`, `Accessories` — mengecualikan baris sentinel `Tidak berlaku` dan `Tidak diketahui`) terhadap realisasi dan unit terjual tiap *salesperson*, membuktikan fungsi analitis `dim_produk` tanpa menyertakan kolom `Target Penjualan`.

#### G. Pertanyaan Bisnis 5 (`Q5` — 8 Baris)
- **`MEMBER [Measures].[Kuartal Bertarget]`**: Menghitung total kuartal bertarget dari baris `Tanpa Produk (baris target)` untuk tiap kelompok komisi.
- **`MEMBER [Measures].[Kuartal Tercapai] AS Count(Filter(CrossJoin([Waktu].[Kuartal].Members, Descendants([Sales Person.Berdasarkan Komisi].CurrentMember, [Sales Person.Berdasarkan Komisi].[Sales Person])), ...))`**: Memasangkan setiap kuartal dengan seluruh *salesperson* yang berada di dalam kelompok komisi saat ini (`CurrentMember`), menyaring pasangan yang mencapai target (`Target > 0` dan `Selisih >= 0`), lalu menghitung total kejadiannya (`Count`).
- **`MEMBER [Measures].[Persen Tercapai] AS IIf([Measures].[Kuartal Bertarget] = 0, NULL, [Measures].[Kuartal Tercapai] / [Measures].[Kuartal Bertarget])`**: Menghitung rasio keberhasilan (`Kuartal Tercapai / Kuartal Bertarget`) dalam bentuk persentase.
- **`MEMBER [Measures].[Rata-rata Selisih per Kuartal] AS IIf(..., [Measures].[Selisih Realisasi] / [Measures].[Kuartal Bertarget])`**: Membagi total selisih realisasi dengan jumlah kuartal bertarget untuk melihat rata-rata selisih per kuartal.
- **`NON EMPTY Order([Sales Person.Berdasarkan Komisi].[Persentase Komisi].Members, [Measures].[Persen Tercapai], BDESC) ON ROWS`**: Memanggil hierarki kedua milik dimensi `Sales Person` (menggunakan titik: `[Sales Person.Berdasarkan Komisi]`), mengambil 8 kelompok persentase komisi, lalu mengurutkannya dari `% Tercapai` tertinggi ke terendah.