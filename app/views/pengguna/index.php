<div class="page-header">
    <div>
        <h1>Pengguna</h1>
        <p class="subtitle">Akun guru, kepala TU, wakasek, ketua jurusan, Wakasek Sarpras, dan kepala sekolah.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('pengguna/form')) ?>"><i class="bi bi-person-plus"></i> Tambah Pengguna</a>
</div>

<form class="filter-bar" method="get" role="search">
    <input type="hidden" name="r" value="pengguna">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small" for="q">Cari</label>
            <input type="search" class="form-control" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nama, nama pengguna, NIP, unit">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small" for="role">Peran</label>
            <select class="form-select" id="role" name="role">
                <option value="">Semua</option>
                <?php foreach (ROLES as $k => $v): ?><option value="<?= e($k) ?>"<?= selected($f['role'], $k) ?>><?= e($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small" for="jurusan_id">Jurusan</label>
            <select class="form-select" id="jurusan_id" name="jurusan_id">
                <option value="">Semua</option>
                <?php foreach ($jurusan as $j): ?><option value="<?= (int)$j['id'] ?>"<?= selected($f['jurusan_id'], $j['id']) ?>><?= e($j['kode']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan</button>
        </div>
    </div>
</form>

<div class="card">
    <?php if (!$pg['rows']): ?>
        <div class="empty-state"><i class="bi bi-people"></i>Tidak ada pengguna yang cocok.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Nama</th><th>Nama Pengguna</th><th>Peran</th><th>Jurusan / Unit</th><th>Status</th><th>Login Terakhir</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pg['rows'] as $r): ?>
                    <tr class="<?= $r['aktif'] ? '' : 'text-muted' ?>">
                        <td><div class="fw-semibold"><?= e($r['nama']) ?></div><div class="small text-muted"><?= e($r['nip'] ? 'NIP ' . $r['nip'] : '') ?></div></td>
                        <td><code><?= e($r['username']) ?></code></td>
                        <td><?= e(role_label($r['role'])) ?></td>
                        <td><?= $r['jurusan_kode'] ? '<span class="badge text-bg-light border">' . e($r['jurusan_kode']) . '</span> ' : '' ?><?= e($r['unit'] ?? '') ?></td>
                        <td><?= $r['aktif'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
                        <td class="small text-nowrap"><?= e(tgl($r['last_login'], true)) ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-light" href="<?= e(url('pengguna/form', ['id' => $r['id']])) ?>" aria-label="Ubah <?= e($r['nama']) ?>"><i class="bi bi-pencil"></i></a>
                            <?php if ((int)$r['id'] !== uid()): ?>
                                <form method="post" action="<?= e(url('pengguna/hapus')) ?>" class="d-inline" data-confirm="Hapus pengguna &quot;<?= e($r['nama']) ?>&quot;?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-light text-danger" aria-label="Hapus <?= e($r['nama']) ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <div class="card-footer bg-white"><?= pager($pg) ?></div>
</div>
