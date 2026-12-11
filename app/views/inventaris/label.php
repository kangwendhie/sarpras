<?php
/** @var array $label  @var string $ukuran */
$sekolah = setting('nama_sekolah', 'Sekolah');
$logo = setting('logo');
$toolbar = '<span class="ms-2 small text-muted">' . angka(count($label)) . ' label dari ' . angka($jumlahBrg) . ' barang · ukuran ' . e($ukuran) . '</span>';
?>
<?php if (!$label): ?>
    <div class="text-center text-muted py-5">Tidak ada barang yang dipilih untuk dicetak labelnya.</div>
<?php else: ?>
    <?php if ($terpotong): ?>
        <div class="alert alert-warning no-print">Jumlah label dibatasi 1.000 per cetak. Saring data inventaris lebih sempit untuk mencetak sisanya.</div>
    <?php endif; ?>
    <?php if (qr_url_lokal()): ?>
        <div class="alert alert-warning no-print small">
            QR berisi alamat <code><?= e(base_url()) ?></code> yang tidak bisa dibuka dari HP. Atur <strong>URL aplikasi</strong> di Pengaturan Sekolah
            (mis. <code>http://192.168.1.10/sarpras</code>) sebelum mencetak.
        </div>
    <?php endif; ?>
    <div class="label-grid label-<?= e($ukuran) ?>">
        <?php foreach ($label as $r): ?>
            <div class="label-item">
                <div class="label-qr" data-qr="<?= e(qr_url((int)$r['id'])) ?>" data-qr-label="QR <?= e($r['kode']) ?>"></div>
                <div class="label-text">
                    <div class="label-sekolah">
                        <?php if ($logo && $ukuran !== 'kecil'): ?><img src="<?= e($logo) ?>" alt=""><?php endif; ?>
                        <span><?= e($sekolah) ?></span>
                    </div>
                    <div class="label-nama"><?= e($r['nama']) ?></div>
                    <div class="label-kode"><?= e($r['kode']) ?><?= $r['urut'] ? ' <span class="label-urut">#' . e($r['urut']) . '</span>' : '' ?></div>
                    <?php if ($ukuran !== 'kecil'): ?>
                        <div class="label-info">
                            <?= e($r['lokasi_nama'] ?? '-') ?><?= $r['jurusan_kode'] ? ' · ' . e($r['jurusan_kode']) : '' ?><?= $r['tahun_perolehan'] ? ' · ' . e($r['tahun_perolehan']) : '' ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
