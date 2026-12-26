<?php
declare(strict_types=1);

/** Riwayat perubahan data guru & karyawan: siapa mengubah apa, dari formulir KTU, impor, atau oleh pegawai sendiri. */
final class PegawaiLog
{
    public const SUMBER = [
        'form'    => 'Formulir kepegawaian',
        'impor'   => 'Impor Excel',
        'mandiri' => 'Diperbarui sendiri',
    ];

    /** Simpan perubahan (hanya kolom yang nilainya berbeda). Tidak menyimpan apa pun bila tidak ada perubahan. */
    public static function catat(int $pegawaiId, array $lama, array $baru, string $sumber): void
    {
        $ubah = [];
        foreach ($baru as $k => $v) {
            if (in_array($k, ['updated_at', 'created_at'], true) || !array_key_exists($k, $lama)) {
                continue;
            }
            if ((string)($lama[$k] ?? '') !== (string)($v ?? '')) {
                $ubah[$k] = [$lama[$k], $v];
            }
        }
        if (!$ubah) {
            return;
        }
        DB::insert('pegawai_log', [
            'pegawai_id' => $pegawaiId,
            'user_id'    => uid() ?: null,
            'sumber'     => isset(self::SUMBER[$sumber]) ? $sumber : 'form',
            'perubahan'  => json_encode($ubah, JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
    }

    /** Riwayat satu pegawai, terbaru dulu. */
    public static function daftar(int $pegawaiId, int $batas = 15): array
    {
        $rows = DB::all('SELECT l.*, u.nama AS user_nama FROM pegawai_log l LEFT JOIN users u ON u.id = l.user_id
                          WHERE l.pegawai_id = ? ORDER BY l.id DESC LIMIT ' . $batas, [$pegawaiId]);
        foreach ($rows as &$r) {
            $r['perubahan'] = json_decode((string)$r['perubahan'], true) ?: [];
        }
        return $rows;
    }

    /** Pegawai yang memperbarui datanya sendiri dalam beberapa hari terakhir (untuk pemberitahuan KTU). */
    public static function terbaruMandiri(int $hari = 14, int $batas = 5): array
    {
        $sejak = date('Y-m-d H:i:s', strtotime("-$hari days"));
        return DB::all("SELECT p.id, p.nama, p.gelar_depan, p.gelar_belakang, MAX(l.created_at) AS waktu, COUNT(*) AS kali
                          FROM pegawai_log l JOIN pegawai p ON p.id = l.pegawai_id
                         WHERE l.sumber = 'mandiri' AND l.created_at >= ?
                         GROUP BY p.id, p.nama, p.gelar_depan, p.gelar_belakang ORDER BY waktu DESC LIMIT $batas", [$sejak]);
    }

    public static function label(string $kolom): string
    {
        static $peta = null;
        if ($peta === null) {
            $peta = ['jurusan_id' => 'Jurusan', 'foto' => 'Foto', 'jenis_kelamin' => 'Jenis Kelamin'];
            foreach (PegawaiImpor::kolom() as $k => $def) {
                $peta[$k] ??= preg_replace('/\s*\(.*\)$/', '', $def[0]);
            }
        }
        return $peta[$kolom] ?? ucwords(str_replace('_', ' ', $kolom));
    }

    /** Nilai yang mudah dibaca untuk ditampilkan di riwayat. */
    public static function nilai(string $kolom, mixed $v): string
    {
        if ($v === null || $v === '') {
            return '(kosong)';
        }
        return match ($kolom) {
            'jenis'              => JENIS_PEGAWAI[$v] ?? (string)$v,
            'status_kepegawaian' => STATUS_PEGAWAI[$v] ?? (string)$v,
            'jenis_kelamin'      => $v === 'P' ? 'Perempuan' : 'Laki-laki',
            'aktif'              => $v ? 'Aktif' : 'Tidak aktif',
            'jurusan_id'         => (string)(DB::val('SELECT kode FROM jurusan WHERE id = ?', [$v]) ?: '(dihapus)'),
            'foto'               => 'foto baru',
            'tanggal_lahir', 'tmt_kerja' => tgl((string)$v),
            default              => mb_strimwidth((string)$v, 0, 80, '…'),
        };
    }
}
