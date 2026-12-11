<?php
declare(strict_types=1);

final class InventarisController
{
    public static function bolehKelola(): bool
    {
        return has_role('sarpras', 'admin');
    }

    /** Bangun WHERE dari filter GET. */
    public static function filter(): array
    {
        $where = ['1 = 1'];
        $params = [];
        $f = [
            'q'           => (string)query('q'),
            'kategori_id' => (string)query('kategori_id'),
            'lokasi_id'   => (string)query('lokasi_id'),
            'jurusan_id'  => (string)query('jurusan_id'),
            'jenis'       => (string)query('jenis'),
            'kondisi'     => (string)query('kondisi'),
        ];
        if ($f['q'] !== '') {
            $where[] = '(i.nama LIKE ? OR i.kode LIKE ? OR i.merk LIKE ? OR i.spesifikasi LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        foreach (['kategori_id', 'lokasi_id', 'jurusan_id'] as $k) {
            if ($f[$k] !== '') {
                if ($f[$k] === '0') {
                    $where[] = "i.$k IS NULL";
                } else {
                    $where[] = "i.$k = ?";
                    $params[] = (int)$f[$k];
                }
            }
        }
        if (isset(JENIS_BARANG[$f['jenis']])) {
            $where[] = 'i.jenis = ?';
            $params[] = $f['jenis'];
        }
        if ($f['kondisi'] === 'rusak') {
            $where[] = '(i.jumlah_rusak_ringan + i.jumlah_rusak_berat) > 0';
        } elseif ($f['kondisi'] === 'rusak_berat') {
            $where[] = 'i.jumlah_rusak_berat > 0';
        }
        return [implode(' AND ', $where), $params, $f];
    }

    public static function baseSql(string $where): string
    {
        return "SELECT i.*, k.nama AS kategori_nama, l.nama AS lokasi_nama, j.kode AS jurusan_kode, j.nama AS jurusan_nama,
                       (i.jumlah_baik + i.jumlah_rusak_ringan + i.jumlah_rusak_berat) AS jumlah_total
                  FROM inventaris i
                  LEFT JOIN kategori k ON k.id = i.kategori_id
                  LEFT JOIN lokasi l ON l.id = i.lokasi_id
                  LEFT JOIN jurusan j ON j.id = i.jurusan_id
                 WHERE $where ORDER BY i.nama, i.kode";
    }

    public static function index(): void
    {
        [$where, $params, $f] = self::filter();
        $sql = self::baseSql($where);

        if (query('export') === 'csv') {
            $rows = [];
            foreach (DB::all($sql, $params) as $n => $r) {
                $rows[] = [$n + 1, $r['kode'], $r['nama'], JENIS_BARANG[$r['jenis']] ?? $r['jenis'], $r['kategori_nama'], $r['merk'],
                    $r['spesifikasi'], $r['lokasi_nama'], $r['jurusan_kode'], $r['satuan'], $r['jumlah_baik'], $r['jumlah_rusak_ringan'],
                    $r['jumlah_rusak_berat'], $r['jumlah_total'], (float)$r['harga_satuan'], (float)$r['harga_satuan'] * (int)$r['jumlah_total'],
                    $r['tahun_perolehan'], $r['sumber_dana'], $r['keterangan']];
            }
            csv_download('inventaris-' . date('Ymd') . '.csv',
                ['No', 'Kode', 'Nama', 'Jenis', 'Kategori', 'Merk', 'Spesifikasi', 'Lokasi', 'Jurusan', 'Satuan', 'Baik', 'Rusak Ringan',
                    'Rusak Berat', 'Jumlah', 'Harga Satuan', 'Nilai', 'Tahun Perolehan', 'Sumber Dana', 'Keterangan'], $rows);
        }

        $count = "SELECT COUNT(*) FROM inventaris i WHERE $where";
        $pg = paginate($count, $sql, $params, 25);
        $sum = DB::one("SELECT COALESCE(SUM(i.jumlah_baik), 0) AS baik, COALESCE(SUM(i.jumlah_rusak_ringan), 0) AS rr,
                               COALESCE(SUM(i.jumlah_rusak_berat), 0) AS rb FROM inventaris i WHERE $where", $params);

        view('inventaris/index', [
            'title'    => 'Data Inventaris',
            'pg'       => $pg,
            'f'        => $f,
            'sum'      => $sum,
            'kategori' => DB::all('SELECT id, nama FROM kategori ORDER BY nama'),
            'lokasi'   => DB::all('SELECT id, nama FROM lokasi ORDER BY nama'),
            'jurusan'  => DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode'),
            'kelola'   => self::bolehKelola(),
        ]);
    }

    public static function lihat(): void
    {
        $id = (int)query('id');
        $row = DB::one(self::baseSql('i.id = ?'), [$id]);
        if (!$row) {
            abort(404, 'Data inventaris tidak ditemukan.');
        }
        $asal = null;
        if ($row['pengajuan_item_id']) {
            $asal = DB::one('SELECT p.id, p.nomor, p.judul FROM pengajuan_item it JOIN pengajuan p ON p.id = it.pengajuan_id WHERE it.id = ?',
                [$row['pengajuan_item_id']]);
        }
        view('inventaris/lihat', ['title' => 'Detail Inventaris', 'row' => $row, 'asal' => $asal, 'kelola' => self::bolehKelola(), 'qr' => true]);
    }

    public static function form(): void
    {
        require_role('sarpras', 'admin');
        $id = (int)query('id');
        $row = $id ? DB::one('SELECT * FROM inventaris WHERE id = ?', [$id]) : null;
        if ($id && !$row) {
            abort(404, 'Data inventaris tidak ditemukan.');
        }
        $errors = [];
        $data = $row ?? ['jenis' => 'barang', 'satuan' => 'unit', 'jumlah_baik' => 1, 'jumlah_rusak_ringan' => 0,
                'jumlah_rusak_berat' => 0, 'harga_satuan' => 0, 'tahun_perolehan' => date('Y')];

        if (is_post()) {
            $data = [
                'kode'                => (string)input('kode'),
                'nama'                => (string)input('nama'),
                'jenis'               => isset(JENIS_BARANG[input('jenis')]) ? input('jenis') : 'barang',
                'kategori_id'         => int_or_null(input('kategori_id')),
                'lokasi_id'           => int_or_null(input('lokasi_id')),
                'jurusan_id'          => int_or_null(input('jurusan_id')),
                'merk'                => input('merk') ?: null,
                'spesifikasi'         => input('spesifikasi') ?: null,
                'satuan'              => (string)input('satuan') ?: 'unit',
                'jumlah_baik'         => max(0, (int)input('jumlah_baik', 0)),
                'jumlah_rusak_ringan' => max(0, (int)input('jumlah_rusak_ringan', 0)),
                'jumlah_rusak_berat'  => max(0, (int)input('jumlah_rusak_berat', 0)),
                'harga_satuan'        => max(0, to_number(input('harga_satuan'))),
                'tahun_perolehan'     => int_or_null(input('tahun_perolehan')),
                'sumber_dana'         => input('sumber_dana') ?: null,
                'keterangan'          => input('keterangan') ?: null,
            ];
            if ($data['nama'] === '') {
                $errors['nama'] = 'Nama barang/alat wajib diisi.';
            }
            if ($data['kode'] === '') {
                $data['kode'] = $row['kode'] ?? PengajuanService::kodeInventarisBaru();
            } elseif (DB::val('SELECT 1 FROM inventaris WHERE kode = ? AND id <> ?', [$data['kode'], $id])) {
                $errors['kode'] = 'Kode inventaris sudah dipakai.';
            }
            if ($data['tahun_perolehan'] !== null && ($data['tahun_perolehan'] < 1950 || $data['tahun_perolehan'] > (int)date('Y') + 1)) {
                $errors['tahun_perolehan'] = 'Tahun perolehan tidak valid.';
            }
            if (!$errors) {
                $data['updated_at'] = now();
                if ($row) {
                    DB::update('inventaris', $data, 'id = ?', [$id]);
                    flash('success', 'Data inventaris berhasil diperbarui.');
                } else {
                    $data['created_at'] = now();
                    $id = DB::insert('inventaris', $data);
                    flash('success', 'Data inventaris berhasil ditambahkan.');
                }
                redirect('inventaris/lihat', ['id' => $id]);
            }
        }

        view('inventaris/form', [
            'title'    => $row ? 'Ubah Inventaris' : 'Tambah Inventaris',
            'row'      => $row,
            'data'     => $data,
            'errors'   => $errors,
            'kategori' => DB::all('SELECT id, nama FROM kategori ORDER BY nama'),
            'lokasi'   => DB::all('SELECT id, nama FROM lokasi ORDER BY nama'),
            'jurusan'  => DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode'),
        ]);
    }

    /** Halaman tujuan saat QR code barang dipindai. */
    public static function scan(): void
    {
        $id = (int)query('id');
        $row = DB::one(self::baseSql('i.id = ?'), [$id]);
        if (!$row) {
            abort(404, 'Barang dengan QR code ini tidak ditemukan di data inventaris.');
        }
        if (user()) {
            redirect('inventaris/lihat', ['id' => $id]);
        }
        if (setting('qr_publik') === '1') {
            $_SESSION['intended'] = 'r=scan&id=' . $id; // setelah masuk, kembali ke barang ini
            view('inventaris/scan', ['title' => $row['nama'], 'row' => $row], 'blank');
            return;
        }
        $_SESSION['intended'] = 'r=scan&id=' . $id;
        flash('info', 'Masuk untuk melihat data barang yang Anda pindai.');
        redirect('login');
    }

    /** Cetak label QR code: barang terpilih (ids[]) atau seluruh hasil filter. */
    public static function label(): void
    {
        $ids = query('semua') === '1' ? []
            : array_values(array_unique(array_filter(array_map('intval', (array)($_GET['ids'] ?? [])))));
        if ($ids) {
            $rows = DB::all(self::baseSql('i.id IN (' . DB::in($ids) . ')'), $ids);
        } else {
            [$where, $params] = self::filter();
            $rows = DB::all(self::baseSql($where), $params);
        }
        $ukuran = in_array(query('ukuran'), ['kecil', 'sedang', 'besar'], true) ? query('ukuran') : 'sedang';
        $perUnit = query('salinan') === 'unit';
        $batas = 1000;
        $label = [];
        foreach ($rows as $r) {
            $n = $perUnit ? max(1, (int)$r['jumlah_total']) : 1;
            for ($k = 1; $k <= $n && count($label) < $batas; $k++) {
                $label[] = $r + ['urut' => $perUnit && $n > 1 ? "$k/$n" : ''];
            }
        }
        view('inventaris/label', [
            'title'     => 'Label QR Code Inventaris',
            'label'     => $label,
            'jumlahBrg' => count($rows),
            'terpotong' => $perUnit && count($label) >= $batas,
            'ukuran'    => $ukuran,
            'perUnit'   => $perUnit,
            'tanpaKop'  => true,
            'qr'        => true,
        ], 'print');
    }

    public static function hapus(): void
    {
        require_role('sarpras', 'admin');
        if (!is_post()) {
            redirect('inventaris');
        }
        $id = (int)input('id');
        $row = DB::one('SELECT kode, nama FROM inventaris WHERE id = ?', [$id]);
        if ($row) {
            DB::exec('DELETE FROM inventaris WHERE id = ?', [$id]);
            flash('success', 'Inventaris "' . $row['nama'] . '" (' . $row['kode'] . ') telah dihapus.');
        }
        redirect('inventaris');
    }
}
