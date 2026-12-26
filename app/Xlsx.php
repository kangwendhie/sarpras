<?php
declare(strict_types=1);

/**
 * Baca/tulis berkas Excel (.xlsx) sederhana tanpa pustaka tambahan.
 * Hanya memerlukan ekstensi bawaan PHP: zlib dan dom.
 */
final class Xlsx
{
    // Gaya sel (indeks cellXfs pada styles.xml).
    public const GAYA_JUDUL_KOLOM = 1;
    public const GAYA_JUDUL_WAJIB = 2;
    public const GAYA_TEKS = 3;
    public const GAYA_JUDUL = 4;
    public const GAYA_BUNGKUS = 5;
    public const GAYA_TEBAL = 6;
    public const GAYA_BUNGKUS_POLOS = 7;

    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const MAKS_ISI = 40 * 1024 * 1024; // batas ukuran satu bagian setelah diekstrak

    /* ===================================================== TULIS */

    /**
     * Susun workbook. Setiap sheet:
     *  nama      : nama sheet
     *  baris     : list baris; sel = string|int|float|null atau ['v' => nilai, 's' => gaya]
     *  lebar     : lebar kolom (karakter) berurutan
     *  gayaKolom : [indeksKolom => gaya] gaya bawaan seluruh kolom (mis. GAYA_TEKS)
     *  beku      : jumlah baris atas yang dibekukan
     *  tinggi    : [indeksBaris => tinggi]
     *  gabung    : ['A1:D1', ...]
     *  validasi  : list [indeksKolom, [pilihan...], baris awal, baris akhir] (daftar pilihan / dropdown)
     *  muatLebar : true = saat dicetak, lebar sheet dimuatkan ke satu halaman lanskap
     */
    public static function tulis(array $sheets): string
    {
        $files = [];
        $n = count($sheets);
        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $wbSheets = '';
        $wbRels = '';
        foreach (array_values($sheets) as $i => $sh) {
            $no = $i + 1;
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $no . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $nama = mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', (string)$sh['nama']), 0, 31);
            $wbSheets .= '<sheet name="' . self::x($nama) . '" sheetId="' . $no . '" r:id="rId' . $no . '"/>';
            $wbRels .= '<Relationship Id="rId' . $no . '" Type="' . self::NS_REL . '/worksheet" Target="worksheets/sheet' . $no . '.xml"/>';
            $files['xl/worksheets/sheet' . $no . '.xml'] = self::sheetXml($sh, $i === 0);
        }
        $ct .= '</Types>';
        $wbRels .= '<Relationship Id="rId' . ($n + 1) . '" Type="' . self::NS_REL . '/styles" Target="styles.xml"/>';

        $files = [
            '[Content_Types].xml' => $ct,
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="' . self::NS_REL . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="' . self::NS_MAIN . '" xmlns:r="' . self::NS_REL . '">'
                . '<bookViews><workbookView activeTab="0"/></bookViews><sheets>' . $wbSheets . '</sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wbRels . '</Relationships>',
            'xl/styles.xml' => self::stylesXml(),
        ] + $files;
        return self::zip($files);
    }

    public static function kolom(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    private static function sheetXml(array $sh, bool $aktif): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="' . self::NS_MAIN . '" xmlns:r="' . self::NS_REL . '">';
        if (!empty($sh['muatLebar'])) {
            $x .= '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>';
        }
        $x .= '<sheetViews><sheetView workbookViewId="0"' . ($aktif ? ' tabSelected="1"' : '') . '>';
        if (!empty($sh['beku'])) {
            $b = (int)$sh['beku'];
            $x .= '<pane ySplit="' . $b . '" topLeftCell="A' . ($b + 1) . '" activePane="bottomLeft" state="frozen"/>'
                . '<selection pane="bottomLeft" activeCell="A' . ($b + 1) . '" sqref="A' . ($b + 1) . '"/>';
        }
        $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';

        $lebar = $sh['lebar'] ?? [];
        $gayaKolom = $sh['gayaKolom'] ?? [];
        $jmlKolom = max(count($lebar), $gayaKolom ? max(array_keys($gayaKolom)) + 1 : 0);
        if ($jmlKolom) {
            $x .= '<cols>';
            for ($c = 0; $c < $jmlKolom; $c++) {
                $x .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . (float)($lebar[$c] ?? 12) . '" customWidth="1"'
                    . (isset($gayaKolom[$c]) ? ' style="' . (int)$gayaKolom[$c] . '"' : '') . '/>';
            }
            $x .= '</cols>';
        }

        $x .= '<sheetData>';
        foreach (array_values($sh['baris'] ?? []) as $r => $baris) {
            $no = $r + 1;
            $ht = $sh['tinggi'][$r] ?? null;
            $x .= '<row r="' . $no . '"' . ($ht ? ' ht="' . (float)$ht . '" customHeight="1"' : '') . '>';
            foreach (array_values($baris) as $c => $sel) {
                $gaya = $gayaKolom[$c] ?? 0;
                if (is_array($sel)) {
                    $gaya = (int)($sel['s'] ?? $gaya);
                    $sel = $sel['v'] ?? null;
                }
                if ($sel === null || $sel === '') {
                    continue;
                }
                $ref = self::kolom($c) . $no;
                $s = $gaya ? ' s="' . $gaya . '"' : '';
                if (is_int($sel) || is_float($sel)) {
                    $x .= '<c r="' . $ref . '"' . $s . '><v>' . $sel . '</v></c>';
                } else {
                    $x .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . self::x((string)$sel) . '</t></is></c>';
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';

        if (!empty($sh['gabung'])) {
            $x .= '<mergeCells count="' . count($sh['gabung']) . '">';
            foreach ($sh['gabung'] as $ref) {
                $x .= '<mergeCell ref="' . self::x($ref) . '"/>';
            }
            $x .= '</mergeCells>';
        }
        $dv = '';
        $jmlDv = 0;
        foreach ($sh['validasi'] ?? [] as [$c, $pilihan, $awal, $akhir]) {
            $daftar = implode(',', array_filter($pilihan, static fn($p) => !preg_match('/[",]/', (string)$p)));
            if ($daftar === '' || strlen($daftar) > 250) {
                continue;
            }
            $kol = self::kolom((int)$c);
            $dv .= '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" errorStyle="warning"'
                . ' errorTitle="Isian tidak dikenal" error="' . self::x('Pilih salah satu: ' . str_replace(',', ', ', $daftar)) . '"'
                . ' sqref="' . $kol . $awal . ':' . $kol . $akhir . '"><formula1>"' . self::x($daftar) . '"</formula1></dataValidation>';
            $jmlDv++;
        }
        if ($jmlDv) {
            $x .= '<dataValidations count="' . $jmlDv . '">' . $dv . '</dataValidations>';
        }
        $x .= '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>';
        if (!empty($sh['muatLebar'])) {
            $x .= '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>';
        }
        return $x . '</worksheet>';
    }

    private static function stylesXml(): string
    {
        $border = '<border><left style="thin"><color rgb="FF9AA5B1"/></left><right style="thin"><color rgb="FF9AA5B1"/></right>'
            . '<top style="thin"><color rgb="FF9AA5B1"/></top><bottom style="thin"><color rgb="FF9AA5B1"/></bottom><diagonal/></border>';
        $judul = '<alignment horizontal="center" vertical="center" wrapText="1"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="' . self::NS_MAIN . '">'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/><family val="2"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDDEBF7"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFCE4D6"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $border . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $judul . '</xf>'
            . '<xf numFmtId="49" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">' . $judul . '</xf>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    /** Escape teks untuk XML dan buang karakter kendali yang tidak sah. */
    private static function x(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s) ?? '';
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Susun arsip ZIP (dipakai format .xlsx). */
    private static function zip(array $files): string
    {
        $t = getdate();
        $waktu = ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2);
        $tanggal = (max(0, $t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
        $data = '';
        $pusat = '';
        foreach ($files as $nama => $isi) {
            $crc = crc32($isi);
            $panjang = strlen($isi);
            $metode = 0;
            $padat = $isi;
            if (function_exists('gzdeflate')) {
                $c = gzdeflate($isi, 6);
                if ($c !== false && strlen($c) < $panjang) {
                    $metode = 8;
                    $padat = $c;
                }
            }
            $offset = strlen($data);
            $data .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $metode, $waktu, $tanggal, $crc, strlen($padat), $panjang, strlen($nama), 0)
                . $nama . $padat;
            $pusat .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, $metode, $waktu, $tanggal, $crc, strlen($padat), $panjang,
                    strlen($nama), 0, 0, 0, 0, 0, $offset) . $nama;
        }
        $n = count($files);
        return $data . $pusat . pack('VvvvvVVv', 0x06054b50, 0, 0, $n, $n, strlen($pusat), strlen($data), 0);
    }

    /* ===================================================== BACA */

    /**
     * Baca semua sheet. Nilai sel berupa string, atau float untuk sel angka/tanggal Excel.
     * @return list<array{nama:string, baris:array<int, array<int, string|float>>}>
     * @throws RuntimeException bila berkas bukan .xlsx yang sah
     */
    public static function baca(string $path, int $maksBaris = 5000): array
    {
        $bin = (string)file_get_contents($path);
        if (!str_starts_with($bin, "PK\x03\x04")) {
            throw new RuntimeException('Berkas bukan file Excel .xlsx yang sah.');
        }
        $zip = self::daftarZip($bin);
        $ambil = static fn(string $nama): ?string => self::isiZip($bin, $zip, $nama);

        $wb = $ambil('xl/workbook.xml');
        if ($wb === null) {
            throw new RuntimeException('Berkas bukan file Excel .xlsx yang sah (workbook tidak ditemukan).');
        }
        $rels = [];
        if (($r = $ambil('xl/_rels/workbook.xml.rels')) !== null) {
            foreach (self::dom($r)->getElementsByTagNameNS('*', 'Relationship') as $el) {
                $target = $el->getAttribute('Target');
                $target = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . $target;
                $rels[$el->getAttribute('Id')] = self::rapikanPath($target);
            }
        }
        $teksBersama = [];
        if (($ss = $ambil('xl/sharedStrings.xml')) !== null) {
            foreach (self::dom($ss)->getElementsByTagNameNS('*', 'si') as $si) {
                $teksBersama[] = self::teksSi($si);
            }
        }

        $hasil = [];
        $urut = 0;
        foreach (self::dom($wb)->getElementsByTagNameNS('*', 'sheet') as $el) {
            $urut++;
            $rid = '';
            foreach ($el->attributes as $a) {
                if ($a->localName === 'id') {
                    $rid = $a->value;
                }
            }
            $path = $rels[$rid] ?? 'xl/worksheets/sheet' . $urut . '.xml';
            $xml = $ambil($path);
            if ($xml === null) {
                continue;
            }
            $hasil[] = ['nama' => $el->getAttribute('name'), 'baris' => self::bacaSheet($xml, $teksBersama, $maksBaris)];
        }
        return $hasil;
    }

    private static function bacaSheet(string $xml, array $teksBersama, int $maksBaris): array
    {
        $baris = [];
        $noBaris = 0;
        foreach (self::dom($xml)->getElementsByTagNameNS('*', 'row') as $row) {
            $noBaris = (int)$row->getAttribute('r') ?: $noBaris + 1;
            if (count($baris) >= $maksBaris) {
                break;
            }
            $sel = [];
            $kol = -1;
            foreach ($row->childNodes as $c) {
                if (!$c instanceof DOMElement || $c->localName !== 'c') {
                    continue;
                }
                $ref = $c->getAttribute('r');
                $kol = preg_match('/^([A-Z]+)/', $ref, $m) ? self::indeksKolom($m[1]) : $kol + 1;
                $t = $c->getAttribute('t');
                $v = null;
                $is = null;
                foreach ($c->childNodes as $n) {
                    if ($n instanceof DOMElement) {
                        if ($n->localName === 'v') {
                            $v = $n->textContent;
                        } elseif ($n->localName === 'is') {
                            $is = $n;
                        }
                    }
                }
                $nilai = match ($t) {
                    's'         => $teksBersama[(int)$v] ?? '',
                    'inlineStr' => $is ? self::teksSi($is) : '',
                    'str', 'd'  => (string)$v,
                    'b'         => $v === '1' ? 'TRUE' : 'FALSE',
                    'e'         => '',
                    default     => ($v !== null && is_numeric($v)) ? (float)$v : (string)$v,
                };
                if ($nilai !== '') {
                    $sel[$kol] = $nilai;
                }
            }
            if ($sel) {
                $baris[$noBaris] = $sel;
            }
        }
        return $baris;
    }

    private static function indeksKolom(string $huruf): int
    {
        $n = 0;
        foreach (str_split($huruf) as $h) {
            $n = $n * 26 + (ord($h) - 64);
        }
        return $n - 1;
    }

    /** Teks dari <si>/<is>: gabungan <t> langsung dan <r><t>, tanpa teks fonetik <rPh>. */
    private static function teksSi(DOMElement $si): string
    {
        $s = '';
        foreach ($si->childNodes as $n) {
            if (!$n instanceof DOMElement) {
                continue;
            }
            if ($n->localName === 't') {
                $s .= $n->textContent;
            } elseif ($n->localName === 'r') {
                foreach ($n->childNodes as $t) {
                    if ($t instanceof DOMElement && $t->localName === 't') {
                        $s .= $t->textContent;
                    }
                }
            }
        }
        return $s;
    }

    private static function dom(string $xml): DOMDocument
    {
        if (stripos($xml, '<!DOCTYPE') !== false) {
            throw new RuntimeException('Isi berkas Excel tidak dikenali.');
        }
        $d = new DOMDocument();
        if (!@$d->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('Isi berkas Excel rusak atau tidak dikenali.');
        }
        return $d;
    }

    private static function rapikanPath(string $p): string
    {
        $hasil = [];
        foreach (explode('/', $p) as $bag) {
            if ($bag === '..') {
                array_pop($hasil);
            } elseif ($bag !== '.' && $bag !== '') {
                $hasil[] = $bag;
            }
        }
        return implode('/', $hasil);
    }

    /** Daftar isi arsip ZIP dari central directory. */
    private static function daftarZip(string $bin): array
    {
        $eocd = strrpos($bin, "PK\x05\x06");
        if ($eocd === false || strlen($bin) < $eocd + 22) {
            throw new RuntimeException('Berkas Excel rusak (arsip tidak lengkap).');
        }
        $e = unpack('Vsig/vdisk/vcddisk/vn1/vn/Vsize/Voffset/vclen', substr($bin, $eocd, 22));
        $pos = $e['offset'];
        $isi = [];
        for ($i = 0; $i < $e['n'] && $i < 5000; $i++) {
            if (substr($bin, $pos, 4) !== "PK\x01\x02") {
                throw new RuntimeException('Berkas Excel rusak (daftar isi tidak sah).');
            }
            $h = unpack('Vsig/vmade/vneed/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/vxlen/vclen/vdisk/vint/Vext/Voffset', substr($bin, $pos, 46));
            $nama = ltrim(str_replace('\\', '/', substr($bin, $pos + 46, $h['nlen'])), '/');
            $isi[strtolower($nama)] = $h;
            $pos += 46 + $h['nlen'] + $h['xlen'] + $h['clen'];
        }
        return $isi;
    }

    private static function isiZip(string $bin, array $daftar, string $nama): ?string
    {
        $h = $daftar[strtolower($nama)] ?? null;
        if ($h === null) {
            return null;
        }
        $l = unpack('Vsig/vneed/vflag/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnlen/vxlen', substr($bin, $h['offset'], 30));
        if (($l['sig'] ?? 0) !== 0x04034b50 || $h['usize'] > self::MAKS_ISI) {
            throw new RuntimeException('Berkas Excel rusak atau terlalu besar.');
        }
        $mentah = substr($bin, $h['offset'] + 30 + $l['nlen'] + $l['xlen'], $h['csize']);
        if ($h['method'] === 0) {
            return $mentah;
        }
        if ($h['method'] === 8 && function_exists('gzinflate')) {
            $isi = @gzinflate($mentah, self::MAKS_ISI);
            if ($isi !== false) {
                return $isi;
            }
        }
        throw new RuntimeException('Berkas Excel memakai kompresi yang tidak didukung.');
    }
}
