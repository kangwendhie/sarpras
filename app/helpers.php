<?php
declare(strict_types=1);

function cfg(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['__config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $route = 'dashboard', array $params = []): string
{
    $params = array_filter($params, static fn($v) => $v !== null && $v !== '');
    return 'index.php?' . http_build_query(['r' => $route] + $params);
}

/** URL halaman saat ini dengan sebagian parameter diganti. */
function url_with(array $replace): string
{
    $q = array_merge($_GET, $replace);
    $r = $q['r'] ?? 'dashboard';
    unset($q['r']);
    return url($r, $q);
}

function asset(string $path): string
{
    return 'assets/' . $path . '?v=' . APP_VERSION;
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Ambil input POST (string di-trim). */
function input(string $key, mixed $default = ''): mixed
{
    $v = $_POST[$key] ?? $default;
    // Isian berbentuk array (name="x[]") dibaca langsung dari $_POST; di sini diabaikan agar tidak memicu galat.
    return is_string($v) ? trim($v) : (is_array($v) ? $default : $v);
}

/** Isian POST apa adanya (tanpa trim, mis. kata sandi); bukan teks -> string kosong. */
function input_raw(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? $v : '';
}

/** Ambil parameter GET (string di-trim). */
function query(string $key, mixed $default = ''): mixed
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : (is_array($v) ? $default : $v);
}

function int_or_null(mixed $v): ?int
{
    return ($v === '' || $v === null || !is_numeric($v)) ? null : (int)$v;
}

/** Ubah input angka (boleh berformat 1.500.000) menjadi float. */
function to_number(mixed $v): float
{
    if (is_int($v) || is_float($v)) {
        return (float)$v;
    }
    $v = trim((string)$v);
    if ($v === '') {
        return 0.0;
    }
    // Format Indonesia: titik ribuan, koma desimal.
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $v)) {
        $v = str_replace(['.', ','], ['', '.'], $v);
    } else {
        $v = str_replace(',', '.', $v);
    }
    return is_numeric($v) ? (float)$v : 0.0;
}

/* ---------- Flash & CSRF ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        abort(419, 'Sesi formulir telah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Pengguna & hak akses ---------- */

function user(): ?array
{
    return Auth::user();
}

function uid(): int
{
    return (int)(Auth::user()['id'] ?? 0);
}

function has_role(string ...$roles): bool
{
    $u = Auth::user();
    return $u !== null && in_array($u['role'], $roles, true);
}

function require_role(string ...$roles): void
{
    if (!has_role(...$roles)) {
        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}

function role_label(?string $role): string
{
    return ROLES[$role] ?? (string)$role;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $titles = [403 => 'Akses Ditolak', 404 => 'Halaman Tidak Ditemukan', 419 => 'Sesi Kedaluwarsa'];
    view('errors/error', [
        'title'   => $titles[$code] ?? 'Terjadi Kesalahan',
        'code'    => $code,
        'message' => $message,
    ], Auth::user() ? 'app' : 'blank');
    exit;
}

/* ---------- View ---------- */

function view(string $__name, array $__data = [], string $__layout = 'app'): void
{
    $__file = BASE_PATH . '/app/views/' . $__name . '.php';
    if (!is_file($__file)) {
        throw new RuntimeException("View tidak ditemukan: $__name");
    }
    extract($__data, EXTR_SKIP);
    ob_start();
    require $__file;
    $content = ob_get_clean();
    if ($__layout === '') {
        echo $content;
        return;
    }
    require BASE_PATH . '/app/views/layouts/' . $__layout . '.php';
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (DB::all('SELECT kunci, nilai FROM pengaturan') as $row) {
                $cache[$row['kunci']] = (string)$row['nilai'];
            }
        } catch (Throwable) {
            // tabel belum ada (belum instalasi)
        }
    }
    return ($cache[$key] ?? '') !== '' ? $cache[$key] : $default;
}

function app_name(): string
{
    return setting('nama_aplikasi', (string)cfg('app_name', 'SIM Sarpras Sekolah'));
}

/* ---------- Format ---------- */

function rupiah(mixed $n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function angka(mixed $n, int $dec = 0): string
{
    return number_format((float)$n, $dec, ',', '.');
}

function tgl(?string $dt, bool $withTime = false): string
{
    if ($dt === null || $dt === '' || str_starts_with($dt, '0000')) {
        return '-';
    }
    $ts = strtotime($dt);
    if ($ts === false) {
        return '-';
    }
    $s = date('j', $ts) . ' ' . BULAN[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($withTime) {
        $s .= ', ' . date('H:i', $ts);
    }
    return $s;
}

/** Nilai untuk input datetime-local. */
function dt_input(?string $dt): string
{
    return $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
}

/** Ubah nilai input datetime-local/date menjadi 'Y-m-d H:i:s'. */
function dt_db(string $v, string $defaultTime = '00:00:00'): ?string
{
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
        $v .= ' ' . $defaultTime;
    }
    $ts = strtotime(str_replace('T', ' ', $v));
    return $ts === false ? null : date('Y-m-d H:i:s', $ts);
}

function sisa_waktu(string $deadline): string
{
    $diff = strtotime($deadline) - time();
    if ($diff <= 0) {
        return 'sudah berakhir';
    }
    $hari = intdiv($diff, 86400);
    $jam = intdiv($diff % 86400, 3600);
    $menit = intdiv($diff % 3600, 60);
    if ($hari > 0) {
        return "$hari hari $jam jam lagi";
    }
    if ($jam > 0) {
        return "$jam jam $menit menit lagi";
    }
    return "$menit menit lagi";
}

function status_label(string $status): string
{
    return STATUS_PENGAJUAN[$status][0] ?? $status;
}

function status_badge(string $status): string
{
    [$label, $color] = STATUS_PENGAJUAN[$status] ?? [$status, 'secondary'];
    return '<span class="badge badge-status text-bg-' . e($color) . '">' . e($label) . '</span>';
}

function prioritas_badge(?string $p): string
{
    [$label, $color] = PRIORITAS[$p ?? ''] ?? ['-', 'light'];
    return '<span class="badge rounded-pill border border-' . e($color) . ' text-' . e($color) . '">' . e($label) . '</span>';
}

function selected(mixed $a, mixed $b): string
{
    return (string)$a === (string)$b ? ' selected' : '';
}

function checked(bool $cond): string
{
    return $cond ? ' checked' : '';
}

/* ---------- Pagination ---------- */

/**
 * @return array{rows: array, page: int, pages: int, total: int, per_page: int, offset: int}
 */
function paginate(string $countSql, string $sql, array $params, int $perPage = 20): array
{
    $total = (int)DB::val($countSql, $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, (int)query('page', '1')), $pages);
    $offset = ($page - 1) * $perPage;
    $rows = DB::all($sql . ' LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);
    return compact('rows', 'page', 'pages', 'total', 'offset') + ['per_page' => $perPage];
}

function pager(array $pg): string
{
    if ($pg['pages'] <= 1) {
        return '<div class="small text-muted">Total ' . angka($pg['total']) . ' data</div>';
    }
    $html = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">';
    $html .= '<div class="small text-muted">Menampilkan ' . angka($pg['offset'] + 1) . '–'
        . angka(min($pg['offset'] + $pg['per_page'], $pg['total'])) . ' dari ' . angka($pg['total']) . ' data</div>';
    $html .= '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0">';
    $start = max(1, $pg['page'] - 2);
    $end = min($pg['pages'], $pg['page'] + 2);
    $item = static function (int $p, string $label, bool $active = false, bool $disabled = false): string {
        $cls = 'page-item' . ($active ? ' active' : '') . ($disabled ? ' disabled' : '');
        $aria = $active ? ' aria-current="page"' : '';
        return '<li class="' . $cls . '"><a class="page-link" href="' . e(url_with(['page' => $p])) . '"' . $aria . '>' . $label . '</a></li>';
    };
    $html .= $item(max(1, $pg['page'] - 1), '&laquo;', false, $pg['page'] === 1);
    for ($p = $start; $p <= $end; $p++) {
        $html .= $item($p, (string)$p, $p === $pg['page']);
    }
    $html .= $item(min($pg['pages'], $pg['page'] + 1), '&raquo;', false, $pg['page'] === $pg['pages']);
    return $html . '</ul></nav></div>';
}

/* ---------- Ekspor ---------- */

/** Unduh CSV (pemisah titik koma agar langsung terbaca Excel berbahasa Indonesia). */
function csv_download(string $filename, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header, ';', '"', '');
    foreach ($rows as $row) {
        $row = array_map(static function ($v) {
            $v = (string)($v ?? '');
            // Deretan angka panjang (NIP/NIK/NUPTK/telepon) atau berawalan 0: tulis sebagai teks agar Excel tidak
            // mengubahnya menjadi 1,98701E+17 atau membuang angka 0 di depan.
            if (preg_match('/^\d{11,}$|^0\d+$/', $v)) {
                return '="' . $v . '"';
            }
            // Cegah formula injection saat dibuka di spreadsheet.
            return preg_match('/^[=+\-@\t\r]/', $v) && !is_numeric($v) ? "'" . $v : $v;
        }, $row);
        fputcsv($out, $row, ';', '"', '');
    }
    fclose($out);
    exit;
}

/** URL dasar aplikasi (untuk isi QR code). Bisa diatur di Pengaturan Sekolah. */
function base_url(): string
{
    $set = rtrim(setting('base_url'), '/');
    if ($set !== '') {
        return $set;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $host = preg_replace('/[^A-Za-z0-9.:\[\]-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/** Alamat yang disimpan dalam QR code barang inventaris. */
function qr_url(int $inventarisId): string
{
    return base_url() . '/index.php?r=scan&id=' . $inventarisId;
}

/** QR berisi alamat localhost tidak bisa dibuka dari HP lain. */
function qr_url_lokal(): bool
{
    $host = (string)parse_url(base_url(), PHP_URL_HOST);
    return in_array(strtolower($host), ['localhost', '127.0.0.1', '::1', '[::1]'], true);
}

function is_installed(): bool
{
    return is_file(BASE_PATH . '/storage/installed.lock');
}

/* ---------- Kepegawaian ---------- */

/** Nama lengkap dengan gelar, mis. "Dra. Siti Aminah, M.Pd." */
function nama_gelar(array $p): string
{
    $nama = trim(($p['gelar_depan'] ?? '') . ' ' . ($p['nama'] ?? ''));
    $belakang = trim((string)($p['gelar_belakang'] ?? ''));
    return $belakang !== '' ? $nama . ', ' . $belakang : $nama;
}

/** Validasi isian tanggal (YYYY-MM-DD). Mengembalikan tanggal atau null bila kosong/tidak valid. */
function tanggal_db(mixed $v): ?string
{
    $v = trim((string)$v);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
        return null;
    }
    return $v;
}

/** Tahun ajaran berjalan, mis. "2026/2027" (tahun ajaran baru dimulai Juli). */
function tahun_ajaran_sekarang(): string
{
    $y = (int)date('Y');
    return (int)date('n') >= 7 ? $y . '/' . ($y + 1) : ($y - 1) . '/' . $y;
}

function semester_sekarang(): string
{
    return (int)date('n') >= 7 ? 'ganjil' : 'genap';
}

/** Daftar pilihan tahun ajaran: 5 tahun ke belakang s.d. 1 tahun ke depan, ditambah yang sudah ada di data. */
function pilihan_tahun_ajaran(array $tambahan = []): array
{
    $awal = (int)substr(tahun_ajaran_sekarang(), 0, 4);
    $out = [];
    for ($y = $awal + 1; $y >= $awal - 5; $y--) {
        $out[] = $y . '/' . ($y + 1);
    }
    $out = array_unique(array_merge($out, array_filter($tambahan)));
    rsort($out);
    return array_values($out);
}

/** ID data guru/karyawan milik pengguna yang sedang masuk (0 bila akunnya tidak terhubung). */
function pegawai_saya_id(): int
{
    return (int)(user()['pegawai_id'] ?? 0);
}

/** Lencana status arsip SK. */
function sk_status_badge(?string $status): string
{
    [$label, $warna] = STATUS_SK[$status ?? 'terverifikasi'] ?? STATUS_SK['terverifikasi'];
    return '<span class="badge text-bg-' . $warna . '">' . e($label) . '</span>';
}
