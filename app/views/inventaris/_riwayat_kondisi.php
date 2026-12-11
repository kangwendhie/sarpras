<?php
/** Daftar riwayat perubahan kondisi. @var array $riwayat */
$sumberLabel = ['scan' => 'pindai QR', 'detail' => 'halaman detail', 'form' => 'ubah data'];
$fmt = static function (array $l, string $akhiran): string {
    return angka($l['baik_' . $akhiran]) . ' / ' . angka($l['rusak_ringan_' . $akhiran]) . ' / ' . angka($l['rusak_berat_' . $akhiran]);
};
?>
<?php if (!$riwayat): ?>
    <p class="text-muted small mb-0">Belum ada perubahan kondisi yang tercatat.</p>
<?php else: ?>
    <ul class="list-unstyled mb-0 riwayat-kondisi">
        <?php foreach ($riwayat as $l): ?>
            <li>
                <div class="small text-muted"><?= e(tgl($l['created_at'], true)) ?> · <?= e($l['user_nama'] ?? 'Pengguna terhapus') ?> · <?= e($sumberLabel[$l['sumber']] ?? $l['sumber']) ?></div>
                <div>
                    <span class="text-muted"><?= $fmt($l, 'lama') ?></span>
                    <i class="bi bi-arrow-right mx-1" aria-label="menjadi"></i>
                    <strong><?= $fmt($l, 'baru') ?></strong>
                    <span class="visually-hidden">(baik / rusak ringan / rusak berat)</span>
                </div>
                <?php if ($l['catatan']): ?><div class="small fst-italic"><?= e($l['catatan']) ?></div><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="form-text mt-2">Urutan angka: baik / rusak ringan / rusak berat.</div>
<?php endif; ?>
