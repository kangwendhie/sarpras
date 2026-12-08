<?php
declare(strict_types=1);

/**
 * Aturan bisnis & alur verifikasi pengajuan belanja barang/alat.
 *
 * Alur:
 *  - Pengajuan umum   : Pengaju (guru/KTU/wakasek/kajur) -> Wakasek Sarpras
 *  - Pengajuan jurusan: Guru jurusan -> Ketua Jurusan -> Wakasek Sarpras
 *    (bila diajukan oleh Kajur sendiri, langsung ke Wakasek Sarpras)
 *  - Pengajuan baru hanya bisa dikirim sebelum cut off periode.
 */
final class PengajuanService
{
    public const EDITABLE = ['draft', 'revisi'];

    /* ================= Periode & cut off ================= */

    /** Keadaan periode: tidak_ada | ditutup | belum_dibuka | terbuka | lewat_cutoff */
    public static function periodeState(?array $p): string
    {
        if (!$p) {
            return 'tidak_ada';
        }
        if (($p['status'] ?? '') !== 'aktif') {
            return 'ditutup';
        }
        $now = now();
        if ($now < $p['tanggal_buka']) {
            return 'belum_dibuka';
        }
        if ($now > $p['batas_pengajuan']) {
            return 'lewat_cutoff';
        }
        return 'terbuka';
    }

    /** Periode yang saat ini menerima pengajuan baru. */
    public static function periodeTerbuka(): array
    {
        $now = now();
        return DB::all("SELECT * FROM periode WHERE status = 'aktif' AND tanggal_buka <= ? AND batas_pengajuan >= ?
                        ORDER BY batas_pengajuan", [$now, $now]);
    }

    /** Periode aktif terdekat (untuk informasi dashboard). */
    public static function periodeAktif(): ?array
    {
        return DB::one("SELECT * FROM periode WHERE status = 'aktif'
                        ORDER BY CASE WHEN batas_pengajuan >= ? THEN 0 ELSE 1 END, batas_pengajuan", [now()]);
    }

    /* ================= Data ================= */

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT p.*, u.nama AS pengaju_nama, u.nip AS pengaju_nip, u.role AS pengaju_role,
                    j.nama AS jurusan_nama, j.kode AS jurusan_kode,
                    pr.nama AS periode_nama, pr.tahun_anggaran, pr.tanggal_buka, pr.batas_pengajuan, pr.status AS periode_status,
                    k.nama AS kajur_nama, k.nip AS kajur_nip, s.nama AS sarpras_nama, s.nip AS sarpras_nip
               FROM pengajuan p
               JOIN users u ON u.id = p.pengaju_id
               LEFT JOIN jurusan j ON j.id = p.jurusan_id
               LEFT JOIN periode pr ON pr.id = p.periode_id
               LEFT JOIN users k ON k.id = p.kajur_id
               LEFT JOIN users s ON s.id = p.sarpras_id
              WHERE p.id = ?', [$id]);
    }

    public static function items(int $id): array
    {
        return DB::all('SELECT * FROM pengajuan_item WHERE pengajuan_id = ? ORDER BY id', [$id]);
    }

    public static function logs(int $id): array
    {
        return DB::all('SELECT l.*, u.nama AS user_nama, u.role AS user_role
                          FROM pengajuan_log l LEFT JOIN users u ON u.id = l.user_id
                         WHERE l.pengajuan_id = ? ORDER BY l.id', [$id]);
    }

    /** Periode tempat pengajuan berada (dipakai untuk cek cut off). */
    private static function periodeOf(array $p): ?array
    {
        return [
            'status'          => $p['periode_status'],
            'tanggal_buka'    => $p['tanggal_buka'],
            'batas_pengajuan' => $p['batas_pengajuan'],
        ];
    }

    /* ================= Hak akses ================= */

    /** Apakah pengguna boleh membuat pengajuan jurusan. */
    public static function bolehJurusan(array $u): bool
    {
        return in_array($u['role'], ['guru', 'kajur'], true) && !empty($u['jurusan_id']);
    }

    public static function canView(array $p, array $u): bool
    {
        if (in_array($u['role'], ROLES_PIMPINAN, true)) {
            return $p['status'] !== 'draft' || (int)$p['pengaju_id'] === (int)$u['id'] || $u['role'] === 'admin';
        }
        if ((int)$p['pengaju_id'] === (int)$u['id']) {
            return true;
        }
        return $u['role'] === 'kajur' && $p['jenis'] === 'jurusan'
            && (int)$p['jurusan_id'] === (int)$u['jurusan_id'] && $p['status'] !== 'draft';
    }

    public static function isOwner(array $p, array $u): bool
    {
        return (int)$p['pengaju_id'] === (int)$u['id'];
    }

    public static function canEdit(array $p, array $u): bool
    {
        return self::isOwner($p, $u) && in_array($p['status'], self::EDITABLE, true)
            && $p['periode_status'] === 'aktif';
    }

    public static function canDelete(array $p, array $u): bool
    {
        return self::isOwner($p, $u) && $p['status'] === 'draft';
    }

    public static function canCancel(array $p, array $u): bool
    {
        return self::isOwner($p, $u) && in_array($p['status'], ['menunggu_kajur', 'menunggu_sarpras', 'revisi'], true);
    }

    /** Alasan pengajuan tidak bisa dikirim, atau null bila boleh. */
    public static function submitError(array $p, array $u): ?string
    {
        if (!self::isOwner($p, $u)) {
            return 'Hanya pengaju yang dapat mengirim pengajuan ini.';
        }
        if (!in_array($p['status'], self::EDITABLE, true)) {
            return 'Pengajuan ini sudah dikirim.';
        }
        $state = self::periodeState(self::periodeOf($p));
        if ($p['status'] === 'revisi') {
            // Revisi diminta verifikator: boleh dikirim ulang selama periode belum ditutup.
            return $state === 'ditutup' ? 'Periode pengajuan sudah ditutup oleh Wakasek Sarpras.' : null;
        }
        return match ($state) {
            'terbuka'      => null,
            'belum_dibuka' => 'Periode pengajuan belum dibuka. Pengajuan dapat dikirim mulai ' . tgl($p['tanggal_buka'], true) . '.',
            'lewat_cutoff' => 'Batas waktu (cut off) pengajuan telah berakhir pada ' . tgl($p['batas_pengajuan'], true) . '.',
            default        => 'Periode pengajuan sudah ditutup.',
        };
    }

    public static function canVerifyKajur(array $p, array $u): bool
    {
        return $u['role'] === 'kajur' && $p['status'] === 'menunggu_kajur'
            && (int)$p['jurusan_id'] === (int)$u['jurusan_id'];
    }

    public static function canVerifySarpras(array $p, array $u): bool
    {
        return $u['role'] === 'sarpras' && $p['status'] === 'menunggu_sarpras';
    }

    public static function canRealize(array $p, array $u): bool
    {
        return $u['role'] === 'sarpras' && $p['status'] === 'disetujui';
    }

    /* ================= Aksi ================= */

    public static function log(int $pengajuanId, string $aksi, ?string $dari, ?string $ke, ?string $catatan = null, ?int $userId = null): void
    {
        DB::insert('pengajuan_log', [
            'pengajuan_id' => $pengajuanId,
            'user_id'      => $userId ?? uid(),
            'aksi'         => $aksi,
            'status_dari'  => $dari,
            'status_ke'    => $ke,
            'catatan'      => $catatan !== '' ? $catatan : null,
            'created_at'   => now(),
        ]);
    }

    public static function nomorBaru(array $periode, string $jenis, ?string $kodeJurusan): string
    {
        $tahun = date('Y');
        $prefix = $jenis === 'jurusan' && $kodeJurusan
            ? 'PGJ/' . strtoupper($kodeJurusan) . '/' . $tahun . '/'
            : 'PGU/' . $tahun . '/';
        $last = DB::val('SELECT nomor FROM pengajuan WHERE nomor LIKE ? ORDER BY id DESC LIMIT 1', [$prefix . '%']);
        $seq = $last ? ((int)substr((string)$last, strlen($prefix))) + 1 : 1;
        do {
            $nomor = $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (DB::val('SELECT 1 FROM pengajuan WHERE nomor = ?', [$nomor]));
        return $nomor;
    }

    public static function hitungTotal(int $id): void
    {
        $diajukan = (float)DB::val('SELECT COALESCE(SUM(jumlah * harga_satuan), 0) FROM pengajuan_item WHERE pengajuan_id = ?', [$id]);
        $disetujui = (float)DB::val('SELECT COALESCE(SUM(COALESCE(jumlah_disetujui, 0) * harga_satuan), 0) FROM pengajuan_item WHERE pengajuan_id = ?', [$id]);
        DB::update('pengajuan', ['total_diajukan' => $diajukan, 'total_disetujui' => $disetujui], 'id = ?', [$id]);
    }

    /** Kirim (atau kirim ulang) pengajuan. */
    public static function ajukan(array $p, array $u): string
    {
        $langsungSarpras = $p['jenis'] !== 'jurusan'
            || ($u['role'] === 'kajur' && (int)$u['jurusan_id'] === (int)$p['jurusan_id']);
        $statusBaru = $langsungSarpras ? 'menunggu_sarpras' : 'menunggu_kajur';

        $data = [
            'status'                     => $statusBaru,
            'tanggal_diajukan'           => now(),
            'updated_at'                 => now(),
            'kajur_id'                   => null,
            'tanggal_verifikasi_kajur'   => null,
            'catatan_kajur'              => null,
            'sarpras_id'                 => null,
            'tanggal_verifikasi_sarpras' => null,
            'catatan_sarpras'            => null,
            'total_disetujui'            => 0,
        ];
        if ($p['jenis'] === 'jurusan' && $langsungSarpras) {
            $data['kajur_id'] = $u['id'];
            $data['tanggal_verifikasi_kajur'] = now();
            $data['catatan_kajur'] = 'Diajukan langsung oleh Ketua Jurusan.';
        }

        DB::tx(function () use ($p, $data, $statusBaru) {
            DB::update('pengajuan', $data, 'id = ?', [$p['id']]);
            DB::exec('UPDATE pengajuan_item SET jumlah_disetujui = NULL WHERE pengajuan_id = ?', [$p['id']]);
            self::log((int)$p['id'], $p['status'] === 'revisi' ? 'ajukan_ulang' : 'ajukan', $p['status'], $statusBaru);
        });
        return $statusBaru;
    }

    /** Verifikasi Ketua Jurusan. $aksi: setujui | revisi | tolak */
    public static function verifikasiKajur(array $p, array $u, string $aksi, string $catatan): string
    {
        $statusBaru = match ($aksi) {
            'setujui' => 'menunggu_sarpras',
            'revisi'  => 'revisi',
            'tolak'   => 'ditolak',
        };
        DB::tx(function () use ($p, $u, $aksi, $catatan, $statusBaru) {
            DB::update('pengajuan', [
                'status'                   => $statusBaru,
                'kajur_id'                 => $u['id'],
                'tanggal_verifikasi_kajur' => now(),
                'catatan_kajur'            => $catatan !== '' ? $catatan : null,
                'updated_at'               => now(),
            ], 'id = ?', [$p['id']]);
            self::log((int)$p['id'], $aksi . '_kajur', $p['status'], $statusBaru, $catatan);
        });
        return $statusBaru;
    }

    /**
     * Verifikasi Wakasek Sarpras.
     * @param array<int,int> $jumlahDisetujui [item_id => jumlah]
     */
    public static function verifikasiSarpras(array $p, array $u, string $aksi, string $catatan, array $jumlahDisetujui = []): string
    {
        $statusBaru = match ($aksi) {
            'setujui' => 'disetujui',
            'revisi'  => 'revisi',
            'tolak'   => 'ditolak',
        };
        DB::tx(function () use ($p, $u, $aksi, $catatan, $statusBaru, $jumlahDisetujui) {
            $items = self::items((int)$p['id']);
            foreach ($items as $it) {
                $val = null;
                if ($aksi === 'setujui') {
                    $val = array_key_exists((int)$it['id'], $jumlahDisetujui)
                        ? max(0, min((int)$it['jumlah'], (int)$jumlahDisetujui[(int)$it['id']]))
                        : (int)$it['jumlah'];
                } elseif ($aksi === 'tolak') {
                    $val = 0;
                }
                DB::update('pengajuan_item', ['jumlah_disetujui' => $val], 'id = ?', [$it['id']]);
            }
            DB::update('pengajuan', [
                'status'                     => $statusBaru,
                'sarpras_id'                 => $u['id'],
                'tanggal_verifikasi_sarpras' => now(),
                'catatan_sarpras'            => $catatan !== '' ? $catatan : null,
                'updated_at'                 => now(),
            ], 'id = ?', [$p['id']]);
            self::hitungTotal((int)$p['id']);
            self::log((int)$p['id'], $aksi . '_sarpras', $p['status'], $statusBaru, $catatan);
        });
        return $statusBaru;
    }

    /**
     * Tandai pengajuan direalisasikan; opsional catat item ke inventaris.
     * @param array{tambah_inventaris?: bool, lokasi_id?: ?int, kategori_id?: ?int, sumber_dana?: string} $opsi
     */
    public static function realisasi(array $p, array $u, string $tanggal, string $catatan, array $opsi = []): int
    {
        return DB::tx(function () use ($p, $tanggal, $catatan, $opsi) {
            $ditambah = 0;
            if (!empty($opsi['tambah_inventaris'])) {
                foreach (self::items((int)$p['id']) as $it) {
                    $jml = (int)($it['jumlah_disetujui'] ?? 0);
                    if ($jml <= 0) {
                        continue;
                    }
                    DB::insert('inventaris', [
                        'kode'                => self::kodeInventarisBaru(),
                        'nama'                => $it['nama_barang'],
                        'jenis'               => $it['jenis'],
                        'kategori_id'         => $opsi['kategori_id'] ?? null,
                        'lokasi_id'           => $opsi['lokasi_id'] ?? null,
                        'jurusan_id'          => $p['jurusan_id'] ?: null,
                        'spesifikasi'         => $it['spesifikasi'],
                        'satuan'              => $it['satuan'],
                        'jumlah_baik'         => $jml,
                        'harga_satuan'        => $it['harga_satuan'],
                        'tahun_perolehan'     => (int)date('Y', strtotime($tanggal)),
                        'sumber_dana'         => ($opsi['sumber_dana'] ?? '') ?: null,
                        'keterangan'          => 'Realisasi pengajuan ' . $p['nomor'],
                        'pengajuan_item_id'   => $it['id'],
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);
                    $ditambah++;
                }
            }
            DB::update('pengajuan', [
                'status'            => 'direalisasi',
                'tanggal_realisasi' => $tanggal,
                'catatan_realisasi' => $catatan !== '' ? $catatan : null,
                'updated_at'        => now(),
            ], 'id = ?', [$p['id']]);
            $info = $catatan;
            if ($ditambah > 0) {
                $info = trim($info . "\n" . "$ditambah item dicatat ke data inventaris.");
            }
            self::log((int)$p['id'], 'realisasi', $p['status'], 'direalisasi', $info);
            return $ditambah;
        });
    }

    public static function batalkan(array $p, string $alasan): void
    {
        DB::tx(function () use ($p, $alasan) {
            DB::update('pengajuan', ['status' => 'dibatalkan', 'updated_at' => now()], 'id = ?', [$p['id']]);
            self::log((int)$p['id'], 'batal', $p['status'], 'dibatalkan', $alasan);
        });
    }

    public static function kodeInventarisBaru(): string
    {
        $prefix = 'INV/' . date('Y') . '/';
        $last = DB::val('SELECT kode FROM inventaris WHERE kode LIKE ? ORDER BY id DESC LIMIT 1', [$prefix . '%']);
        $seq = $last ? ((int)substr((string)$last, strlen($prefix))) + 1 : 1;
        do {
            $kode = $prefix . str_pad((string)$seq, 5, '0', STR_PAD_LEFT);
            $seq++;
        } while (DB::val('SELECT 1 FROM inventaris WHERE kode = ?', [$kode]));
        return $kode;
    }

    /* ================= Hitungan antrean verifikasi ================= */

    public static function jumlahMenunggu(array $u): int
    {
        if ($u['role'] === 'kajur') {
            return (int)DB::val("SELECT COUNT(*) FROM pengajuan WHERE status = 'menunggu_kajur' AND jurusan_id = ?", [$u['jurusan_id']]);
        }
        if ($u['role'] === 'sarpras') {
            return (int)DB::val("SELECT COUNT(*) FROM pengajuan WHERE status = 'menunggu_sarpras'");
        }
        return 0;
    }
}
