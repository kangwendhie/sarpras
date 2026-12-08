<?php
/**
 * @var array $ttd       baris atas: daftar [jabatan_atas, jabatan, nama, nip]; tempat & tanggal di kolom terakhir
 * @var array $ttdBawah  (opsional) baris bawah di tengah, mis. "Mengetahui, Kepala Sekolah"
 */
$kolom = static function (array $t, bool $tanggal): string {
    [$atas, $jabatan, $nama, $nip] = $t;
    return '<div>'
        . '<div class="jab">' . ($tanggal ? '<div>' . e(setting('kota', '................')) . ', ' . e(tgl(date('Y-m-d'))) . '</div>' : '')
        . ($atas !== '' ? '<div>' . e($atas) . '</div>' : '') . '<div>' . e($jabatan) . '</div></div>'
        . '<div class="space"></div>'
        . '<div class="nama">' . ($nama !== '' ? e($nama) : '(...................................)') . '</div>'
        . '<div>' . ($nip ? 'NIP. ' . e($nip) : '&nbsp;') . '</div></div>';
};
?>
<div class="ttd">
    <?php foreach ($ttd as $i => $t): ?><?= $kolom($t, $i === count($ttd) - 1) ?><?php endforeach; ?>
</div>
<?php if (!empty($ttdBawah)): ?>
    <div class="ttd ttd-bawah">
        <?php foreach ($ttdBawah as $t): ?><?= $kolom($t, false) ?><?php endforeach; ?>
    </div>
<?php endif; ?>
