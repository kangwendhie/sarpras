<?php
declare(strict_types=1);

final class LaporanController
{
    /** Filter laporan pengajuan. Kajur otomatis dibatasi pada jurusannya. */
    private static function filter(): array
    {
        $u = user();
        $f = [
            'periode_id' => (string)query('periode_id'),
            'jenis'      => (string)query('jenis'),
            'jurusan_id' => (string)query('jurusan_id'),
            'status'     => (string)query('status'),
            'dari'       => (string)query('dari'),
            'sampai'     => (string)query('sampai'),
        ];
        if ($u['role'] === 'kajur') {
            $f['jenis'] = 'jurusan';
            $f['jurusan_id'] = (string)$u['jurusan_id'];
        }
        $where = ["p.status <> 'draft'"];
        $params = [];
        if ($f['periode_id'] !== '') {
            $where[] = 'p.periode_id = ?';
            $params[] = (int)$f['periode_id'];
        }
        if (isset(JENIS_PENGAJUAN[$f['jenis']])) {
            $where[] = 'p.jenis = ?';
            $params[] = $f['jenis'];
        }
        if ($f['jurusan_id'] !== '') {
            $where[] = 'p.jurusan_id = ?';
            $params[] = (int)$f['jurusan_id'];
        }
        if (isset(STATUS_PENGAJUAN[$f['status']]) && $f['status'] !== 'draft') {
            $where[] = 'p.status = ?';
            $params[] = $f['status'];
        } elseif ($f['status'] === 'proses') {
            $where[] = "p.status IN ('menunggu_kajur', 'menunggu_sarpras')";
        } elseif ($f['status'] === 'disetujui_semua') {
            $where[] = "p.status IN ('disetujui', 'direalisasi')";
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['dari'])) {
            $where[] = 'p.tanggal_diajukan >= ?';
            $params[] = $f['dari'] . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['sampai'])) {
            $where[] = 'p.tanggal_diajukan <= ?';
            $params[] = $f['sampai'] . ' 23:59:59';
        }
        return [implode(' AND ', $where), $params, $f];
    }

    /** Uraian filter untuk judul cetak. */
    private static function uraianFilter(array $f): array
    {
        $out = [];
        if ($f['periode_id'] !== '') {
            $out['Periode'] = (string)DB::val('SELECT nama FROM periode WHERE id = ?', [(int)$f['periode_id']]);
        }
        if (isset(JENIS_PENGAJUAN[$f['jenis']])) {
            $out['Jenis'] = JENIS_PENGAJUAN[$f['jenis']];
        }
        if ($f['jurusan_id'] !== '') {
            $out['Jurusan'] = (string)DB::val('SELECT nama FROM jurusan WHERE id = ?', [(int)$f['jurusan_id']]);
        }
        if ($f['status'] !== '') {
            $out['Status'] = match ($f['status']) {
                'proses' => 'Sedang diverifikasi',
                'disetujui_semua' => 'Disetujui & direalisasi',
                'semua' => 'Semua (kecuali draft)',
                default => status_label($f['status']),
            };
        }
        if ($f['dari'] !== '' || $f['sampai'] !== '') {
            $out['Tanggal diajukan'] = ($f['dari'] ? tgl($f['dari']) : '…') . ' s.d. ' . ($f['sampai'] ? tgl($f['sampai']) : '…');
        }
        return $out;
    }

    /** Pejabat penanda tangan. */
    public static function pejabat(string $role): array
    {
        if ($role === 'kepsek' && setting('kepsek_nama') !== '') {
            return ['nama' => setting('kepsek_nama'), 'nip' => setting('kepsek_nip')];
        }
        if ($role === 'kajur' && has_role('kajur')) {
            return ['nama' => user()['nama'], 'nip' => user()['nip']];
        }
        if (has_role($role)) {
            return ['nama' => user()['nama'], 'nip' => user()['nip']];
        }
        $r = DB::one('SELECT nama, nip FROM users WHERE role = ? AND aktif = 1 ORDER BY id LIMIT 1', [$role]);
        return $r ?? ['nama' => '', 'nip' => ''];
    }

    private static function guard(): void
    {
        require_role('kajur', ...ROLES_PIMPINAN);
    }

    private static function common(): array
    {
        return [
            'periodes' => DB::all('SELECT id, nama FROM periode ORDER BY batas_pengajuan DESC'),
            'jurusan'  => DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode'),
            'cetak'    => query('cetak') === '1',
        ];
    }

    public static function index(): void
    {
        self::guard();
        view('laporan/index', ['title' => 'Laporan'] + self::common());
    }

    /** Rekapitulasi seluruh pengajuan. */
    public static function rekap(): void
    {
        self::guard();
        [$w, $params, $f] = self::filter();
        $rows = DB::all("SELECT p.*, u.nama AS pengaju_nama, u.nip AS pengaju_nip, j.kode AS jurusan_kode, j.nama AS jurusan_nama,
                                pr.nama AS periode_nama, k.nama AS kajur_nama, s.nama AS sarpras_nama,
                                (SELECT COUNT(*) FROM pengajuan_item it WHERE it.pengajuan_id = p.id) AS jumlah_item
                           FROM pengajuan p
                           JOIN users u ON u.id = p.pengaju_id
                           JOIN periode pr ON pr.id = p.periode_id
                           LEFT JOIN jurusan j ON j.id = p.jurusan_id
                           LEFT JOIN users k ON k.id = p.kajur_id
                           LEFT JOIN users s ON s.id = p.sarpras_id
                          WHERE $w ORDER BY p.tanggal_diajukan, p.id", $params);

        $perStatus = [];
        $total = ['n' => 0, 'diajukan' => 0.0, 'disetujui' => 0.0];
        foreach ($rows as $r) {
            $s = $r['status'];
            $perStatus[$s] ??= ['n' => 0, 'diajukan' => 0.0, 'disetujui' => 0.0];
            $perStatus[$s]['n']++;
            $perStatus[$s]['diajukan'] += (float)$r['total_diajukan'];
            $perStatus[$s]['disetujui'] += (float)$r['total_disetujui'];
            $total['n']++;
            $total['diajukan'] += (float)$r['total_diajukan'];
            $total['disetujui'] += (float)$r['total_disetujui'];
        }

        if (query('export') === 'csv') {
            $out = [];
            foreach ($rows as $i => $r) {
                $out[] = [$i + 1, $r['nomor'], $r['periode_nama'], substr((string)$r['tanggal_diajukan'], 0, 16), $r['pengaju_nama'], $r['pengaju_nip'],
                    JENIS_PENGAJUAN[$r['jenis']], $r['jurusan_kode'] ?: '', $r['unit'], $r['judul'], PRIORITAS[$r['prioritas']][0] ?? '',
                    $r['jumlah_item'], (float)$r['total_diajukan'], (float)$r['total_disetujui'], status_label($r['status']),
                    $r['kajur_nama'], substr((string)$r['tanggal_verifikasi_kajur'], 0, 16), $r['catatan_kajur'],
                    $r['sarpras_nama'], substr((string)$r['tanggal_verifikasi_sarpras'], 0, 16), $r['catatan_sarpras'],
                    substr((string)$r['tanggal_realisasi'], 0, 10)];
            }
            csv_download('rekap-pengajuan-' . date('Ymd') . '.csv', ['No', 'Nomor', 'Periode', 'Tanggal Diajukan', 'Pengaju', 'NIP', 'Jenis', 'Jurusan',
                'Unit', 'Judul', 'Prioritas', 'Jumlah Item', 'Total Diajukan', 'Total Disetujui', 'Status', 'Verifikator Kajur',
                'Tgl Verifikasi Kajur', 'Catatan Kajur', 'Verifikator Sarpras', 'Tgl Verifikasi Sarpras', 'Catatan Sarpras', 'Tgl Realisasi'], $out);
        }

        $c = self::common();
        view('laporan/rekap', ['title' => 'Rekapitulasi Pengajuan Belanja', 'rows' => $rows, 'perStatus' => $perStatus, 'total' => $total,
                'f' => $f, 'uraian' => self::uraianFilter($f), 'orientation' => 'landscape'] + $c, $c['cetak'] ? 'print' : 'app');
    }

    /** Rekap kebutuhan barang/alat (gabungan item seluruh pengajuan). */
    public static function barang(): void
    {
        self::guard();
        if (query('status') === '') {
            $_GET['status'] = 'disetujui_semua';
        }
        [$w, $params, $f] = self::filter();
        $items = DB::all("SELECT it.*, p.id AS pengajuan_id, p.nomor, p.status, p.jenis, p.unit, j.kode AS jurusan_kode
                            FROM pengajuan_item it
                            JOIN pengajuan p ON p.id = it.pengajuan_id
                            LEFT JOIN jurusan j ON j.id = p.jurusan_id
                           WHERE $w AND p.status <> 'dibatalkan' ORDER BY it.nama_barang", $params);
        $grup = [];
        foreach ($items as $it) {
            $key = mb_strtolower(preg_replace('/\s+/', ' ', trim($it['nama_barang']))) . '|' . mb_strtolower(trim($it['satuan']));
            $g = &$grup[$key];
            $g ??= ['nama' => $it['nama_barang'], 'jenis' => $it['jenis'], 'satuan' => $it['satuan'], 'diajukan' => 0, 'disetujui' => 0,
                'nilai_diajukan' => 0.0, 'nilai_disetujui' => 0.0, 'harga_min' => null, 'harga_max' => null, 'pengajuan' => [], 'pengguna' => []];
            $g['diajukan'] += (int)$it['jumlah'];
            $g['disetujui'] += (int)($it['jumlah_disetujui'] ?? 0);
            $g['nilai_diajukan'] += (int)$it['jumlah'] * (float)$it['harga_satuan'];
            $g['nilai_disetujui'] += (int)($it['jumlah_disetujui'] ?? 0) * (float)$it['harga_satuan'];
            $h = (float)$it['harga_satuan'];
            $g['harga_min'] = $g['harga_min'] === null ? $h : min($g['harga_min'], $h);
            $g['harga_max'] = $g['harga_max'] === null ? $h : max($g['harga_max'], $h);
            $g['pengajuan'][$it['nomor']] = true;
            $g['pengguna'][$it['jurusan_kode'] ?: ($it['unit'] ?: 'Umum')] = true;
            unset($g);
        }
        uasort($grup, static fn($a, $b) => $b['nilai_disetujui'] <=> $a['nilai_disetujui'] ?: $b['nilai_diajukan'] <=> $a['nilai_diajukan']);

        if (query('export') === 'csv') {
            $out = [];
            $i = 0;
            foreach ($grup as $g) {
                $out[] = [++$i, $g['nama'], JENIS_BARANG[$g['jenis']] ?? $g['jenis'], $g['satuan'], $g['diajukan'], $g['disetujui'],
                    $g['harga_min'], $g['harga_max'], $g['nilai_diajukan'], $g['nilai_disetujui'], count($g['pengajuan']),
                    implode(', ', array_keys($g['pengguna']))];
            }
            csv_download('rekap-barang-' . date('Ymd') . '.csv', ['No', 'Nama Barang/Alat', 'Jenis', 'Satuan', 'Jumlah Diajukan', 'Jumlah Disetujui',
                'Harga Terendah', 'Harga Tertinggi', 'Nilai Diajukan', 'Nilai Disetujui', 'Jumlah Pengajuan', 'Jurusan/Unit'], $out);
        }

        $c = self::common();
        view('laporan/barang', ['title' => 'Rekap Kebutuhan Barang & Alat', 'grup' => $grup, 'f' => $f,
                'uraian' => self::uraianFilter($f), 'orientation' => 'landscape'] + $c, $c['cetak'] ? 'print' : 'app');
    }

    /** Rekap per jurusan / unit. */
    public static function unit(): void
    {
        self::guard();
        [$w, $params, $f] = self::filter();
        $rows = DB::all("SELECT p.jenis, p.status, p.unit, p.total_diajukan, p.total_disetujui, j.kode AS jurusan_kode, j.nama AS jurusan_nama
                           FROM pengajuan p LEFT JOIN jurusan j ON j.id = p.jurusan_id WHERE $w", $params);
        $grup = ['jurusan' => [], 'umum' => []];
        foreach ($rows as $r) {
            $jenis = $r['jenis'] === 'jurusan' ? 'jurusan' : 'umum';
            $nama = $jenis === 'jurusan' ? ($r['jurusan_kode'] . ' — ' . $r['jurusan_nama']) : ($r['unit'] ?: 'Lainnya');
            $g = &$grup[$jenis][$nama];
            $g ??= ['n' => 0, 'proses' => 0, 'revisi' => 0, 'disetujui' => 0, 'ditolak' => 0, 'dibatalkan' => 0, 'nilai_diajukan' => 0.0, 'nilai_disetujui' => 0.0];
            $g['n']++;
            match ($r['status']) {
                'menunggu_kajur', 'menunggu_sarpras' => $g['proses']++,
                'revisi' => $g['revisi']++,
                'disetujui', 'direalisasi' => $g['disetujui']++,
                'ditolak' => $g['ditolak']++,
                'dibatalkan' => $g['dibatalkan']++,
                default => null,
            };
            if ($r['status'] !== 'dibatalkan') {
                $g['nilai_diajukan'] += (float)$r['total_diajukan'];
            }
            if (in_array($r['status'], ['disetujui', 'direalisasi'], true)) {
                $g['nilai_disetujui'] += (float)$r['total_disetujui'];
            }
            unset($g);
        }
        foreach ($grup as &$list) {
            ksort($list);
        }
        unset($list);

        $c = self::common();
        view('laporan/unit', ['title' => 'Rekap Pengajuan per Jurusan & Unit', 'grup' => $grup, 'f' => $f,
                'uraian' => self::uraianFilter($f)] + $c, $c['cetak'] ? 'print' : 'app');
    }

    /** Cetak lengkap satu pengajuan. */
    public static function detail(): void
    {
        $p = PengajuanService::find((int)query('id'));
        if (!$p || !PengajuanService::canView($p, user())) {
            abort(404, 'Pengajuan tidak ditemukan atau Anda tidak memiliki akses.');
        }
        view('laporan/detail', [
            'title'  => 'Pengajuan ' . $p['nomor'],
            'p'      => $p,
            'items'  => PengajuanService::items((int)$p['id']),
            'logs'   => PengajuanService::logs((int)$p['id']),
            'kepsek' => self::pejabat('kepsek'),
            'sarpras' => $p['sarpras_nama'] ? ['nama' => $p['sarpras_nama'], 'nip' => $p['sarpras_nip']] : self::pejabat('sarpras'),
        ], 'print');
    }

    /** Laporan / cetak inventaris. */
    public static function inventaris(): void
    {
        [$where, $params, $f] = InventarisController::filter();
        $rows = DB::all(InventarisController::baseSql($where), $params);
        $uraian = [];
        if ($f['kategori_id'] !== '') {
            $uraian['Kategori'] = (string)DB::val('SELECT nama FROM kategori WHERE id = ?', [(int)$f['kategori_id']]);
        }
        if ($f['lokasi_id'] !== '') {
            $uraian['Lokasi'] = (string)DB::val('SELECT nama FROM lokasi WHERE id = ?', [(int)$f['lokasi_id']]);
        }
        if ($f['jurusan_id'] !== '') {
            $uraian['Jurusan'] = $f['jurusan_id'] === '0' ? 'Umum' : (string)DB::val('SELECT nama FROM jurusan WHERE id = ?', [(int)$f['jurusan_id']]);
        }
        if (isset(JENIS_BARANG[$f['jenis']])) {
            $uraian['Jenis'] = JENIS_BARANG[$f['jenis']];
        }
        if ($f['kondisi'] !== '') {
            $uraian['Kondisi'] = $f['kondisi'] === 'rusak' ? 'Ada yang rusak' : 'Ada rusak berat';
        }
        if ($f['q'] !== '') {
            $uraian['Pencarian'] = $f['q'];
        }
        view('laporan/inventaris', ['title' => 'Laporan Data Inventaris', 'rows' => $rows, 'uraian' => $uraian,
            'orientation' => 'landscape', 'sarpras' => self::pejabat('sarpras'), 'kepsek' => self::pejabat('kepsek')], 'print');
    }
}
