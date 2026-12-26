<?php
/** Pilihan guru/karyawan pada formulir SK. @var array $pegawai @var array $data @var callable $err @var callable $inv @var string $labelPegawai */
?>
<div class="col-12">
    <label class="form-label" for="pegawai_id"><?= e($labelPegawai) ?> <span class="text-danger">*</span></label>
    <select class="form-select<?= $inv('pegawai_id') ?>" id="pegawai_id" name="pegawai_id" required>
        <option value="">— Pilih —</option>
        <?php foreach ($pegawai as $pg): ?>
            <option value="<?= (int)$pg['id'] ?>"<?= selected($data['pegawai_id'] ?? '', $pg['id']) ?>>
                <?= e(nama_gelar($pg)) ?><?= $pg['nip'] ? ' — ' . e($pg['nip']) : '' ?><?= $pg['aktif'] ? '' : ' (tidak aktif)' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?= $err('pegawai_id') ?>
    <?php if (!$pegawai): ?>
        <div class="form-text">Belum ada data. <a href="<?= e(url('pegawai/form')) ?>">Tambah guru/karyawan</a> terlebih dahulu.</div>
    <?php endif; ?>
</div>
