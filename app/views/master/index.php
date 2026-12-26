<?php
$v = static fn(string $k) => $old[$k] ?? $edit[$k] ?? '';
$err = static fn($k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = static fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
$label = $tabs[$tab]['label'];
?>
<div class="page-header">
    <div>
        <h1>Data Master</h1>
        <p class="subtitle">Data acuan untuk inventaris dan pengajuan.</p>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <?php foreach ($tabs as $k => $t): ?>
        <li class="nav-item">
            <a class="nav-link<?= $k === $tab ? ' active' : '' ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?> href="<?= e(url('master', ['tab' => $k])) ?>">
                <i class="bi bi-<?= e($t['icon']) ?>"></i> <?= e($t['label']) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="row g-4">
    <div class="col-lg-4 order-lg-2">
        <div class="card">
            <div class="card-header"><?= $edit ? 'Ubah ' . e($label) : 'Tambah ' . e($label) ?></div>
            <div class="card-body">
                <form method="post" action="<?= e(url('master/simpan')) ?>" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                    <?php if ($tab !== 'kategori'): ?>
                        <div class="mb-3">
                            <label class="form-label" for="kode">Kode<?= $tab === 'jurusan' ? ' <span class="text-danger">*</span>' : '' ?></label>
                            <input class="form-control<?= $inv('kode') ?>" id="kode" name="kode" value="<?= e($v('kode')) ?>"<?= $tab === 'jurusan' ? ' required placeholder="mis. TKJ"' : ' placeholder="mis. LAB-KOM1"' ?>>
                            <?= $err('kode') ?>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label" for="nama">Nama <span class="text-danger">*</span></label>
                        <input class="form-control<?= $inv('nama') ?>" id="nama" name="nama" value="<?= e($v('nama')) ?>" required>
                        <?= $err('nama') ?>
                    </div>
                    <?php if ($tab === 'lokasi'): ?>
                        <div class="mb-3">
                            <label class="form-label" for="penanggung_jawab">Penanggung jawab</label>
                            <input class="form-control" id="penanggung_jawab" name="penanggung_jawab" value="<?= e($v('penanggung_jawab')) ?>">
                        </div>
                    <?php endif; ?>
                    <?php if ($tab !== 'jurusan'): ?>
                        <div class="mb-3">
                            <label class="form-label" for="keterangan">Keterangan</label>
                            <textarea class="form-control" id="keterangan" name="keterangan" rows="2"><?= e($v('keterangan')) ?></textarea>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                        <?php if ($edit): ?><a class="btn btn-light" href="<?= e(url('master', ['tab' => $tab])) ?>">Batal</a><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <?php if (!$rows): ?>
                <div class="empty-state"><i class="bi bi-inbox"></i>Belum ada data <?= e(strtolower($label)) ?>. Tambahkan melalui formulir.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                        <tr>
                            <?php if ($tab !== 'kategori'): ?><th>Kode</th><?php endif; ?>
                            <th>Nama</th>
                            <?php if ($tab === 'lokasi'): ?><th>Penanggung Jawab</th><?php endif; ?>
                            <?php if ($tab === 'jurusan'): ?><th class="num">Pengguna</th><th class="num">Guru/Karyawan</th><th class="num">Inventaris</th><th class="num">Pengajuan</th>
                            <?php else: ?><th class="num">Inventaris</th><?php endif; ?>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <?php if ($tab !== 'kategori'): ?><td class="text-nowrap"><?= e($r['kode'] ?: '-') ?></td><?php endif; ?>
                                <td><?= e($r['nama']) ?><?php if (!empty($r['keterangan'])): ?><div class="small text-muted"><?= e($r['keterangan']) ?></div><?php endif; ?></td>
                                <?php if ($tab === 'lokasi'): ?><td><?= e($r['penanggung_jawab'] ?: '-') ?></td><?php endif; ?>
                                <?php if ($tab === 'jurusan'): ?><td class="num"><?= (int)$r['pengguna'] ?></td><td class="num"><?= (int)$r['pegawai'] ?></td><td class="num"><?= (int)$r['inventaris'] ?></td><?php endif; ?>
                                <td class="num"><?= (int)$r['dipakai'] ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-light" href="<?= e(url('master', ['tab' => $tab, 'id' => $r['id']])) ?>" aria-label="Ubah <?= e($r['nama']) ?>"><i class="bi bi-pencil"></i></a>
                                    <form method="post" action="<?= e(url('master/hapus')) ?>" class="d-inline"
                                          data-confirm="Hapus <?= e(strtolower($label)) ?> &quot;<?= e($r['nama']) ?>&quot;?<?= $tab !== 'jurusan' && $r['dipakai'] > 0 ? ' ' . (int)$r['dipakai'] . ' data inventaris akan menjadi tanpa ' . e(strtolower($label)) . '.' : '' ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button class="btn btn-sm btn-light text-danger" aria-label="Hapus <?= e($r['nama']) ?>"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
