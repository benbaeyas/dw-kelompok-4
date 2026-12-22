<?php
header('Content-Type: application/json; charset=utf-8');

$cfg = require __DIR__ . '/config.php';
try {
    $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi ke data warehouse gagal']);
    exit;
}

$tahun    = isset($_GET['tahun']) && ctype_digit($_GET['tahun']) ? (int) $_GET['tahun'] : null;
$kuartal  = isset($_GET['kuartal']) && in_array($_GET['kuartal'], ['1', '2', '3', '4'], true) ? (int) $_GET['kuartal'] : null;
$wilayah  = isset($_GET['wilayah']) && $_GET['wilayah'] !== '' ? $_GET['wilayah'] : null;
$kategori = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? $_GET['kategori'] : null;

const BASE_FROM = "FROM fact_kinerja_sales_v2 f
JOIN dim_tanggal t      ON t.tanggal_key      = f.tanggal_kuartal_key
JOIN dim_wilayah w      ON w.wilayah_key      = f.wilayah_key
JOIN dim_produk p       ON p.produk_key       = f.produk_key
JOIN dim_sales_person s ON s.sales_person_key = f.sales_person_key";

function buildFilter(?int $tahun, ?string $wilayah, ?string $kategori, bool $includeTargetRow = true, ?int $kuartal = null): array {
    $where = ['f.tanggal_kuartal_key <> -1'];
    $param = [];
    if ($tahun !== null) {
        $where[] = 't.tahun = :tahun';
        $param[':tahun'] = $tahun;
    }
    if ($kuartal !== null) {
        $where[] = 't.kuartal = :kuartal';
        $param[':kuartal'] = $kuartal;
    }
    if ($wilayah !== null) {
        $where[] = 'w.nama_wilayah = :wilayah';
        $param[':wilayah'] = $wilayah;
    }
    if ($kategori !== null) {
        $where[] = $includeTargetRow ? '(p.kategori = :kategori OR p.produk_key = -2)' : 'p.kategori = :kategori';
        $param[':kategori'] = $kategori;
    }
    return ['WHERE ' . implode(' AND ', $where), $param];
}

function queryAll(PDO $db, string $sql, array $param = []): array {
    $st = $db->prepare($sql);
    $st->execute($param);
    return $st->fetchAll();
}

function castNumeric(array $rows, array $cols): array {
    foreach ($rows as &$r) {
        foreach ($cols as $c) {
            if (array_key_exists($c, $r)) {
                $r[$c] = $r[$c] === null ? null : (float) $r[$c];
            }
        }
    }
    return $rows;
}

/**
 * Hitung KPI utama mengikuti formula CR-01 & OLAP Mondrian:
 * - realisasi_total : seluruh realisasi (termasuk 2014 Q2 tanpa target)
 * - target          : SUM(target_penjualan) pada produk_key = -2
 * - selisih         : SUM(selisih_realisasi_target) pada produk_key = -2 (NULL jika tanpa target)
 * - pencapaian      : (target + selisih) / target (persis sama dengan schema.xml & SQL Q1-Q3)
 */
function hitungKpi(PDO $db, ?int $tahun, ?string $wilayah, ?string $kategori, ?array $kuartalRange = null): array {
    [$w, $p] = buildFilter($tahun, $wilayah, $kategori, true);
    if ($kuartalRange !== null) {
        $w .= ' AND t.kuartal BETWEEN :k1 AND :k2';
        $p[':k1'] = $kuartalRange[0];
        $p[':k2'] = $kuartalRange[1];
    }
    $sql = "SELECT COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
                   SUM(f.target_penjualan) AS target_raw,
                   SUM(f.selisih_realisasi_target) AS selisih_raw,
                   COALESCE(SUM(f.jumlah_terjual), 0) AS unit,
                   COUNT(DISTINCT CASE WHEN f.sales_person_key <> -1 THEN s.business_entity_id END) AS sales_aktif
            " . BASE_FROM . " $w";
    $r = castNumeric(queryAll($db, $sql, $p), ['realisasi', 'target_raw', 'selisih_raw', 'unit', 'sales_aktif'])[0];

    $target  = $r['target_raw'];
    $selisih = $r['selisih_raw'];
    $r['target']              = $target;
    $r['selisih']             = $selisih;
    $r['realisasi_bertarget'] = ($target !== null && $selisih !== null) ? ($target + $selisih) : null;
    $r['pencapaian']          = ($target !== null && $target > 0 && $selisih !== null) ? (($target + $selisih) / $target) : null;
    unset($r['target_raw'], $r['selisih_raw']);
    return $r;
}

function getAnalisis(PDO $db): array {
    $W = 'WHERE f.tanggal_kuartal_key <> -1';
    $q = fn(string $sql, array $cols) => castNumeric(queryAll($db, $sql), $cols);

    $ringkasan = $q("SELECT COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
            SUM(f.target_penjualan) AS target,
            SUM(f.selisih_realisasi_target) AS selisih,
            COALESCE(SUM(f.jumlah_terjual), 0) AS unit,
            COUNT(DISTINCT CASE WHEN f.sales_person_key <> -1 THEN s.business_entity_id END) AS sales_aktif,
            MIN(t.tanggal) AS awal, MAX(t.tanggal) AS akhir
        " . BASE_FROM . " $W", ['realisasi', 'target', 'selisih', 'unit', 'sales_aktif'])[0];
    $ringkasan['realisasi_bertarget'] = ($ringkasan['target'] !== null && $ringkasan['selisih'] !== null)
        ? ($ringkasan['target'] + $ringkasan['selisih']) : null;
    $ringkasan['pencapaian'] = ($ringkasan['target'] > 0 && $ringkasan['selisih'] !== null)
        ? (($ringkasan['target'] + $ringkasan['selisih']) / $ringkasan['target']) : null;

    $perKuartal = $q("SELECT t.tahun, t.kuartal,
            COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
            SUM(f.target_penjualan) AS target,
            SUM(f.selisih_realisasi_target) AS selisih,
            COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $W GROUP BY t.tahun, t.kuartal ORDER BY t.tahun, t.kuartal",
        ['tahun', 'kuartal', 'realisasi', 'target', 'selisih', 'unit']);
    foreach ($perKuartal as &$k) {
        $k['realisasi_bertarget'] = ($k['target'] !== null && $k['selisih'] !== null) ? ($k['target'] + $k['selisih']) : null;
        $k['pencapaian'] = ($k['target'] !== null && $k['target'] > 0 && $k['selisih'] !== null)
            ? (($k['target'] + $k['selisih']) / $k['target']) : null;
    }
    unset($k);

    $thMap = [];
    foreach ($perKuartal as $k) {
        $y = (int) $k['tahun'];
        if (!isset($thMap[$y])) {
            $thMap[$y] = [
                'tahun' => $y, 'realisasi' => 0.0, 'target' => null,
                'selisih' => null, 'unit' => 0.0, 'kuartal_ada' => 0, 'kuartal_akhir' => 0
            ];
        }
        $thMap[$y]['realisasi'] += $k['realisasi'];
        if ($k['target'] !== null) {
            $thMap[$y]['target'] = ($thMap[$y]['target'] ?? 0.0) + $k['target'];
        }
        if ($k['selisih'] !== null) {
            $thMap[$y]['selisih'] = ($thMap[$y]['selisih'] ?? 0.0) + $k['selisih'];
        }
        $thMap[$y]['unit'] += $k['unit'];
        $thMap[$y]['kuartal_ada']++;
        $thMap[$y]['kuartal_akhir'] = (int) $k['kuartal'];
    }
    foreach ($thMap as &$tItem) {
        $tItem['realisasi_bertarget'] = ($tItem['target'] !== null && $tItem['selisih'] !== null)
            ? ($tItem['target'] + $tItem['selisih']) : null;
        $tItem['pencapaian'] = ($tItem['target'] !== null && $tItem['target'] > 0 && $tItem['selisih'] !== null)
            ? (($tItem['target'] + $tItem['selisih']) / $tItem['target']) : null;
    }
    unset($tItem);
    $perTahun = array_values($thMap);

    $penuh = array_values(array_filter($perTahun, fn($x) => $x['kuartal_ada'] === 4));
    $banding = null;
    if (count($penuh) >= 2) {
        [$a, $b] = array_slice($penuh, -2);
        $banding = [
            'tahun_lalu' => $a['tahun'],
            'tahun'      => $b['tahun'],
            'nilai_lalu' => $a['realisasi'],
            'nilai'      => $b['realisasi'],
            'naik'       => $a['realisasi'] > 0 ? ($b['realisasi'] - $a['realisasi']) / $a['realisasi'] : null
        ];
    }
    $akhir = end($perTahun);
    $ytd = null;
    if ($akhir && $akhir['kuartal_ada'] < 4) {
        $lalu = array_sum(array_map(
            fn($x) => $x['realisasi'],
            array_filter($perKuartal, fn($x) => $x['tahun'] == $akhir['tahun'] - 1 && $x['kuartal'] <= $akhir['kuartal_akhir'])
        ));
        $ytd = [
            'tahun'         => $akhir['tahun'],
            'kuartal_akhir' => $akhir['kuartal_akhir'],
            'nilai'         => $akhir['realisasi'],
            'nilai_lalu'    => $lalu,
            'naik'          => $lalu > 0 ? ($akhir['realisasi'] - $lalu) / $lalu : null
        ];
    }

    $wilayah = $q("SELECT w.grup_wilayah, w.nama_wilayah, w.kode_negara,
            COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
            SUM(f.target_penjualan) AS target,
            SUM(f.selisih_realisasi_target) AS selisih,
            COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $W AND f.wilayah_key <> -1
        GROUP BY w.grup_wilayah, w.nama_wilayah, w.kode_negara ORDER BY realisasi DESC", ['realisasi', 'target', 'selisih', 'unit']);
    foreach ($wilayah as &$wl) {
        $wl['realisasi_bertarget'] = ($wl['target'] !== null && $wl['selisih'] !== null) ? ($wl['target'] + $wl['selisih']) : null;
        $wl['pencapaian'] = ($wl['target'] !== null && $wl['target'] > 0 && $wl['selisih'] !== null)
            ? (($wl['target'] + $wl['selisih']) / $wl['target']) : null;
        $wl['porsi']      = $ringkasan['realisasi'] > 0 ? $wl['realisasi'] / $ringkasan['realisasi'] : null;
    }
    unset($wl);

    $subkategori = $q("SELECT p.kategori, p.sub_kategori AS subkategori,
            COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
            COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $W AND p.produk_key > 0 GROUP BY p.kategori, p.sub_kategori ORDER BY realisasi DESC", ['realisasi', 'unit']);

    $katMap = [];
    foreach ($subkategori as &$sk) {
        $sk['porsi'] = $ringkasan['realisasi'] > 0 ? $sk['realisasi'] / $ringkasan['realisasi'] : null;
        $sk['rata_per_unit'] = $sk['unit'] > 0 ? $sk['realisasi'] / $sk['unit'] : null;
        $kName = $sk['kategori'];
        $katMap[$kName] = $katMap[$kName] ?? ['kategori' => $kName, 'realisasi' => 0.0, 'unit' => 0.0];
        $katMap[$kName]['realisasi'] += $sk['realisasi'];
        $katMap[$kName]['unit']      += $sk['unit'];
    }
    unset($sk);
    foreach ($katMap as &$km) {
        $km['porsi'] = $ringkasan['realisasi'] > 0 ? $km['realisasi'] / $ringkasan['realisasi'] : null;
        $km['rata_per_unit'] = $km['unit'] > 0 ? $km['realisasi'] / $km['unit'] : null;
    }
    unset($km);
    $kategori = array_values($katMap);
    usort($kategori, fn($a, $b) => $b['realisasi'] <=> $a['realisasi']);

    // Atribut baru dim_produk (CR-02): Model produk terlaris
    $modelProduk = $q("SELECT p.model, p.kategori,
            COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
            COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $W AND p.produk_key > 0
        GROUP BY p.model, p.kategori
        ORDER BY realisasi DESC
        LIMIT 10", ['realisasi', 'unit']);
    foreach ($modelProduk as &$mp) {
        $mp['porsi'] = $ringkasan['realisasi'] > 0 ? $mp['realisasi'] / $ringkasan['realisasi'] : null;
        $mp['rata_per_unit'] = $mp['unit'] > 0 ? $mp['realisasi'] / $mp['unit'] : null;
    }
    unset($mp);

    $salesPerson = $q("SELECT s.business_entity_id AS sales_person_id,
            MAX(s.nama_lengkap) AS nama_lengkap,
            MAX(s.jabatan) AS jabatan,
            MAX(s.nama_manager) AS nama_manager,
            MAX(s.komisi_pct) AS komisi_pct,
            COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
            SUM(f.target_penjualan) AS target,
            SUM(f.selisih_realisasi_target) AS selisih,
            COALESCE(SUM(f.jumlah_terjual), 0) AS unit,
            COUNT(DISTINCT CASE WHEN f.produk_key = -2 AND f.target_penjualan IS NOT NULL THEN f.tanggal_kuartal_key END) AS kuartal_bertarget,
            COUNT(DISTINCT CASE WHEN f.produk_key = -2 AND f.target_penjualan IS NOT NULL AND f.selisih_realisasi_target >= 0 THEN f.tanggal_kuartal_key END) AS kuartal_tercapai
        " . BASE_FROM . " $W AND f.sales_person_key <> -1
        GROUP BY s.business_entity_id ORDER BY realisasi DESC",
        ['sales_person_id', 'komisi_pct', 'realisasi', 'target', 'selisih', 'unit', 'kuartal_bertarget', 'kuartal_tercapai']);
    foreach ($salesPerson as &$sp) {
        $sp['realisasi_bertarget'] = ($sp['target'] !== null && $sp['selisih'] !== null) ? ($sp['target'] + $sp['selisih']) : null;
        $sp['pencapaian'] = ($sp['target'] !== null && $sp['target'] > 0 && $sp['selisih'] !== null)
            ? (($sp['target'] + $sp['selisih']) / $sp['target']) : null;
        $sp['rata_per_unit'] = $sp['unit'] > 0 ? $sp['realisasi'] / $sp['unit'] : null;
    }
    unset($sp);

    // Atribut baru dim_sales_person (CR-02): Agregasi Hierarki Berdasarkan Manajer
    $manajer = $q("SELECT s.manager_id, s.nama_manager,
            COUNT(DISTINCT s.business_entity_id) AS jumlah_anggota,
            COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
            SUM(f.target_penjualan) AS target,
            SUM(f.selisih_realisasi_target) AS selisih,
            COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $W AND f.sales_person_key <> -1
        GROUP BY s.manager_id, s.nama_manager
        ORDER BY realisasi DESC", ['manager_id', 'jumlah_anggota', 'realisasi', 'target', 'selisih', 'unit']);
    foreach ($manajer as &$mn) {
        $mn['realisasi_bertarget'] = ($mn['target'] !== null && $mn['selisih'] !== null) ? ($mn['target'] + $mn['selisih']) : null;
        $mn['pencapaian'] = ($mn['target'] !== null && $mn['target'] > 0 && $mn['selisih'] !== null)
            ? (($mn['target'] + $mn['selisih']) / $mn['target']) : null;
        $mn['porsi'] = $ringkasan['realisasi'] > 0 ? $mn['realisasi'] / $ringkasan['realisasi'] : null;
    }
    unset($mn);

    $kualitas = $q("SELECT COUNT(*) AS total_baris,
            SUM(CASE WHEN p.produk_key = -2 THEN 1 ELSE 0 END) AS baris_target,
            SUM(CASE WHEN p.produk_key > 0 THEN 1 ELSE 0 END) AS baris_realisasi,
            SUM(CASE WHEN f.tanggal_kuartal_key = -1 THEN 1 ELSE 0 END) AS tgl_unknown,
            SUM(CASE WHEN f.wilayah_key = -1 THEN 1 ELSE 0 END) AS wilayah_unknown,
            SUM(CASE WHEN f.produk_key = -1 THEN 1 ELSE 0 END) AS produk_unknown,
            SUM(CASE WHEN f.sales_person_key = -1 THEN 1 ELSE 0 END) AS sales_unknown
        FROM fact_kinerja_sales_v2 f JOIN dim_produk p ON p.produk_key = f.produk_key",
        ['total_baris', 'baris_target', 'baris_realisasi', 'tgl_unknown', 'wilayah_unknown', 'produk_unknown', 'sales_unknown'])[0];

    $kualitas['sales_berversi_scd2'] = (int) queryAll($db,
        "SELECT COUNT(*) AS n FROM (SELECT business_entity_id FROM dim_sales_person WHERE sales_person_key <> -1 GROUP BY business_entity_id HAVING COUNT(*) > 1) x")[0]['n'];
    $kualitas['kuartal_tanpa_target'] = (int) queryAll($db,
        "SELECT COUNT(*) AS n FROM (SELECT t.tahun, t.kuartal FROM fact_kinerja_sales_v2 f JOIN dim_tanggal t ON t.tanggal_key = f.tanggal_kuartal_key GROUP BY t.tahun, t.kuartal HAVING COALESCE(SUM(f.target_penjualan), 0) = 0) y")[0]['n'];

    return [
        'ringkasan'    => $ringkasan,
        'per_kuartal'  => $perKuartal,
        'per_tahun'    => $perTahun,
        'banding'      => $banding,
        'ytd'          => $ytd,
        'wilayah'      => $wilayah,
        'kategori'     => $kategori,
        'subkategori'  => $subkategori,
        'model_produk' => $modelProduk,
        'sales_person' => $salesPerson,
        'manajer'      => $manajer,
        'kualitas'     => $kualitas,
    ];
}

function getPenjelajah(PDO $db, ?int $tahun, ?string $wilayah, ?string $kategori): array {
    [$w, $p] = buildFilter($tahun, $wilayah, $kategori, false);
    $w .= ' AND p.produk_key > 0';
    $cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';
    if ($cari !== '') {
        $w .= ' AND (s.nama_lengkap LIKE :cari OR s.nama_manager LIKE :cari OR p.nama_produk LIKE :cari OR p.model LIKE :cari)';
        $p[':cari'] = '%' . $cari . '%';
    }
    $per = 15;
    $hal = isset($_GET['hal']) && ctype_digit($_GET['hal']) ? max(1, (int) $_GET['hal']) : 1;
    $off = ($hal - 1) * $per;
    $total = (int) queryAll($db, "SELECT COUNT(*) AS n " . BASE_FROM . " $w", $p)[0]['n'];
    $rows  = castNumeric(queryAll($db,
        "SELECT t.tahun, t.kuartal, w.nama_wilayah, s.nama_lengkap, s.nama_manager,
                p.kategori, p.model, p.warna, p.nama_produk, f.jumlah_terjual, f.realisasi_penjualan
         " . BASE_FROM . " $w ORDER BY t.tahun DESC, t.kuartal DESC, f.realisasi_penjualan DESC LIMIT $per OFFSET $off", $p),
        ['tahun', 'kuartal', 'jumlah_terjual', 'realisasi_penjualan']);
    return ['total' => $total, 'hal' => $hal, 'per_hal' => $per, 'rows' => $rows];
}

/**
 * Klasifikasi status pencapaian target secara dinamis (CR-02, tanpa dim_kategori_kinerja).
 */
function klasifikasiStatusDinamis(?float $realisasi, ?float $target, ?float $selisih = null): array {
    $r = $realisasi ?? 0.0;
    if ($target === null || $target <= 0.0) {
        if ($r > 0.0) {
            return ['kode' => 'TANPA_TARGET', 'nama' => 'Tanpa Target'];
        }
        return ['kode' => 'UNKNOWN', 'nama' => 'Tidak diketahui'];
    }
    if ($r <= 0.0) {
        return ['kode' => 'TARGET_SAJA', 'nama' => 'Target Tanpa Realisasi'];
    }
    $s = $selisih ?? ($r - $target);
    if ($s >= 0.0) {
        return ['kode' => 'TERCAPAI', 'nama' => 'Tercapai'];
    }
    return ['kode' => 'BELUM_TERCAPAI', 'nama' => 'Belum Tercapai'];
}

function getEksplorasiLanjut(PDO $db): array {
    $tahun    = isset($_GET['tahun']) && ctype_digit($_GET['tahun']) ? (int) $_GET['tahun'] : null;
    $wilayah  = isset($_GET['wilayah']) && $_GET['wilayah'] !== '' ? $_GET['wilayah'] : null;
    $kategori = isset($_GET['kategori']) && $_GET['kategori'] !== '' ? $_GET['kategori'] : null;

    // P6: Pareto Salesperson (Realisasi terurut + % kumulatif)
    [$w6, $p6] = buildFilter($tahun, $wilayah, $kategori, false);
    $w6 .= ' AND p.produk_key > 0 AND f.sales_person_key <> -1';
    $p6Rows = castNumeric(queryAll($db, "
        SELECT s.business_entity_id AS sales_id,
               MAX(s.nama_lengkap) AS nama_lengkap,
               MAX(s.jabatan) AS jabatan,
               COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
               COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $w6
        GROUP BY s.business_entity_id
        ORDER BY realisasi DESC
    ", $p6), ['sales_id', 'realisasi', 'unit']);

    $totalP6 = array_sum(array_column($p6Rows, 'realisasi'));
    $kumulatif = 0.0;
    foreach ($p6Rows as &$r6) {
        $kumulatif += $r6['realisasi'];
        $r6['porsi_pct'] = $totalP6 > 0 ? ($r6['realisasi'] / $totalP6) * 100 : 0.0;
        $r6['kumulatif_pct'] = $totalP6 > 0 ? ($kumulatif / $totalP6) * 100 : 0.0;
    }
    unset($r6);

    // P7: Waterfall YoY per Sub-Kategori Produk (periode kuartal yang setara)
    $tahunList = array_map(fn($r) => (int) $r['tahun'],
        queryAll($db, "SELECT DISTINCT t.tahun " . BASE_FROM . " WHERE f.tanggal_kuartal_key <> -1 ORDER BY t.tahun"));
    $thCur = $tahun ?? (end($tahunList) ?: 2014);
    $thPrev = $thCur - 1;

    $qAvail = array_map(fn($r) => (int) $r['kuartal'],
        queryAll($db, "SELECT DISTINCT t.kuartal " . BASE_FROM . " WHERE f.tanggal_kuartal_key <> -1 AND t.tahun = :th ORDER BY t.kuartal", [':th' => $thCur]));
    if (empty($qAvail)) { $qAvail = [1, 2, 3, 4]; }
    $inQ = implode(',', $qAvail);

    $w7 = ["f.tanggal_kuartal_key <> -1", "p.produk_key > 0", "t.tahun IN ($thPrev, $thCur)", "t.kuartal IN ($inQ)"];
    $p7 = [];
    if ($wilayah !== null) { $w7[] = 'w.nama_wilayah = :wilayah'; $p7[':wilayah'] = $wilayah; }
    if ($kategori !== null) { $w7[] = 'p.kategori = :kategori'; $p7[':kategori'] = $kategori; }

    $raw7 = castNumeric(queryAll($db, "
        SELECT p.kategori, p.sub_kategori, t.tahun,
               COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi
        " . BASE_FROM . "
        WHERE " . implode(' AND ', $w7) . "
        GROUP BY p.kategori, p.sub_kategori, t.tahun
    ", $p7), ['tahun', 'realisasi']);

    $subMap = [];
    $totPrev = 0.0;
    $totCur = 0.0;
    foreach ($raw7 as $r7) {
        $sk = $r7['sub_kategori'];
        if (!isset($subMap[$sk])) {
            $subMap[$sk] = ['kategori' => $r7['kategori'], 'sub_kategori' => $sk, 'prev' => 0.0, 'cur' => 0.0];
        }
        if ((int) $r7['tahun'] === $thPrev) {
            $subMap[$sk]['prev'] += $r7['realisasi'];
            $totPrev += $r7['realisasi'];
        } else {
            $subMap[$sk]['cur'] += $r7['realisasi'];
            $totCur += $r7['realisasi'];
        }
    }
    $deltas = array_values($subMap);
    foreach ($deltas as &$d7) {
        $d7['delta'] = $d7['cur'] - $d7['prev'];
    }
    unset($d7);
    usort($deltas, fn($a, $b) => abs($b['delta']) <=> abs($a['delta']));

    // P8: Sebaran Status Ketercapaian Kuota per Wilayah (tetap tampilkan semua wilayah agar cross-filter hanya menonjolkan yang dipilih)
    [$w8, $p8] = buildFilter($tahun, null, $kategori, true);
    $w8 .= ' AND f.wilayah_key <> -1 AND f.sales_person_key <> -1';
    $raw8 = queryAll($db, "
        SELECT w.grup_wilayah, w.nama_wilayah, t.tahun, t.kuartal, s.business_entity_id,
               COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
               SUM(f.target_penjualan) AS target_raw,
               SUM(f.selisih_realisasi_target) AS selisih_raw
        " . BASE_FROM . " $w8
        GROUP BY w.grup_wilayah, w.nama_wilayah, t.tahun, t.kuartal, s.business_entity_id
    ", $p8);

    $wilDist = [];
    foreach ($raw8 as $r8) {
        $nw = $r8['nama_wilayah'];
        if (!isset($wilDist[$nw])) {
            $wilDist[$nw] = [
                'grup_wilayah' => $r8['grup_wilayah'],
                'nama_wilayah' => $nw,
                'tercapai' => 0,
                'belum_tercapai' => 0,
                'tanpa_target' => 0,
                'total_slice' => 0
            ];
        }
        $real = (float) $r8['realisasi'];
        $targ = $r8['target_raw'] !== null ? (float) $r8['target_raw'] : null;
        $sel  = ($kategori === null && $r8['selisih_raw'] !== null) ? (float) $r8['selisih_raw'] : null;
        $kl = klasifikasiStatusDinamis($real, $targ, $sel);
        if ($kl['kode'] === 'TERCAPAI') $wilDist[$nw]['tercapai']++;
        elseif ($kl['kode'] === 'BELUM_TERCAPAI') $wilDist[$nw]['belum_tercapai']++;
        else $wilDist[$nw]['tanpa_target']++;
        $wilDist[$nw]['total_slice']++;
    }
    $p8Rows = array_values($wilDist);
    foreach ($p8Rows as &$wRow) {
        $tot = max(1, $wRow['total_slice']);
        $wRow['pct_tercapai'] = ($wRow['tercapai'] / $tot) * 100;
        $wRow['pct_belum']    = ($wRow['belum_tercapai'] / $tot) * 100;
        $wRow['pct_tanpa']    = ($wRow['tanpa_target'] / $tot) * 100;
    }
    unset($wRow);
    usort($p8Rows, fn($a, $b) => $b['pct_tercapai'] <=> $a['pct_tercapai']);

    // P9: Arus Penjualan (tetap tampilkan semua kategori agar klik kategori di Sankey hanya menonjolkan kategori terpilih)
    [$w9, $p9] = buildFilter($tahun, $wilayah, null, false);
    $w9 .= ' AND p.produk_key > 0 AND f.wilayah_key <> -1';
    $p9Rows = castNumeric(queryAll($db, "
        SELECT w.grup_wilayah, p.kategori, p.sub_kategori,
               COALESCE(SUM(f.realisasi_penjualan), 0) AS nilai
        " . BASE_FROM . " $w9
        GROUP BY w.grup_wilayah, p.kategori, p.sub_kategori
        HAVING nilai > 0
        ORDER BY nilai DESC
    ", $p9), ['nilai']);

    // P10: Analisis Atribut Baru CR-02 (Kinerja Tim per Manajer + Top Model Produk)
    [$w10m, $p10m] = buildFilter($tahun, $wilayah, $kategori, true);
    $w10m .= ' AND f.sales_person_key <> -1';
    $manajerRows = castNumeric(queryAll($db, "
        SELECT s.manager_id, s.nama_manager,
               COUNT(DISTINCT s.business_entity_id) AS jml_sales,
               COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
               SUM(f.target_penjualan) AS target,
               SUM(f.selisih_realisasi_target) AS selisih,
               COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $w10m
        GROUP BY s.manager_id, s.nama_manager
        ORDER BY realisasi DESC
    ", $p10m), ['manager_id', 'jml_sales', 'realisasi', 'target', 'selisih', 'unit']);
    foreach ($manajerRows as &$mr) {
        $mr['pencapaian'] = ($mr['target'] !== null && $mr['target'] > 0 && $mr['selisih'] !== null)
            ? (($mr['target'] + $mr['selisih']) / $mr['target']) : null;
    }
    unset($mr);

    [$w10p, $p10p] = buildFilter($tahun, $wilayah, $kategori, false);
    $w10p .= ' AND p.produk_key > 0';
    $modelRows = castNumeric(queryAll($db, "
        SELECT p.model, p.kategori,
               GROUP_CONCAT(DISTINCT p.warna ORDER BY p.warna SEPARATOR ', ') AS daftar_warna,
               COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
               COALESCE(SUM(f.jumlah_terjual), 0) AS unit
        " . BASE_FROM . " $w10p
        GROUP BY p.model, p.kategori
        ORDER BY realisasi DESC
        LIMIT 10
    ", $p10p), ['realisasi', 'unit']);

    return [
        'p6_pareto'     => $p6Rows,
        'p7_waterfall'  => [
            'tahun_prev'   => $thPrev,
            'tahun_cur'    => $thCur,
            'kuartal_list' => $qAvail,
            'total_prev'   => $totPrev,
            'total_cur'    => $totCur,
            'items'        => $deltas
        ],
        'p8_distribusi' => $p8Rows,
        'p9_arus'       => $p9Rows,
        'p10_manajer'   => $manajerRows,
        'p10_model'     => $modelRows,
    ];
}

$q = $_GET['q'] ?? '';
switch ($q) {
    case 'tahun':
        $rows = queryAll($db, "SELECT DISTINCT t.tahun " . BASE_FROM . " WHERE f.tanggal_kuartal_key <> -1 ORDER BY t.tahun");
        echo json_encode(array_map(fn($r) => (int) $r['tahun'], $rows));
        break;

    case 'wilayah':
        echo json_encode(queryAll($db, "SELECT DISTINCT w.nama_wilayah, w.grup_wilayah " . BASE_FROM . " WHERE f.wilayah_key <> -1 ORDER BY w.nama_wilayah"));
        break;

    case 'kategori':
        [$w, $p] = buildFilter($tahun, $wilayah, null, false, $kuartal);
        $w .= ' AND p.produk_key > 0';
        echo json_encode(castNumeric(queryAll($db, "SELECT p.kategori, COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi, COALESCE(SUM(f.jumlah_terjual), 0) AS unit " . BASE_FROM . " $w GROUP BY p.kategori ORDER BY realisasi DESC", $p), ['realisasi', 'unit']));
        break;

    case 'kpi':
        $qRange = $kuartal !== null ? [$kuartal, $kuartal] : null;
        $out = ['sekarang' => hitungKpi($db, $tahun, $wilayah, $kategori, $qRange)];
        if ($tahun !== null) {
            if ($kuartal !== null) {
                $range = [$kuartal, $kuartal];
                $out['periode'] = ['kuartal_awal' => $kuartal, 'kuartal_akhir' => $kuartal, 'parsial' => true, 'spesifik' => true];
                $out['tahun_lalu'] = hitungKpi($db, $tahun - 1, $wilayah, $kategori, $range);
            } else {
                $r = queryAll($db, "SELECT MIN(t.kuartal) AS k1, MAX(t.kuartal) AS k2 " . BASE_FROM . " WHERE f.tanggal_kuartal_key <> -1 AND t.tahun = :tahun", [':tahun' => $tahun])[0];
                $range = [(int) $r['k1'], (int) $r['k2']];
                $out['periode'] = ['kuartal_awal' => $range[0], 'kuartal_akhir' => $range[1], 'parsial' => $range !== [1, 4], 'spesifik' => false];
                $out['tahun_lalu'] = hitungKpi($db, $tahun - 1, $wilayah, $kategori, $range);
            }
        }
        echo json_encode($out);
        break;

    case 'tren':
        [$w, $p] = buildFilter($tahun, $wilayah, $kategori, true, $kuartal);
        $rows = castNumeric(queryAll($db, "SELECT t.tahun, t.kuartal,
                COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
                SUM(f.target_penjualan) AS target,
                SUM(f.selisih_realisasi_target) AS selisih
            " . BASE_FROM . " $w GROUP BY t.tahun, t.kuartal ORDER BY t.tahun, t.kuartal", $p),
            ['tahun', 'kuartal', 'realisasi', 'target', 'selisih']);
        foreach ($rows as &$r) {
            $r['pencapaian'] = ($r['target'] !== null && $r['target'] > 0 && $r['selisih'] !== null)
                ? (($r['target'] + $r['selisih']) / $r['target']) : null;
        }
        echo json_encode($rows);
        break;

    case 'wilayah_kinerja':
        [$w, $p] = buildFilter($tahun, null, $kategori, true, $kuartal);
        $w .= ' AND f.wilayah_key <> -1';
        $rows = castNumeric(queryAll($db, "SELECT w.nama_wilayah, w.grup_wilayah,
                COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
                SUM(f.target_penjualan) AS target,
                SUM(f.selisih_realisasi_target) AS selisih
            " . BASE_FROM . " $w GROUP BY w.nama_wilayah, w.grup_wilayah ORDER BY realisasi DESC", $p),
            ['realisasi', 'target', 'selisih']);
        foreach ($rows as &$r) {
            $r['pencapaian'] = ($r['target'] !== null && $r['target'] > 0 && $r['selisih'] !== null)
                ? (($r['target'] + $r['selisih']) / $r['target']) : null;
        }
        echo json_encode($rows);
        break;

    case 'sales_ranking':
        // P3: Peringkat pencapaian target salesperson & frekuensi kuartal tercapai (tanpa dim_kategori_kinerja)
        [$w, $p] = buildFilter($tahun, $wilayah, $kategori, true, $kuartal);
        $w .= ' AND f.sales_person_key <> -1';
        $rows = castNumeric(queryAll($db, "SELECT s.business_entity_id AS sales_person_id,
                MAX(s.nama_lengkap) AS nama_lengkap,
                MAX(s.jabatan) AS jabatan,
                MAX(s.nama_manager) AS nama_manager,
                COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi,
                SUM(f.target_penjualan) AS target,
                SUM(f.selisih_realisasi_target) AS selisih,
                COUNT(DISTINCT CASE WHEN f.produk_key = -2 AND f.target_penjualan IS NOT NULL THEN f.tanggal_kuartal_key END) AS kuartal_bertarget,
                COUNT(DISTINCT CASE WHEN f.produk_key = -2 AND f.target_penjualan IS NOT NULL AND f.selisih_realisasi_target >= 0 THEN f.tanggal_kuartal_key END) AS kuartal_tercapai
            " . BASE_FROM . " $w
            GROUP BY s.business_entity_id
            HAVING SUM(f.target_penjualan) IS NOT NULL OR SUM(f.realisasi_penjualan) > 0", $p),
            ['sales_person_id', 'realisasi', 'target', 'selisih', 'kuartal_bertarget', 'kuartal_tercapai']);
        foreach ($rows as &$r) {
            $r['pencapaian'] = ($r['target'] !== null && $r['target'] > 0 && $r['selisih'] !== null)
                ? (($r['target'] + $r['selisih']) / $r['target']) : null;
        }
        unset($r);
        usort($rows, fn($a, $b) => ($b['pencapaian'] ?? -1) <=> ($a['pencapaian'] ?? -1));
        echo json_encode($rows);
        break;

    case 'unit_vs_realisasi':
        // P4A: Volume unit terjual vs realisasi finansial & rata-rata per unit (selaras SQL Q4A)
        [$w, $p] = buildFilter($tahun, $wilayah, $kategori, false, $kuartal);
        $w .= ' AND f.sales_person_key <> -1 AND f.produk_key > 0';
        $rows = castNumeric(queryAll($db, "WITH base AS (
                SELECT t.tahun, w.nama_wilayah, s.business_entity_id,
                       MAX(s.nama_lengkap) AS nama_lengkap,
                       SUM(f.jumlah_terjual) AS unit_terjual,
                       SUM(f.realisasi_penjualan) AS realisasi
                " . BASE_FROM . " $w
                GROUP BY t.tahun, w.nama_wilayah, s.business_entity_id
            ),
            urut AS (
                SELECT base.*,
                       ROW_NUMBER() OVER (PARTITION BY tahun, nama_wilayah ORDER BY unit_terjual DESC) AS n_unit,
                       ROW_NUMBER() OVER (PARTITION BY tahun, nama_wilayah ORDER BY realisasi DESC) AS n_real
                FROM base
            )
            SELECT business_entity_id AS sales_person_id,
                   nama_lengkap,
                   SUM(unit_terjual) AS unit_terjual,
                   SUM(realisasi) AS realisasi,
                   ROUND(SUM(realisasi) / NULLIF(SUM(unit_terjual), 0), 2) AS realisasi_per_unit,
                   SUM(n_unit = 1) AS periode_unit_terbanyak,
                   SUM(n_real = 1) AS periode_realisasi_tertinggi,
                   SUM(n_unit = 1 AND n_real = 1) AS periode_keduanya,
                   CASE WHEN SUM(n_unit = 1) = 0 THEN '-'
                        WHEN SUM(n_unit = 1 AND n_real = 1) = SUM(n_unit = 1) THEN 'SELALU SAMA'
                        ELSE 'TIDAK SELALU' END AS status_selalu_sama
            FROM urut
            GROUP BY business_entity_id, nama_lengkap
            ORDER BY unit_terjual DESC", $p),
            ['sales_person_id', 'unit_terjual', 'realisasi', 'realisasi_per_unit', 'periode_unit_terbanyak', 'periode_realisasi_tertinggi', 'periode_keduanya']);
        echo json_encode($rows);
        break;

    case 'produk_top':
        [$w, $p] = buildFilter($tahun, $wilayah, $kategori, false, $kuartal);
        $w .= ' AND p.produk_key > 0';
        echo json_encode(castNumeric(queryAll($db, "SELECT p.product_id AS produk_id, p.nama_produk, p.kategori, p.model, COALESCE(SUM(f.realisasi_penjualan), 0) AS realisasi, COALESCE(SUM(f.jumlah_terjual), 0) AS unit " . BASE_FROM . " $w GROUP BY p.product_id, p.nama_produk, p.kategori, p.model ORDER BY realisasi DESC LIMIT 10", $p), ['produk_id', 'realisasi', 'unit']));
        break;

    case 'komisi':
        // P5: Hubungan kelompok tingkat komisi dengan frekuensi kuartal tercapai & rata-rata selisih (selaras SQL Q5)
        [$w, $p] = buildFilter($tahun, $wilayah, $kategori, true, $kuartal);
        $w .= ' AND f.produk_key = -2 AND f.target_penjualan IS NOT NULL AND f.sales_person_key <> -1';
        $rows = castNumeric(queryAll($db, "WITH dasar_kuartal AS (
                SELECT s.business_entity_id, s.komisi_pct, s.bonus, f.selisih_realisasi_target,
                       CASE WHEN f.selisih_realisasi_target >= 0 THEN 1 ELSE 0 END AS is_tercapai
                " . BASE_FROM . " $w
            )
            SELECT komisi_pct,
                   CONCAT(ROUND(komisi_pct * 100, 2), '%') AS label_komisi,
                   COUNT(DISTINCT business_entity_id) AS jml_salesperson,
                   COUNT(*) AS jml_kuartal_bertarget,
                   SUM(is_tercapai) AS jml_kuartal_tercapai,
                   COUNT(*) - SUM(is_tercapai) AS jml_kuartal_belum_tercapai,
                   ROUND(100.0 * SUM(is_tercapai) / COUNT(*), 2) AS persen_tercapai,
                   ROUND(AVG(selisih_realisasi_target), 2) AS rata_rata_selisih,
                   ROUND(AVG(bonus), 2) AS rata_rata_bonus
            FROM dasar_kuartal
            GROUP BY komisi_pct
            ORDER BY persen_tercapai DESC, rata_rata_selisih DESC", $p),
            ['komisi_pct', 'jml_salesperson', 'jml_kuartal_bertarget', 'jml_kuartal_tercapai', 'jml_kuartal_belum_tercapai', 'persen_tercapai', 'rata_rata_selisih', 'rata_rata_bonus']);
        echo json_encode($rows);
        break;

    case 'analisis':
        echo json_encode(getAnalisis($db));
        break;

    case 'penjelajah':
        echo json_encode(getPenjelajah($db, $tahun, $wilayah, $kategori));
        break;

    case 'eksplorasi_lanjut':
        echo json_encode(getEksplorasiLanjut($db));
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Parameter q tidak valid']);
}
