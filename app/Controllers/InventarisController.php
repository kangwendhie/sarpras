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
        view('inventaris/lihat', ['title' => 'Detail Inventaris', 'row' => $row, 'asal' => $asal, 'kelola' => self::bolehKelola(),
            'riwayat' => self::riwayat($id), 'qr' => true]);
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
            if ($data['kode'] === '' && $row) {
                $data['kode'] = $row['kode'];
            } elseif ($data['kode'] !== '' && DB::val('SELECT 1 FROM inventaris WHERE kode = ? AND id <> ?', [$data['kode'], $id])) {
                $errors['kode'] = 'Kode inventaris sudah dipakai.';
            }
            if ($data['tahun_perolehan'] !== null && ($data['tahun_perolehan'] < 1950 || $data['tahun_perolehan'] > (int)date('Y') + 1)) {
                $errors['tahun_perolehan'] = 'Tahun perolehan tidak valid.';
            }
            if (!$errors) {
                if ($data['kode'] === '') {
                    // Kode otomatis diambil setelah isian lolos pemeriksaan agar nomor urut tidak terlewat.
                    $data['kode'] = PengajuanService::kodeInventarisBaru($data['jurusan_id'] ? (int)$data['jurusan_id'] : null);
                }
                $data['updated_at'] = now();
                if ($row) {
                    DB::tx(static function () use ($id, $row, $data) {
                        DB::update('inventaris', $data, 'id = ?', [$id]);
                        if (self::kondisiBerubah($row, $data)) {
                            self::catatKondisi($id, $row, $data, 'form');
                        }
                    });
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

    /**
     * Halaman tujuan saat QR code barang dipindai. Terbuka untuk umum (nama, kode, lokasi, tahun);
     * Admin/Wakasek Sarpras yang sudah masuk juga mendapat formulir ubah kondisi.
     */
    public static function scan(): void
    {
        $id = (int)query('id');
        $row = DB::one(self::baseSql('i.id = ?'), [$id]);
        if (!$row) {
            abort(404, 'Barang dengan QR code ini tidak ditemukan di data inventaris.');
        }
        $kelola = self::bolehKelola();
        view('inventaris/scan', [
            'title'   => $row['nama'],
            'row'     => $row,
            'kelola'  => $kelola,
            'riwayat' => $kelola ? self::riwayat($id, 5) : [],
            'cekTerakhir' => DB::val('SELECT MAX(created_at) FROM inventaris_log WHERE inventaris_id = ?', [$id]),
        ], 'blank');
    }

    /** Tombol "Masuk untuk ubah kondisi" di halaman pindai: masuk lalu kembali ke barang ini. */
    public static function scanMasuk(): void
    {
        $id = (int)query('id');
        if (user()) {
            redirect('scan', ['id' => $id]);
        }
        $_SESSION['intended'] = 'r=scan&id=' . $id;
        flash('info', 'Masuk sebagai Admin atau Wakasek Sarpras untuk mengubah kondisi barang.');
        redirect('login');
    }

    /** Simpan perubahan jumlah per kondisi (dari halaman pindai QR atau halaman detail). */
    public static function kondisi(): void
    {
        require_role('sarpras', 'admin');
        $id = (int)input('id');
        $kembali = input('kembali') === 'scan' ? 'scan' : 'inventaris/lihat';
        if (!is_post()) {
            redirect($kembali, ['id' => $id]);
        }
        $row = DB::one('SELECT * FROM inventaris WHERE id = ?', [$id]);
        if (!$row) {
            abort(404, 'Data inventaris tidak ditemukan.');
        }
        $baru = [
            'jumlah_baik'         => (int)input('jumlah_baik', 0),
            'jumlah_rusak_ringan' => (int)input('jumlah_rusak_ringan', 0),
            'jumlah_rusak_berat'  => (int)input('jumlah_rusak_berat', 0),
        ];
        $catatan = trim((string)input('catatan'));
        if (min($baru) < 0) {
            flash('danger', 'Jumlah tidak boleh negatif.');
        } elseif (array_sum($baru) < 1) {
            flash('danger', 'Jumlah total minimal 1. Hapus data barang bila barang sudah tidak ada.');
        } elseif (mb_strlen($catatan) > 500) {
            flash('danger', 'Catatan maksimal 500 karakter.');
        } elseif (!self::kondisiBerubah($row, $baru)) {
            flash('info', 'Tidak ada perubahan kondisi.');
        } else {
            DB::tx(static function () use ($id, $row, $baru, $catatan, $kembali) {
                DB::update('inventaris', $baru + ['updated_at' => now()], 'id = ?', [$id]);
                self::catatKondisi($id, $row, $baru, $kembali === 'scan' ? 'scan' : 'detail', $catatan);
            });
            flash('success', 'Kondisi "' . $row['nama'] . '" diperbarui: baik ' . $baru['jumlah_baik'] . ', rusak ringan '
                . $baru['jumlah_rusak_ringan'] . ', rusak berat ' . $baru['jumlah_rusak_berat'] . '.');
        }
        redirect($kembali, ['id' => $id]);
    }

    private static function kondisiBerubah(array $lama, array $baru): bool
    {
        foreach (['jumlah_baik', 'jumlah_rusak_ringan', 'jumlah_rusak_berat'] as $k) {
            if ((int)$lama[$k] !== (int)$baru[$k]) {
                return true;
            }
        }
        return false;
    }

    /** Simpan riwayat perubahan kondisi. */
    private static function catatKondisi(int $id, array $lama, array $baru, string $sumber, string $catatan = ''): void
    {
        DB::insert('inventaris_log', [
            'inventaris_id'     => $id,
            'user_id'           => user()['id'] ?? null,
            'sumber'            => $sumber,
            'baik_lama'         => (int)$lama['jumlah_baik'],
            'rusak_ringan_lama' => (int)$lama['jumlah_rusak_ringan'],
            'rusak_berat_lama'  => (int)$lama['jumlah_rusak_berat'],
            'baik_baru'         => (int)$baru['jumlah_baik'],
            'rusak_ringan_baru' => (int)$baru['jumlah_rusak_ringan'],
            'rusak_berat_baru'  => (int)$baru['jumlah_rusak_berat'],
            'catatan'           => $catatan !== '' ? $catatan : null,
            'created_at'        => now(),
        ]);
    }

    public static function riwayat(int $id, int $limit = 20): array
    {
        return DB::all('SELECT l.*, u.nama AS user_nama FROM inventaris_log l LEFT JOIN users u ON u.id = l.user_id
                         WHERE l.inventaris_id = ? ORDER BY l.id DESC LIMIT ' . max(1, $limit), [$id]);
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
