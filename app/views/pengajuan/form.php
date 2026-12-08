<?php
$err = static fn($k) => isset($errors[$k]) && is_string($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$bolehJurusan = PengajuanService::bolehJurusan($u);
$itemRow = static function (array $it = []): string {
    ob_start(); ?>
    <tr class="item-row">
        <td class="text-muted small pt-3" data-no></td>
        <td style="min-width: 200px">
            <input class="form-control form-control-sm mb-1" name="nama_barang[]" value="<?= e($it['nama_barang'] ?? '') ?>" placeholder="Nama barang/alat" aria-label="Nama barang/alat" required>
            <textarea class="form-control form-control-sm" name="spesifikasi[]" rows="1" placeholder="Spesifikasi / merk / tipe" aria-label="Spesifikasi"><?= e($it['spesifikasi'] ?? '') ?></textarea>
        </td>
        <td style="width: 110px">
            <select class="form-select form-select-sm" name="jenis_barang[]" aria-label="Jenis">
                <?php foreach (JENIS_BARANG as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($it['jenis'] ?? 'barang', $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </td>
        <td style="width: 90px"><input type="number" min="1" class="form-control form-control-sm" name="jumlah[]" value="<?= (int)($it['jumlah'] ?? 1) ?>" data-qty aria-label="Jumlah" required></td>
        <td style="width: 100px"><input class="form-control form-control-sm" name="satuan[]" value="<?= e($it['satuan'] ?? 'unit') ?>" list="satuan-list" aria-label="Satuan"></td>
        <td style="width: 150px"><input type="number" min="0" step="1" class="form-control form-control-sm" name="harga_satuan[]" value="<?= e(isset($it['harga_satuan']) ? (string)(float)$it['harga_satuan'] : '') ?>" placeholder="0" data-price aria-label="Perkiraan harga satuan"></td>
        <td class="num pt-2 small fw-semibold" data-subtotal style="width: 130px">Rp 0</td>
        <td style="min-width: 140px"><input class="form-control form-control-sm" name="keterangan[]" value="<?= e($it['keterangan'] ?? '') ?>" placeholder="Opsional" aria-label="Keterangan"></td>
        <td><button type="button" class="btn btn-sm btn-light text-danger" data-remove aria-label="Hapus baris"><i class="bi bi-x-lg"></i></button></td>
    </tr>
    <?php return (string)ob_get_clean();
};
?>
<div class="page-header">
    <div>
        <nav aria-label="breadcrumb"><ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item"><a href="<?= e(url('pengajuan')) ?>">Pengajuan Saya</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $p ? e($p['nomor']) : 'Baru' ?></li>
        </ol></nav>
        <h1><?= e($title) ?></h1>
    </div>
</div>

<?php if ($p && $p['status'] === 'revisi'): ?>
    <div class="alert alert-warning">
        <strong><i class="bi bi-arrow-counterclockwise"></i> Pengajuan dikembalikan untuk revisi.</strong>
        <?php if ($p['catatan_sarpras'] && $p['sarpras_id']): ?><div>Catatan Wakasek Sarpras: <?= nl2br(e($p['catatan_sarpras'])) ?></div><?php endif; ?>
        <?php if ($p['catatan_kajur'] && !$p['sarpras_id']): ?><div>Catatan Ketua Jurusan: <?= nl2br(e($p['catatan_kajur'])) ?></div><?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <strong>Pengajuan belum dapat disimpan.</strong>
        <ul class="mb-0">
            <?php foreach ($errors as $k => $v): ?>
                <?php foreach ((array)$v as $msg): ?><li><?= e($msg) ?></li><?php endforeach; ?>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="card mb-4">
        <div class="card-header">Informasi Pengajuan</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="periode_id">Periode pengajuan <span class="text-danger">*</span></label>
                    <?php if ($p): ?>
                        <input class="form-control" value="<?= e($periodeInfo['nama']) ?>" disabled id="periode_id">
                    <?php else: ?>
                        <select class="form-select<?= $inv('periode_id') ?>" id="periode_id" name="periode_id" required>
                            <?php foreach ($periodes as $pr): ?>
                                <option value="<?= (int)$pr['id'] ?>"<?= selected($data['periode_id'] ?? '', $pr['id']) ?>><?= e($pr['nama']) ?> — cut off <?= e(tgl($pr['batas_pengajuan'], true)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('periode_id') ?>
                    <?php endif; ?>
                    <?php $bp = $p ? $p['batas_pengajuan'] : ($periodes[0]['batas_pengajuan'] ?? null); ?>
                    <?php if ($bp): ?><div class="form-text"><i class="bi bi-hourglass-split"></i> Cut off: <?= e(tgl($bp, true)) ?> (<?= e(sisa_waktu($bp)) ?>)</div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <span class="form-label d-block" id="jenis-label">Jenis pengajuan</span>
                    <div role="radiogroup" aria-labelledby="jenis-label">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="jenis" id="jenis-umum" value="umum"<?= checked(($data['jenis'] ?? '') !== 'jurusan') ?>>
                            <label class="form-check-label" for="jenis-umum">Pengajuan umum <span class="text-muted small">(langsung ke Wakasek Sarpras)</span></label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="jenis" id="jenis-jurusan" value="jurusan"<?= checked(($data['jenis'] ?? '') === 'jurusan') ?><?= $bolehJurusan ? '' : ' disabled' ?>>
                            <label class="form-check-label" for="jenis-jurusan">
                                Pengajuan jurusan<?= $u['jurusan_kode'] ? ' ' . e($u['jurusan_kode']) : '' ?>
                                <span class="text-muted small">
                                    <?php if (!$bolehJurusan): ?>(hanya guru/ketua jurusan)
                                    <?php elseif ($u['role'] === 'kajur'): ?>(langsung ke Wakasek Sarpras)
                                    <?php else: ?>(Ketua Jurusan → Wakasek Sarpras)<?php endif; ?>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="col-md-9">
                    <label class="form-label" for="judul">Judul / perihal <span class="text-danger">*</span></label>
                    <input class="form-control<?= $inv('judul') ?>" id="judul" name="judul" maxlength="255" value="<?= e($data['judul'] ?? '') ?>" required placeholder="mis. Penggantian komputer rusak Lab Komputer 1">
                    <?= $err('judul') ?>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="prioritas">Prioritas</label>
                    <select class="form-select" id="prioritas" name="prioritas">
                        <?php foreach (PRIORITAS as $k => [$l]): ?><option value="<?= e($k) ?>"<?= selected($data['prioritas'] ?? 'sedang', $k) ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="alasan">Alasan / kebutuhan <span class="text-danger">*</span></label>
                    <textarea class="form-control<?= $inv('alasan') ?>" id="alasan" name="alasan" rows="3" required placeholder="Jelaskan untuk apa barang/alat ini dibutuhkan dan dampaknya bagi pembelajaran."><?= e($data['alasan'] ?? '') ?></textarea>
                    <?= $err('alasan') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex align-items-center">
            <span>Daftar Barang / Alat (<span data-item-count>0</span> item)</span>
            <button type="button" class="btn btn-sm btn-outline-primary ms-auto" data-add-item><i class="bi bi-plus-lg"></i> Tambah Baris</button>
        </div>
        <div class="table-responsive">
            <table class="table item-table mb-0" data-item-table>
                <thead>
                <tr><th>#</th><th>Barang / Alat &amp; Spesifikasi</th><th>Jenis</th><th>Jumlah</th><th>Satuan</th><th>Perkiraan Harga</th><th class="num">Subtotal</th><th>Keterangan</th><th><span class="visually-hidden">Aksi</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($items as $it): ?><?= $itemRow($it) ?><?php endforeach; ?>
                </tbody>
                <tfoot>
                <tr><td colspan="6" class="text-end fw-semibold">Total perkiraan biaya</td><td class="num fw-bold" data-grand-total>Rp 0</td><td colspan="2"></td></tr>
                </tfoot>
            </table>
        </div>
        <template id="item-row-template"><?= $itemRow() ?></template>
        <datalist id="satuan-list"><?php foreach (['unit', 'buah', 'set', 'paket', 'lembar', 'rim', 'roll', 'box', 'eksemplar', 'meter', 'liter', 'galon'] as $s): ?><option value="<?= $s ?>"><?php endforeach; ?></datalist>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" name="aksi" value="ajukan" data-confirm="Kirim pengajuan sekarang? Setelah dikirim, pengajuan tidak dapat diubah kecuali dikembalikan untuk revisi.">
            <i class="bi bi-send"></i> <?= $p && $p['status'] === 'revisi' ? 'Simpan &amp; Kirim Ulang' : 'Simpan &amp; Kirim' ?>
        </button>
        <button class="btn btn-outline-primary" name="aksi" value="draft"><i class="bi bi-save"></i> <?= $p && $p['status'] === 'revisi' ? 'Simpan Perbaikan' : 'Simpan sebagai Draft' ?></button>
        <a class="btn btn-light" href="<?= e($p ? url('pengajuan/lihat', ['id' => $p['id']]) : url('pengajuan')) ?>">Batal</a>
    </div>
</form>
