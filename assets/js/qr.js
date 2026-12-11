/* QR code untuk barang inventaris (memakai qrcode-generator, MIT). */
(function () {
    'use strict';
    if (typeof qrcode !== 'function') return;

    const MARGIN = 2; // modul kosong di sekeliling QR

    function buat(text) {
        const qr = qrcode(0, 'M');
        qr.addData(text);
        qr.make();
        return qr;
    }

    function svg(text, label) {
        const qr = buat(text);
        const n = qr.getModuleCount();
        const size = n + MARGIN * 2;
        let d = '';
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                if (qr.isDark(r, c)) d += 'M' + (c + MARGIN) + ' ' + (r + MARGIN) + 'h1v1h-1z';
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" shape-rendering="crispEdges" role="img"'
            + ' aria-label="' + (label || 'QR code').replace(/"/g, '&quot;') + '">'
            + '<rect width="100%" height="100%" fill="#fff"/><path d="' + d + '" fill="#000"/></svg>';
    }

    function render(root) {
        (root || document).querySelectorAll('[data-qr]').forEach((el) => {
            try {
                el.innerHTML = svg(el.dataset.qr, el.dataset.qrLabel);
            } catch (e) {
                el.textContent = 'QR gagal dibuat';
            }
        });
    }

    /** Unduh QR sebagai PNG, dengan teks keterangan di bawahnya. */
    function unduh(text, caption, filename) {
        const qr = buat(text);
        const n = qr.getModuleCount();
        const cell = 12;
        const margin = 4 * cell;
        const qrSize = n * cell + margin * 2;
        const lines = (caption || '').split('\n').filter(Boolean);
        const lineH = 30;
        const canvas = document.createElement('canvas');
        canvas.width = qrSize;
        canvas.height = qrSize + (lines.length ? lines.length * lineH + 16 : 0);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#000';
        for (let r = 0; r < n; r++) {
            for (let c = 0; c < n; c++) {
                if (qr.isDark(r, c)) ctx.fillRect(margin + c * cell, margin + r * cell, cell, cell);
            }
        }
        ctx.textAlign = 'center';
        lines.forEach((t, i) => {
            ctx.font = (i === 0 ? 'bold ' : '') + '22px Arial, sans-serif';
            let s = t;
            while (ctx.measureText(s).width > canvas.width - 24 && s.length > 4) s = s.slice(0, -2);
            if (s !== t) s = s.slice(0, -1) + '…';
            ctx.fillText(s, canvas.width / 2, qrSize - margin / 2 + 8 + i * lineH + 18);
        });
        canvas.toBlob((blob) => {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = filename || 'qr.png';
            document.body.appendChild(a);
            a.click();
            setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
        }, 'image/png');
    }

    document.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-qr-download]');
        if (!btn) return;
        ev.preventDefault();
        unduh(btn.dataset.qrDownload, btn.dataset.caption, btn.dataset.filename);
    });

    render();
    window.SarprasQR = { render, unduh };
})();
