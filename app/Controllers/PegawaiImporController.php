<?php
declare(strict_types=1);

/** Impor data guru & karyawan dari template Excel/CSV: unggah → pratinjau → simpan. */
final class PegawaiImporController
{
    private const SESI = 'impor_pegawai';

    /** Unduh template Excel. */
    public static function template(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_KELOLA);
        $bin = PegawaiImpor::template();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="template-data-guru-karyawan.xlsx"');
        header('Content-Length: ' . strlen($bin));
        header('Cache-Control: no-store');
        echo $bin;
        exit;
    }

    /** Halaman impor; POST = unggah & periksa berkas (belum menyimpan). */
    public static function impor(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_KELOLA);
        $hasil = null;
        $galat = null;
        $berkas = null;
        $mode = input('mode') === 'perbarui' ? 'perbarui' : 'lewati';

        if (is_post()) {
            unset($_SESSION[self::SESI]);
            try {
                $berkas = PegawaiImpor::bacaUnggahan('berkas');
                $hasil = PegawaiImpor::analisis($berkas['baris'], $mode);
                $_SESSION[self::SESI] = [
                    'token' => bin2hex(random_bytes(16)),
                    'mode'  => $mode,
                    'nama'  => $berkas['nama'],
                    'baris' => $berkas['baris'],
                ];
            } catch (RuntimeException $e) {
                $galat = $e->getMessage();
            }
        }

        view('pegawai/impor', [
            'title'   => 'Impor Data Guru & Karyawan',
            'hasil'   => $hasil,
            'galat'   => $galat,
            'mode'    => $mode,
            'berkas'  => $berkas,
            'token'   => $_SESSION[self::SESI]['token'] ?? '',
            'jurusan' => DB::all('SELECT kode, nama FROM jurusan ORDER BY kode'),
        ]);
    }

    /** Simpan hasil pratinjau. Data diperiksa ulang agar tetap sesuai keadaan database saat ini. */
    public static function simpan(): void
    {
        require_role(...ROLES_KEPEGAWAIAN_KELOLA);
        if (!is_post()) {
            redirect('pegawai/impor');
        }
        $sesi = $_SESSION[self::SESI] ?? null;
        if (!$sesi || !hash_equals($sesi['token'], (string)input('token'))) {
            flash('warning', 'Sesi impor sudah berakhir atau sudah disimpan. Unggah ulang berkasnya bila perlu.');
            redirect('pegawai/impor');
        }
        unset($_SESSION[self::SESI]);
        $hasil = PegawaiImpor::analisis($sesi['baris'], $sesi['mode']);
        $n = PegawaiImpor::simpan($hasil);
        $galat = count(array_filter($hasil, static fn($r) => $r['aksi'] === 'galat'));
        $lewati = count(array_filter($hasil, static fn($r) => $r['aksi'] === 'lewati'));

        $pesan = 'Impor dari ' . $sesi['nama'] . ' selesai: ' . $n['baru'] . ' data baru ditambahkan'
            . ($sesi['mode'] === 'perbarui' ? ', ' . $n['perbarui'] . ' data diperbarui' : '')
            . ($lewati ? ', ' . $lewati . ' dilewati' : '') . '.';
        flash($n['baru'] + $n['perbarui'] > 0 ? 'success' : 'warning', $pesan);
        if ($galat) {
            flash('warning', $galat . ' baris tidak diimpor karena ada kesalahan. Perbaiki di berkas lalu impor ulang; data yang sudah masuk akan dilewati.');
        }
        redirect('pegawai', ['aktif' => 'semua']);
    }
}
