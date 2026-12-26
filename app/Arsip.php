<?php
declare(strict_types=1);

/**
 * Penyimpanan berkas arsip kepegawaian (scan SK, foto pegawai).
 * Berkas disimpan di storage/arsip/ (tidak bisa dibuka langsung dari browser) dengan nama acak,
 * dan hanya dikirim lewat controller setelah hak akses diperiksa.
 */
final class Arsip
{
    public const MAKS_SK_MB = 5;
    public const MAKS_FOTO_MB = 2;

    /** Jenis berkas yang diterima: ekstensi => [tanda awal berkas (magic bytes), Content-Type]. */
    private const JENIS = [
        'pdf' => ['%PDF-', 'application/pdf'],
        'jpg' => ["\xFF\xD8\xFF", 'image/jpeg'],
        'png' => ["\x89PNG\r\n\x1A\n", 'image/png'],
    ];

    private static function dir(): string
    {
        return BASE_PATH . '/storage/arsip';
    }

    /**
     * Simpan berkas unggahan. Mengembalikan [path_relatif, nama_asli] atau string pesan kesalahan,
     * atau null bila tidak ada berkas yang diunggah.
     *
     * @param string[] $boleh ekstensi yang diterima, mis. ['pdf', 'jpg', 'png']
     */
    public static function simpan(string $field, string $folder, array $boleh, int $maksMb): array|string|null
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || !is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $label = strtoupper(implode(', ', array_map(static fn($x) => $x === 'jpg' ? 'JPG' : $x, $boleh)));
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > $maksMb * 1024 * 1024) {
            return "Ukuran berkas maksimal $maksMb MB.";
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            return 'Berkas gagal diunggah. Silakan coba lagi.';
        }
        $awal = (string)file_get_contents($f['tmp_name'], false, null, 0, 16);
        $ext = null;
        foreach ($boleh as $x) {
            if (isset(self::JENIS[$x]) && str_starts_with($awal, self::JENIS[$x][0])) {
                $ext = $x;
                break;
            }
        }
        if ($ext === null) {
            return "Jenis berkas harus $label.";
        }
        $dir = self::dir() . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return 'Folder penyimpanan storage/arsip tidak dapat dibuat. Periksa izin folder storage.';
        }
        $nama = date('Ym') . '-' . bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
            return 'Berkas gagal disimpan. Periksa izin folder storage.';
        }
        $asli = trim(preg_replace('/[^\pL\pN ._()-]+/u', '_', basename((string)$f['name'])) ?? '', ' ._');
        return [$folder . '/' . $nama, mb_substr($asli !== '' ? $asli : 'berkas.' . $ext, 0, 200)];
    }

    /** Hapus berkas arsip (aman terhadap path di luar storage/arsip). */
    public static function hapus(?string $path): void
    {
        $full = self::lokasi($path);
        if ($full !== null) {
            @unlink($full);
        }
    }

    private static function lokasi(?string $path): ?string
    {
        if ($path === null || $path === '' || !preg_match('~^[a-z]+/[0-9]{6}-[0-9a-f]{24}\.(pdf|jpg|png)$~', $path)) {
            return null;
        }
        $full = self::dir() . '/' . $path;
        return is_file($full) ? $full : null;
    }

    /** Kirim berkas ke browser (ditampilkan langsung; PDF/gambar terbuka di tab baru). */
    public static function kirim(?string $path, string $namaUnduh, bool $unduh = false): never
    {
        $full = self::lokasi($path);
        if ($full === null) {
            abort(404, 'Berkas arsip tidak ditemukan.');
        }
        $ext = pathinfo($full, PATHINFO_EXTENSION);
        $nama = preg_replace('/[^A-Za-z0-9 ._()-]+/', '_', $namaUnduh) ?: 'berkas.' . $ext;
        if (strtolower(pathinfo($nama, PATHINFO_EXTENSION)) !== $ext) {
            $nama .= '.' . $ext;
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . self::JENIS[$ext][1]);
        header('Content-Length: ' . filesize($full));
        header('Content-Disposition: ' . ($unduh ? 'attachment' : 'inline') . '; filename="' . $nama . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=600');
        readfile($full);
        exit;
    }
}
