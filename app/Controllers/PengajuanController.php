<?php
declare(strict_types=1);

final class PengajuanController
{
    private const SELECT = "SELECT p.*, u.nama AS pengaju_nama, j.kode AS jurusan_kode, j.nama AS jurusan_nama, pr.nama AS periode_nama,
                                   (SELECT COUNT(*) FROM pengajuan_item it WHERE it.pengajuan_id = p.id) AS jumlah_item
                              FROM pengajuan p
                              JOIN users u ON u.id = p.pengaju_id
                              LEFT JOIN jurusan j ON j.id = p.jurusan_id
                              JOIN periode pr ON pr.id = p.periode_id";

    /** Filter umum daftar pengajuan dari parameter GET. */
    private static function filter(array &$where, array &$params): array
    {
        $f = [
            'q'          => (string)query('q'),
            'status'     => (string)query('status'),
            'periode_id' => (string)query('periode_id'),
            'jenis'      => (string)query('jenis'),
            'jurusan_id' => (string)query('jurusan_id'),
        ];
        if ($f['q'] !== '') {
            $where[] = '(p.nomor LIKE ? OR p.judul LIKE ? OR u.nama LIKE ? OR p.unit LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (isset(STATUS_PENGAJUAN[$f['status']])) {
            $where[] = 'p.status = ?';
            $params[] = $f['status'];
        } elseif ($f['status'] === 'proses') {
            $where[] = "p.status IN ('menunggu_kajur', 'menunggu_sarpras')";
        }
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
        return $f;
    }

    /** Pengajuan milik pengguna. */
    public static function index(): void
    {
        require_role(...ROLES_PENGAJU);
        $where = ['p.pengaju_id = ?'];
        $params = [uid()];
        $f = self::filter($where, $params);
        $w = implode(' AND ', $where);
        $pg = paginate("SELECT COUNT(*) FROM pengajuan p JOIN users u ON u.id = p.pengaju_id WHERE $w",
            self::SELECT . " WHERE $w ORDER BY p.updated_at DESC, p.id DESC", $params, 20);
        $periode = PengajuanService::periodeAktif();
        view('pengajuan/index', [
            'title'   => 'Pengajuan Saya',
            'pg'      => $pg,
            'f'       => $f,
            'mode'    => 'saya',
            'periode' => $periode,
            'state'   => PengajuanService::periodeState($periode),
            'periodes' => DB::all('SELECT id, nama FROM periode ORDER BY batas_pengajuan DESC'),
        ]);
    }

    /** Semua pengajuan (pimpinan) / pengajuan jurusan (kajur). */
    public static function semua(): void
    {
        require_role('kajur', ...ROLES_PIMPINAN);
        $u = user();
        $where = ["(p.status <> 'draft' OR p.pengaju_id = ?)"];
        $params = [$u['id']];
        if ($u['role'] === 'kajur') {
            $where[] = "p.jenis = 'jurusan' AND p.jurusan_id = ?";
            $params[] = $u['jurusan_id'];
        } elseif ($u['role'] === 'admin') {
            $where = ['1 = 1'];
            $params = [];
        }
        $f = self::filter($where, $params);
        $w = implode(' AND ', $where);
        $pg = paginate("SELECT COUNT(*) FROM pengajuan p JOIN users u ON u.id = p.pengaju_id WHERE $w",
            self::SELECT . " WHERE $w ORDER BY COALESCE(p.tanggal_diajukan, p.created_at) DESC, p.id DESC", $params, 25);
        $sum = DB::one("SELECT COUNT(*) AS n, COALESCE(SUM(p.total_diajukan), 0) AS diajukan, COALESCE(SUM(p.total_disetujui), 0) AS disetujui
                          FROM pengajuan p JOIN users u ON u.id = p.pengaju_id WHERE $w", $params);
        view('pengajuan/index', [
            'title'    => $u['role'] === 'kajur' ? 'Pengajuan Jurusan ' . $u['jurusan_kode'] : 'Semua Pengajuan',
            'pg'       => $pg,
            'f'        => $f,
            'sum'      => $sum,
            'mode'     => 'semua',
            'periodes' => DB::all('SELECT id, nama FROM periode ORDER BY batas_pengajuan DESC'),
            'jurusan'  => $u['role'] === 'kajur' ? [] : DB::all('SELECT id, kode, nama FROM jurusan ORDER BY kode'),
        ]);
    }

    /** Antrean verifikasi Kajur / Sarpras. */
    public static function antrean(): void
    {
        require_role('kajur', 'sarpras');
        $u = user();
        $tab = query('tab') === 'riwayat' ? 'riwayat' : 'menunggu';
        if ($tab === 'menunggu') {
            if ($u['role'] === 'kajur') {
                $w = "p.status = 'menunggu_kajur' AND p.jurusan_id = ?";
                $params = [$u['jurusan_id']];
            } else {
                $w = "p.status = 'menunggu_sarpras'";
                $params = [];
            }
            $order = 'p.tanggal_diajukan ASC';
        } else {
            $col = $u['role'] === 'kajur' ? 'kajur_id' : 'sarpras_id';
            $w = "p.$col = ? AND p.status NOT IN ('menunggu_kajur')";
            $params = [$u['id']];
            if ($u['role'] === 'sarpras') {
                $w = "p.sarpras_id = ?";
            }
            $order = "COALESCE(p.tanggal_verifikasi_sarpras, p.tanggal_verifikasi_kajur) DESC";
        }
        $pg = paginate("SELECT COUNT(*) FROM pengajuan p WHERE $w", self::SELECT . " WHERE $w ORDER BY $order", $params, 25);
        view('pengajuan/antrean', ['title' => 'Verifikasi Pengajuan', 'pg' => $pg, 'tab' => $tab,
            'menunggu' => PengajuanService::jumlahMenunggu($u)]);
    }

    private static function load(int $id): array
    {
        $p = PengajuanService::find($id);
        if (!$p || !PengajuanService::canView($p, user())) {
            abort(404, 'Pengajuan tidak ditemukan atau Anda tidak memiliki akses.');
        }
        return $p;
    }

    public static function form(): void
    {
        require_role(...ROLES_PENGAJU);
        $u = user();
        $id = (int)query('id');
        $p = null;
        if ($id) {
            $p = self::load($id);
            if (!PengajuanService::canEdit($p, $u)) {
                flash('warning', 'Pengajuan ini tidak dapat diubah lagi.');
                redirect('pengajuan/lihat', ['id' => $id]);
            }
        }
        $periodes = PengajuanService::periodeTerbuka();
        if (!$p && !$periodes) {
            $pa = PengajuanService::periodeAktif();
            flash('warning', match (PengajuanService::periodeState($pa)) {
                'lewat_cutoff' => 'Batas waktu (cut off) pengajuan telah berakhir pada ' . tgl($pa['batas_pengajuan'], true) . '. Pengajuan baru tidak dapat dibuat.',
                'belum_dibuka' => 'Periode pengajuan belum dibuka. Pengajuan dibuka ' . tgl($pa['tanggal_buka'], true) . '.',
                default        => 'Saat ini tidak ada periode pengajuan yang dibuka.',
            });
            redirect('pengajuan');
        }

        $errors = [];
        $data = $p ?? ['jenis' => PengajuanService::bolehJurusan($u) ? 'jurusan' : 'umum', 'prioritas' => 'sedang',
                'periode_id' => $periodes[0]['id'] ?? null];
        $items = $p ? PengajuanService::items((int)$p['id']) : [[]];

        if (is_post()) {
            $aksi = input('aksi') === 'ajukan' ? 'ajukan' : 'draft';
            $data = [
                'periode_id' => $p ? (int)$p['periode_id'] : (int)input('periode_id'),
                'jenis'      => input('jenis') === 'jurusan' && PengajuanService::bolehJurusan($u) ? 'jurusan' : 'umum',
                'judul'      => (string)input('judul'),
                'alasan'     => (string)input('alasan'),
                'prioritas'  => isset(PRIORITAS[input('prioritas')]) ? input('prioritas') : 'sedang',
            ];
            if (!$p && !in_array($data['periode_id'], array_map(static fn($x) => (int)$x['id'], $periodes), true)) {
                $errors['periode_id'] = 'Pilih periode pengajuan yang sedang dibuka.';
            }
            if ($data['judul'] === '') {
                $errors['judul'] = 'Judul / perihal pengajuan wajib diisi.';
            } elseif (mb_strlen($data['judul']) > 255) {
                $errors['judul'] = 'Judul maksimal 255 karakter.';
            }
            if ($data['alasan'] === '') {
                $errors['alasan'] = 'Jelaskan alasan atau kebutuhan pengajuan.';
            }

            $items = [];
            $names = (array)($_POST['nama_barang'] ?? []);
            foreach ($names as $i => $nama) {
                $row = [
                    'nama_barang'  => trim((string)$nama),
                    'jenis'        => isset(JENIS_BARANG[$_POST['jenis_barang'][$i] ?? '']) ? $_POST['jenis_barang'][$i] : 'barang',
                    'spesifikasi'  => trim((string)($_POST['spesifikasi'][$i] ?? '')),
                    'jumlah'       => (int)($_POST['jumlah'][$i] ?? 0),
                    'satuan'       => trim((string)($_POST['satuan'][$i] ?? '')) ?: 'unit',
                    'harga_satuan' => to_number($_POST['harga_satuan'][$i] ?? 0),
                    'keterangan'   => trim((string)($_POST['keterangan'][$i] ?? '')),
                ];
                $kosong = $row['nama_barang'] === '' && $row['spesifikasi'] === '' && $row['harga_satuan'] == 0;
                if ($kosong) {
                    continue;
                }
                $items[] = $row;
                $n = count($items);
                if ($row['nama_barang'] === '') {
                    $errors['items'][] = "Baris $n: nama barang/alat wajib diisi.";
                }
                if ($row['jumlah'] < 1) {
                    $errors['items'][] = "Baris $n: jumlah minimal 1.";
                }
                if ($row['harga_satuan'] < 0) {
                    $errors['items'][] = "Baris $n: harga tidak boleh negatif.";
                }
            }
            if (!$items) {
                $errors['items'][] = 'Tambahkan minimal satu barang/alat yang diajukan.';
                $items = [[]];
            }

            if (!$errors) {
                $id = DB::tx(function () use ($p, $u, $data, $items) {
                    if ($p) {
                        $id = (int)$p['id'];
                        DB::update('pengajuan', [
                            'jenis'      => $data['jenis'],
                            'jurusan_id' => $data['jenis'] === 'jurusan' ? $u['jurusan_id'] : null,
                            'judul'      => $data['judul'],
                            'alasan'     => $data['alasan'],
                            'prioritas'  => $data['prioritas'],
                            'updated_at' => now(),
                        ], 'id = ?', [$id]);
                        DB::exec('DELETE FROM pengajuan_item WHERE pengajuan_id = ?', [$id]);
                        if ($p['status'] === 'revisi') {
                            PengajuanService::log($id, 'ubah', 'revisi', 'revisi', 'Pengajuan diperbaiki sesuai catatan revisi.');
                        }
                    } else {
                        $periode = DB::one('SELECT * FROM periode WHERE id = ?', [$data['periode_id']]);
                        $id = DB::insert('pengajuan', [
                            'nomor'      => PengajuanService::nomorBaru($periode, $data['jenis'], $data['jenis'] === 'jurusan' ? $u['jurusan_kode'] : null),
                            'periode_id' => $data['periode_id'],
                            'jenis'      => $data['jenis'],
                            'jurusan_id' => $data['jenis'] === 'jurusan' ? $u['jurusan_id'] : null,
                            'unit'       => $u['unit'] ?: role_label($u['role']),
                            'pengaju_id' => $u['id'],
                            'judul'      => $data['judul'],
                            'alasan'     => $data['alasan'],
                            'prioritas'  => $data['prioritas'],
                            'status'     => 'draft',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        PengajuanService::log($id, 'buat', null, 'draft');
                    }
                    foreach ($items as $it) {
                        DB::insert('pengajuan_item', $it + ['pengajuan_id' => $id, 'keterangan' => $it['keterangan'] ?: null]);
                    }
                    PengajuanService::hitungTotal($id);
                    return $id;
                });

                if ($aksi === 'ajukan') {
                    $fresh = PengajuanService::find($id);
                    if ($err = PengajuanService::submitError($fresh, $u)) {
                        flash('warning', 'Pengajuan disimpan sebagai ' . strtolower(status_label($fresh['status'])) . ', tetapi belum terkirim: ' . $err);
                    } else {
                        $ke = PengajuanService::ajukan($fresh, $u);
                        flash('success', 'Pengajuan ' . $fresh['nomor'] . ' berhasil dikirim dan ' . strtolower(status_label($ke)) . '.');
                    }
                } else {
                    flash('success', 'Pengajuan disimpan. Jangan lupa mengirimnya sebelum cut off.');
                }
                redirect('pengajuan/lihat', ['id' => $id]);
            }
        }

        $periodeInfo = $p ? ['id' => $p['periode_id'], 'nama' => $p['periode_nama'], 'batas_pengajuan' => $p['batas_pengajuan']] : null;
        view('pengajuan/form', [
            'title'    => $p ? 'Ubah Pengajuan ' . $p['nomor'] : 'Buat Pengajuan Belanja',
            'p'        => $p,
            'data'     => $data,
            'items'    => $items,
            'errors'   => $errors,
            'periodes' => $periodes,
            'periodeInfo' => $periodeInfo,
            'u'        => $u,
        ]);
    }

    public static function lihat(): void
    {
        $u = user();
        $p = self::load((int)query('id'));
        view('pengajuan/lihat', [
            'title'   => 'Pengajuan ' . $p['nomor'],
            'p'       => $p,
            'u'       => $u,
            'items'   => PengajuanService::items((int)$p['id']),
            'logs'    => PengajuanService::logs((int)$p['id']),
            'lokasi'  => PengajuanService::canRealize($p, $u) ? DB::all('SELECT id, nama FROM lokasi ORDER BY nama') : [],
            'kategori' => PengajuanService::canRealize($p, $u) ? DB::all('SELECT id, nama FROM kategori ORDER BY nama') : [],
        ]);
    }

    public static function ajukan(): void
    {
        $u = user();
        $p = self::load((int)input('id'));
        if ($err = PengajuanService::submitError($p, $u)) {
            flash('danger', $err);
        } elseif (!PengajuanService::items((int)$p['id'])) {
            flash('danger', 'Pengajuan belum memiliki item barang/alat.');
        } else {
            $ke = PengajuanService::ajukan($p, $u);
            flash('success', 'Pengajuan ' . $p['nomor'] . ' berhasil dikirim dan ' . strtolower(status_label($ke)) . '.');
        }
        redirect('pengajuan/lihat', ['id' => $p['id']]);
    }

    public static function batal(): void
    {
        $u = user();
        $p = self::load((int)input('id'));
        if (!PengajuanService::canCancel($p, $u)) {
            flash('danger', 'Pengajuan ini tidak dapat dibatalkan.');
        } else {
            PengajuanService::batalkan($p, (string)input('catatan'));
            flash('success', 'Pengajuan ' . $p['nomor'] . ' dibatalkan.');
        }
        redirect('pengajuan/lihat', ['id' => $p['id']]);
    }

    public static function hapus(): void
    {
        $u = user();
        $p = self::load((int)input('id'));
        if (!PengajuanService::canDelete($p, $u)) {
            flash('danger', 'Hanya draft milik Anda yang dapat dihapus.');
            redirect('pengajuan/lihat', ['id' => $p['id']]);
        }
        DB::exec('DELETE FROM pengajuan WHERE id = ?', [$p['id']]);
        flash('success', 'Draft ' . $p['nomor'] . ' dihapus.');
        redirect('pengajuan');
    }

    public static function verifikasi(): void
    {
        $u = user();
        $p = self::load((int)input('id'));
        $aksi = (string)input('aksi');
        $catatan = (string)input('catatan');
        if (!in_array($aksi, ['setujui', 'revisi', 'tolak'], true)) {
            flash('danger', 'Pilih tindakan verifikasi.');
            redirect('pengajuan/lihat', ['id' => $p['id']]);
        }
        if ($aksi !== 'setujui' && $catatan === '') {
            flash('danger', 'Catatan wajib diisi saat mengembalikan untuk revisi atau menolak pengajuan, agar pengaju tahu alasannya.');
            redirect('pengajuan/lihat', ['id' => $p['id']]);
        }

        if (PengajuanService::canVerifyKajur($p, $u)) {
            $ke = PengajuanService::verifikasiKajur($p, $u, $aksi, $catatan);
        } elseif (PengajuanService::canVerifySarpras($p, $u)) {
            $jumlah = [];
            foreach ((array)($_POST['disetujui'] ?? []) as $itemId => $q) {
                $jumlah[(int)$itemId] = (int)$q;
            }
            if ($aksi === 'setujui' && $jumlah && array_sum(array_map(static fn($q) => max(0, $q), $jumlah)) === 0) {
                flash('danger', 'Semua jumlah disetujui bernilai 0. Gunakan tombol "Tolak" bila pengajuan tidak disetujui.');
                redirect('pengajuan/lihat', ['id' => $p['id']]);
            }
            $ke = PengajuanService::verifikasiSarpras($p, $u, $aksi, $catatan, $jumlah);
        } else {
            flash('danger', 'Anda tidak dapat memverifikasi pengajuan ini (mungkin sudah diproses).');
            redirect('pengajuan/lihat', ['id' => $p['id']]);
        }
        flash('success', 'Pengajuan ' . $p['nomor'] . ' kini berstatus "' . status_label($ke) . '".');
        redirect('verifikasi');
    }

    public static function realisasi(): void
    {
        $u = user();
        $p = self::load((int)input('id'));
        if (!PengajuanService::canRealize($p, $u)) {
            flash('danger', 'Pengajuan ini tidak dapat direalisasikan.');
            redirect('pengajuan/lihat', ['id' => $p['id']]);
        }
        $tanggal = dt_db((string)input('tanggal_realisasi')) ?? now();
        $n = PengajuanService::realisasi($p, $u, $tanggal, (string)input('catatan'), [
            'tambah_inventaris' => (bool)input('tambah_inventaris'),
            'lokasi_id'         => int_or_null(input('lokasi_id')),
            'kategori_id'       => int_or_null(input('kategori_id')),
            'sumber_dana'       => (string)input('sumber_dana'),
        ]);
        flash('success', 'Pengajuan ' . $p['nomor'] . ' ditandai direalisasikan.' . ($n ? " $n item dicatat ke data inventaris." : ''));
        redirect('pengajuan/lihat', ['id' => $p['id']]);
    }
}
