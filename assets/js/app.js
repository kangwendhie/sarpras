(function () {
    'use strict';

    const fmt = new Intl.NumberFormat('id-ID');
    const rupiah = (n) => 'Rp ' + fmt.format(Math.round(n || 0));

    // Konfirmasi sebelum aksi penting: <form data-confirm="..."> atau <button data-confirm="...">
    document.addEventListener('submit', function (ev) {
        const form = ev.target;
        const btn = ev.submitter;
        const msg = (btn && btn.dataset.confirm) || form.dataset.confirm;
        if (msg && !window.confirm(msg)) {
            ev.preventDefault();
            return;
        }
        // Cegah kirim ganda.
        if (!ev.defaultPrevented && btn && !btn.hasAttribute('data-no-lock')) {
            setTimeout(() => { btn.disabled = true; }, 0);
        }
    });

    // Tabel item pengajuan.
    const table = document.querySelector('[data-item-table]');
    if (table) {
        const body = table.querySelector('tbody');
        const tpl = document.getElementById('item-row-template');
        const totalEl = document.querySelector('[data-grand-total]');
        const countEl = document.querySelector('[data-item-count]');

        const recalc = () => {
            let total = 0;
            const rows = body.querySelectorAll('tr.item-row');
            rows.forEach((tr, i) => {
                const q = parseFloat(tr.querySelector('[data-qty]').value) || 0;
                const h = parseFloat(tr.querySelector('[data-price]').value) || 0;
                tr.querySelector('[data-subtotal]').textContent = rupiah(q * h);
                tr.querySelector('[data-no]').textContent = i + 1;
                total += q * h;
                tr.querySelector('[data-remove]').disabled = rows.length === 1;
            });
            if (totalEl) totalEl.textContent = rupiah(total);
            if (countEl) countEl.textContent = rows.length;
        };

        document.querySelector('[data-add-item]')?.addEventListener('click', () => {
            body.appendChild(tpl.content.cloneNode(true));
            recalc();
            body.querySelector('tr.item-row:last-child input')?.focus();
        });
        body.addEventListener('click', (ev) => {
            const btn = ev.target.closest('[data-remove]');
            if (btn && body.querySelectorAll('tr.item-row').length > 1) {
                btn.closest('tr').remove();
                recalc();
            }
        });
        body.addEventListener('input', recalc);
        recalc();
    }

    // Hitung ulang total disetujui pada form verifikasi sarpras.
    const verTable = document.querySelector('[data-approve-table]');
    if (verTable) {
        const out = document.querySelector('[data-approve-total]');
        const recalc = () => {
            let total = 0;
            verTable.querySelectorAll('[data-approve-qty]').forEach((inp) => {
                const max = parseInt(inp.max, 10);
                let q = parseInt(inp.value, 10) || 0;
                if (q > max) q = max;
                if (q < 0) q = 0;
                const sub = q * parseFloat(inp.dataset.price || '0');
                inp.closest('tr').querySelector('[data-approve-sub]').textContent = rupiah(sub);
                total += sub;
            });
            if (out) out.textContent = rupiah(total);
        };
        verTable.addEventListener('input', recalc);
        recalc();
    }

    // Pilihan barang untuk cetak label QR.
    const labelForm = document.querySelector('[data-label-form]');
    if (labelForm) {
        const items = () => labelForm.querySelectorAll('[data-label-item]');
        const all = labelForm.querySelector('[data-label-all]');
        const btn = labelForm.querySelector('[data-label-selected]');
        const count = labelForm.querySelector('[data-label-count]');
        const sync = () => {
            const n = [...items()].filter((c) => c.checked).length;
            if (count) count.textContent = n;
            if (btn) btn.disabled = n === 0;
            if (all) {
                all.checked = n > 0 && n === items().length;
                all.indeterminate = n > 0 && n < items().length;
            }
        };
        all?.addEventListener('change', () => { items().forEach((c) => { c.checked = all.checked; }); sync(); });
        labelForm.addEventListener('change', (ev) => { if (ev.target.matches('[data-label-item]')) sync(); });
        // Tombol tetap aktif setelah form dikirim ke tab baru.
        labelForm.addEventListener('submit', () => setTimeout(() => {
            labelForm.querySelectorAll('button').forEach((b) => { b.disabled = false; });
            sync();
        }, 300));
        sync();
    }

    // Tampilkan/sembunyikan pilihan berdasarkan nilai select/checkbox: data-toggle-target="#id" data-toggle-value="x"
    document.querySelectorAll('[data-toggle-target]').forEach((ctl) => {
        const target = document.querySelector(ctl.dataset.toggleTarget);
        if (!target) return;
        const apply = () => {
            const on = ctl.type === 'checkbox' ? ctl.checked : ctl.value === ctl.dataset.toggleValue;
            target.hidden = !on;
            target.querySelectorAll('input, select, textarea').forEach((el) => { el.disabled = !on; });
        };
        ctl.addEventListener('change', apply);
        apply();
    });
    // Ubah kondisi barang: tampilkan jumlah total & selisihnya secara langsung.
    document.querySelectorAll('[data-kondisi-form]').forEach((form) => {
        const lama = parseInt(form.dataset.totalLama, 10) || 0;
        const out = form.querySelector('[data-kondisi-total]');
        const sync = () => {
            let total = 0;
            form.querySelectorAll('[data-kondisi-input]').forEach((inp) => { total += Math.max(0, parseInt(inp.value, 10) || 0); });
            const fmt = (n) => n.toLocaleString('id-ID');
            let html = 'Jumlah total: <strong>' + fmt(total) + '</strong>';
            out.classList.remove('text-warning-emphasis', 'text-danger');
            if (total < 1) {
                html += ' — minimal 1';
                out.classList.add('text-danger');
            } else if (total !== lama) {
                html += ' (sebelumnya ' + fmt(lama) + ', ' + (total > lama ? '+' : '') + fmt(total - lama) + ')';
                out.classList.add('text-warning-emphasis');
            }
            out.innerHTML = html;
        };
        form.addEventListener('input', sync);
    });
    // Unggah berkas: tolak berkas yang melebihi batas ukuran sebelum dikirim ke server.
    document.querySelectorAll('input[type=file][data-max-mb]').forEach((inp) => {
        const maks = parseFloat(inp.dataset.maxMb) || 0;
        let pesan = null;
        inp.addEventListener('change', () => {
            const f = inp.files && inp.files[0];
            const besar = f && maks && f.size > maks * 1024 * 1024;
            inp.setCustomValidity(besar ? 'Ukuran berkas maksimal ' + maks + ' MB.' : '');
            inp.classList.toggle('is-invalid', !!besar);
            if (besar && !pesan) {
                pesan = document.createElement('div');
                pesan.className = 'invalid-feedback d-block';
                pesan.setAttribute('role', 'alert');
                inp.insertAdjacentElement('afterend', pesan);
            }
            if (pesan) {
                pesan.textContent = besar ? 'Berkas "' + f.name + '" berukuran ' + (f.size / 1048576).toFixed(1) + ' MB; maksimal ' + maks + ' MB.' : '';
            }
        });
        inp.form?.addEventListener('submit', (ev) => {
            if (!inp.checkValidity()) {
                ev.preventDefault();
                ev.stopImmediatePropagation();
                inp.focus();
            }
        }, true);
    });

    // Pratinjau impor: tampilkan hanya baris bermasalah.
    document.querySelectorAll('[data-saring-galat]').forEach((sw) => {
        const tabel = document.querySelector(sw.dataset.saringGalat);
        sw.addEventListener('change', () => tabel?.classList.toggle('hanya-galat', sw.checked));
    });

    // Pilih semua kotak centang: <input data-pilih-semua="grup">, anggota <input data-pilih="grup">,
    // penghitung <span data-hitung-pilih="grup">.
    document.querySelectorAll('[data-pilih-semua]').forEach((semua) => {
        const grup = semua.dataset.pilihSemua;
        const anggota = () => document.querySelectorAll('[data-pilih="' + grup + '"]');
        const hitung = document.querySelector('[data-hitung-pilih="' + grup + '"]');
        const segarkan = () => {
            const all = anggota();
            const n = Array.from(all).filter((c) => c.checked).length;
            semua.checked = n > 0 && n === all.length;
            semua.indeterminate = n > 0 && n < all.length;
            if (hitung) hitung.textContent = n + ' dari ' + all.length + ' dicentang';
        };
        semua.addEventListener('change', () => {
            anggota().forEach((c) => { c.checked = semua.checked; });
            segarkan();
        });
        anggota().forEach((c) => c.addEventListener('change', segarkan));
        segarkan();
    });

    // Pratinjau format penomoran (Pengaturan Penomoran).
    document.querySelectorAll('[data-penomoran]').forEach((kartu) => {
        const format = kartu.querySelector('[data-format]');
        const digit = kartu.querySelector('[data-digit]');
        const hasil = kartu.querySelector('[data-pratinjau]');
        const romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        const susun = (no, jurusan) => {
            const d = new Date();
            const peta = {
                '{NO}': String(Math.max(1, parseInt(no, 10) || 1)).padStart(Math.min(8, Math.max(1, parseInt(digit.value, 10) || 1)), '0'),
                '{TAHUN}': String(d.getFullYear()), '{TH}': String(d.getFullYear()).slice(-2),
                '{BULAN}': String(d.getMonth() + 1).padStart(2, '0'), '{ROMAWI}': romawi[d.getMonth() + 1],
                '{JURUSAN}': jurusan || 'UMUM',
            };
            return format.value.toUpperCase().replace(/\{(NO|TAHUN|TH|BULAN|ROMAWI|JURUSAN)\}/g, (m) => peta[m]) || '-';
        };
        const baris = kartu.querySelectorAll('[data-baris]');
        const segarkan = () => {
            baris.forEach((b, i) => {
                const teks = susun(b.querySelector('[data-no]').value, b.dataset.jurusan);
                b.querySelector('[data-contoh]').textContent = teks;
                if (i === 0) hasil.textContent = teks;
            });
        };
        kartu.addEventListener('input', segarkan);
    });

})();
