/*
 * SI TJSL — bantuan isian form (tanpa perlu npm run build).
 *  1. Isian uang  : input[data-uang]  -> titik ribuan otomatis saat mengetik + tulisan terbilang.
 *  2. Pilihan cari: select[data-cari] -> kotak pilihan yang bisa diketik untuk mencari.
 *  3. Batas tanggal: input[type=date][data-min-dari="#id"] -> tanggal minimum mengikuti field lain
 *     (dari <option data-tanggal> pada select, atau dari nilai input tanggal).
 *  4. Isi otomatis : select[data-isi-otomatis] -> <option data-isi='{"nama_field":"nilai"}'>.
 * Nilai yang dikirim ke server tidak berubah: angka bertitik sudah dibaca oleh Fungsi::sen().
 */
(function () {
    'use strict';

    /* ---------------------------------------------------------------- gaya */
    const gaya = document.createElement('style');
    gaya.textContent = `
        .uang-bungkus { position: relative; }
        .uang-rp { position: absolute; left: 0; top: 0; bottom: 0; display: flex; align-items: center; padding-left: 14px;
                   font-size: 14px; font-weight: 600; color: #64748B; pointer-events: none; }
        input[data-uang] { padding-left: 42px !important; text-align: right; font-variant-numeric: tabular-nums; }
        .pk-uang input[data-uang] { text-align: left; }
        .terbilang-uang { margin-top: 5px; font-size: 12px; font-style: italic; color: #64748B; line-height: 1.4; }
        .terbilang-uang:empty { display: none; }

        .pc-bungkus { position: relative; }
        .pc-bungkus > select { position: absolute !important; width: 1px !important; height: 1px !important; opacity: 0 !important;
                               pointer-events: none !important; left: 0; bottom: 0; }
        .pc-tombol { display: flex; width: 100%; min-height: 44px; align-items: center; gap: 8px; border-radius: 12px; border: 0;
                     background: var(--color-isian, #fff); padding: 0 12px 0 14px; text-align: left; font-size: 14px; color: #1E293B;
                     box-shadow: inset 0 0 0 1px #CBD5E1, 0 1px 2px rgba(15,23,42,.05); cursor: pointer; }
        .pc-tombol:focus-visible, .pc-buka .pc-tombol { outline: none; box-shadow: inset 0 0 0 2px #1B3488; }
        .pc-bungkus[aria-invalid='true'] .pc-tombol, select[aria-invalid='true'] + .pc-tombol { box-shadow: inset 0 0 0 1px #E11D48; }
        .pc-teks { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pc-teks.pc-kosong { color: #94A3B8; }
        .pc-panah { flex-shrink: 0; color: #64748B; transition: transform .15s; }
        .pc-buka .pc-panah { transform: rotate(180deg); }
        .pc-panel { position: absolute; z-index: 60; left: 0; right: 0; top: calc(100% + 6px); overflow: hidden; border-radius: 14px; background: #fff;
                    box-shadow: 0 0 0 1px #E2E8F0, 0 18px 40px -12px rgba(15,23,42,.28); }
        .pc-cari-bungkus { position: relative; border-bottom: 1px solid #EEF2F7; padding: 8px; }
        .pc-cari-bungkus svg { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: #94A3B8; }
        .pc-cari { display: block; width: 100%; min-height: 40px; border-radius: 10px; border: 0; background: #F1F5F9; padding: 0 12px 0 36px;
                   font-size: 14px; color: #1E293B; outline: none; }
        .pc-cari:focus { box-shadow: inset 0 0 0 2px #1B3488; background: #fff; }
        .pc-daftar { max-height: 264px; overflow-y: auto; padding: 6px; margin: 0; list-style: none; }
        .pc-opsi { display: flex; align-items: center; gap: 8px; border-radius: 10px; padding: 9px 10px; font-size: 13.5px; color: #1E293B; cursor: pointer; }
        .pc-opsi.pc-aktif { background: #EEF4FF; }
        .pc-opsi.pc-dipilih { font-weight: 700; color: #1B2A6B; }
        .pc-opsi.pc-dipilih::after { content: '✓'; margin-left: auto; color: #1B3488; font-weight: 800; }
        .pc-opsi mark { background: #FEF08A; color: inherit; border-radius: 3px; padding: 0 1px; }
        .pc-grup { padding: 8px 10px 4px; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #94A3B8; }
        .pc-hampa { padding: 16px 12px; text-align: center; font-size: 13px; color: #64748B; }
        .pc-info { border-top: 1px solid #EEF2F7; padding: 7px 12px; font-size: 11.5px; color: #94A3B8; }
        input[type=date]::-webkit-calendar-picker-indicator { cursor: pointer; }
    `;
    document.head.appendChild(gaya);

    const picu = (el, ...jenis) => jenis.forEach((j) => el.dispatchEvent(new Event(j, { bubbles: true })));

    /* ============================================================ 1. UANG */
    const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
    function terbilang(n) {
        n = Math.floor(Math.abs(n));
        if (n < 12) return SATUAN[n];
        if (n < 20) return terbilang(n - 10) + ' belas';
        if (n < 100) return terbilang(Math.floor(n / 10)) + ' puluh' + (n % 10 ? ' ' + terbilang(n % 10) : '');
        if (n < 200) return 'seratus' + (n - 100 ? ' ' + terbilang(n - 100) : '');
        if (n < 1000) return terbilang(Math.floor(n / 100)) + ' ratus' + (n % 100 ? ' ' + terbilang(n % 100) : '');
        if (n < 2000) return 'seribu' + (n - 1000 ? ' ' + terbilang(n - 1000) : '');
        const tingkat = [[1e12, 'triliun'], [1e9, 'miliar'], [1e6, 'juta'], [1e3, 'ribu']];
        for (const [b, nama] of tingkat) {
            if (n >= b) return terbilang(Math.floor(n / b)) + ' ' + nama + (n % b ? ' ' + terbilang(n % b) : '');
        }
        return '';
    }
    window.terbilang = terbilang;

    // "1500000" / "1.500.000" / "1500000,5" -> {bulat:"1500000", desimal:",5"|""}
    function pecah(teks) {
        let s = String(teks ?? '').replace(/[^0-9,.]/g, '');
        // nilai dari database seperti "1500000.00"
        if (/^\d+\.\d{1,2}$/.test(s) && !s.includes(',')) s = s.replace('.', ',');
        const i = s.indexOf(',');
        let bulat = (i >= 0 ? s.slice(0, i) : s).replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        let desimal = i >= 0 ? ',' + s.slice(i + 1).replace(/\D/g, '').slice(0, 2) : '';
        if (desimal === ',00' || desimal === ',0') desimal = '';
        return { bulat, desimal };
    }
    const titik = (bulat) => bulat.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    function formatUang(el, jagaKursor) {
        const lama = el.value;
        const kursor = el.selectionStart ?? lama.length;
        const digitSebelum = lama.slice(0, kursor).replace(/[^0-9,]/g, '').length;
        const { bulat, desimal } = pecah(lama);
        const baru = bulat === '' && desimal === '' ? '' : titik(bulat || '0') + desimal;
        if (baru !== lama) {
            el.value = baru;
            if (jagaKursor && document.activeElement === el) {
                let hitung = 0, pos = 0;
                while (pos < baru.length && hitung < digitSebelum) { if (/[0-9,]/.test(baru[pos])) hitung++; pos++; }
                el.setSelectionRange(pos, pos);
            }
        }
        const tb = el._terbilang;
        if (tb) {
            const angka = Number(bulat || 0);
            tb.textContent = angka > 0 ? (terbilang(angka) + ' rupiah').replace(/^./, (h) => h.toUpperCase()) : '';
        }
    }

    function siapkanUang(el) {
        if (el._uangSiap) return;
        el._uangSiap = true;
        el.setAttribute('inputmode', 'numeric');
        el.setAttribute('autocomplete', 'off');
        let bungkus = el.parentElement;
        const sudahAdaRp = bungkus.querySelector(':scope > span') && bungkus.classList.contains('relative');
        if (!bungkus.classList.contains('uang-bungkus') && !sudahAdaRp) {
            bungkus = document.createElement('div');
            bungkus.className = 'uang-bungkus relative';
            el.parentNode.insertBefore(bungkus, el);
            bungkus.appendChild(el);
        }
        if (!sudahAdaRp && !bungkus.querySelector('.uang-rp')) {
            const rp = document.createElement('span');
            rp.className = 'uang-rp';
            rp.textContent = 'Rp';
            bungkus.insertBefore(rp, el);
        }
        if (el.dataset.terbilang !== 'tidak') {
            const tb = document.createElement('p');
            tb.className = 'terbilang-uang';
            tb.setAttribute('aria-live', 'polite');
            bungkus.insertAdjacentElement('afterend', tb);
            el._terbilang = tb;
        }
        formatUang(el, false);
    }

    // Fase capture: nilai sudah bertitik sebelum Alpine (x-model) membacanya.
    document.addEventListener('input', (e) => {
        const el = e.target;
        if (el instanceof HTMLInputElement && el.matches('[data-uang]')) { siapkanUang(el); formatUang(el, true); }
    }, true);
    // Cegah huruf masuk ke isian uang.
    document.addEventListener('keydown', (e) => {
        const el = e.target;
        if (!(el instanceof HTMLInputElement) || !el.matches('[data-uang]')) return;
        if (e.ctrlKey || e.metaKey || e.altKey || e.key.length > 1) return;
        if (!/[0-9,]/.test(e.key)) e.preventDefault();
    }, true);

    /* ====================================================== 2. PILIH CARI */
    const normal = (s) => String(s ?? '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const aman = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const IKON_PANAH = '<svg class="pc-panah" width="18" height="18" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>';
    const IKON_CARI = '<svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>';
    let pcTerbuka = null;

    function soroti(teks, kata) {
        let hasil = aman(teks);
        kata.forEach((k) => {
            if (!k) return;
            const re = new RegExp('(' + k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
            hasil = hasil.replace(re, '<mark>$1</mark>');
        });
        return hasil;
    }

    function siapkanCari(sel) {
        if (sel._pcSiap) return;
        sel._pcSiap = true;
        const bungkus = document.createElement('div');
        bungkus.className = 'pc-bungkus relative';
        sel.parentNode.insertBefore(bungkus, sel);
        bungkus.appendChild(sel);
        sel.tabIndex = -1;
        sel.setAttribute('aria-hidden', 'true');

        const tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.className = 'pc-tombol';
        tombol.setAttribute('aria-haspopup', 'listbox');
        tombol.setAttribute('aria-expanded', 'false');
        if (sel.id) {
            // label "for" diarahkan ke tombol supaya klik label membuka pilihan
            document.querySelectorAll(`label[for="${CSS.escape(sel.id)}"]`).forEach((l) => l.addEventListener('click', (e) => { e.preventDefault(); tombol.focus(); buka(); }));
        }
        tombol.innerHTML = '<span class="pc-teks"></span>' + IKON_PANAH;
        bungkus.appendChild(tombol);

        const panel = document.createElement('div');
        panel.className = 'pc-panel';
        panel.hidden = true;
        panel.innerHTML = `<div class="pc-cari-bungkus">${IKON_CARI}<input type="text" class="pc-cari" placeholder="${aman(sel.dataset.cari || 'Ketik untuk mencari…')}" autocomplete="off" aria-label="Cari"></div>
                           <ul class="pc-daftar" role="listbox"></ul><div class="pc-info"></div>`;
        bungkus.appendChild(panel);
        const kotak = panel.querySelector('.pc-cari');
        const daftar = panel.querySelector('.pc-daftar');
        const info = panel.querySelector('.pc-info');
        let tampil = [];
        let aktif = -1;

        const opsiSemua = () => Array.from(sel.options).map((o) => ({
            o, nilai: o.value, teks: o.textContent.trim(), grup: o.parentElement?.tagName === 'OPTGROUP' ? o.parentElement.label : '',
            cari: normal(o.textContent + ' ' + (o.dataset.kata || '') + ' ' + (o.parentElement?.label || '')),
        }));

        function segarkanTeks() {
            const o = sel.options[sel.selectedIndex];
            const t = tombol.querySelector('.pc-teks');
            const kosong = !o || o.value === '';
            t.textContent = o ? o.textContent.trim() : (sel.dataset.kosong || '— Pilih —');
            t.classList.toggle('pc-kosong', kosong);
            tombol.disabled = sel.disabled;
            if (sel.getAttribute('aria-invalid') === 'true') bungkus.setAttribute('aria-invalid', 'true'); else bungkus.removeAttribute('aria-invalid');
        }

        function gambar() {
            const kata = normal(kotak.value).split(/\s+/).filter(Boolean);
            const semua = opsiSemua();
            tampil = semua.filter((x) => kata.every((k) => x.cari.includes(k)));
            const adaKosong = tampil.some((x) => x.nilai === '');
            if (kata.length) tampil = tampil.filter((x) => x.nilai !== '');
            let html = '', grupLalu = null;
            tampil.forEach((x, i) => {
                if (x.grup && x.grup !== grupLalu) { html += `<li class="pc-grup" role="presentation">${aman(x.grup)}</li>`; grupLalu = x.grup; }
                const dipilih = x.nilai === sel.value && x.nilai !== '';
                html += `<li class="pc-opsi${dipilih ? ' pc-dipilih' : ''}${i === aktif ? ' pc-aktif' : ''}" role="option" data-i="${i}" aria-selected="${dipilih}">${soroti(x.teks, kata)}</li>`;
            });
            const jumlahIsi = semua.filter((x) => x.nilai !== '').length;
            if (!tampil.length || (tampil.length === 1 && tampil[0].nilai === '' && !jumlahIsi)) {
                html = `<li class="pc-hampa">${jumlahIsi ? 'Tidak ada yang cocok dengan “' + aman(kotak.value) + '”.' : aman(sel.dataset.hampa || 'Belum ada data untuk dipilih.')}</li>`;
                tampil = [];
            }
            daftar.innerHTML = html;
            info.textContent = jumlahIsi ? `${tampil.filter((x) => x.nilai !== '').length} dari ${jumlahIsi} pilihan · ↑↓ lalu Enter` : '';
            void adaKosong;
        }

        function geserAktif(i) {
            if (!tampil.length) return;
            aktif = (i + tampil.length) % tampil.length;
            daftar.querySelectorAll('.pc-opsi').forEach((li) => li.classList.toggle('pc-aktif', Number(li.dataset.i) === aktif));
            daftar.querySelector('.pc-aktif')?.scrollIntoView({ block: 'nearest' });
        }

        function pilih(i) {
            const x = tampil[i];
            if (!x) return;
            if (sel.value !== x.nilai) {
                sel.value = x.nilai;
                picu(sel, 'input', 'change');
            }
            tutup();
            tombol.focus();
        }

        function buka() {
            if (sel.disabled) return;
            if (pcTerbuka && pcTerbuka !== tutup) pcTerbuka();
            pcTerbuka = tutup;
            bungkus.classList.add('pc-buka');
            tombol.setAttribute('aria-expanded', 'true');
            panel.hidden = false;
            kotak.value = '';
            aktif = -1;
            gambar();
            const iDipilih = tampil.findIndex((x) => x.nilai === sel.value && x.nilai !== '');
            if (iDipilih >= 0) geserAktif(iDipilih);
            setTimeout(() => kotak.focus(), 0);
        }
        function tutup() {
            bungkus.classList.remove('pc-buka');
            tombol.setAttribute('aria-expanded', 'false');
            panel.hidden = true;
            if (pcTerbuka === tutup) pcTerbuka = null;
        }

        tombol.addEventListener('click', () => (panel.hidden ? buka() : tutup()));
        tombol.addEventListener('keydown', (e) => {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) { e.preventDefault(); buka(); }
            else if (e.key.length === 1 && /\S/.test(e.key)) { buka(); kotak.value = e.key; aktif = 0; gambar(); geserAktif(0); }
        });
        kotak.addEventListener('input', () => { aktif = 0; gambar(); geserAktif(0); });
        kotak.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') { e.preventDefault(); geserAktif(aktif + 1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); geserAktif(aktif - 1); }
            else if (e.key === 'Enter') { e.preventDefault(); pilih(aktif < 0 ? 0 : aktif); }
            else if (e.key === 'Escape') { e.preventDefault(); tutup(); tombol.focus(); }
            else if (e.key === 'Tab') tutup();
        });
        daftar.addEventListener('mousedown', (e) => e.preventDefault());
        daftar.addEventListener('click', (e) => { const li = e.target.closest('.pc-opsi'); if (li) pilih(Number(li.dataset.i)); });
        daftar.addEventListener('mousemove', (e) => { const li = e.target.closest('.pc-opsi'); if (li && Number(li.dataset.i) !== aktif) geserAktif(Number(li.dataset.i)); });
        document.addEventListener('mousedown', (e) => { if (!panel.hidden && !bungkus.contains(e.target)) tutup(); });

        // Nilai/opsi bisa berubah dari luar (Alpine, isi otomatis, validasi)
        sel.addEventListener('change', segarkanTeks);
        new MutationObserver(segarkanTeks).observe(sel, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'aria-invalid'] });
        sel.addEventListener('invalid', () => setTimeout(segarkanTeks, 0));
        setInterval(() => { if (panel.hidden) segarkanTeks(); }, 700); // jaga sinkron bila x-model mengubah nilai tanpa event
        segarkanTeks();
    }

    /* ==================================================== 3. BATAS TANGGAL */
    function tanggalDari(sumber) {
        if (!sumber) return '';
        if (sumber.tagName === 'SELECT') return sumber.options[sumber.selectedIndex]?.dataset.tanggal || '';
        return sumber.value || '';
    }
    function aturBatas(el) {
        const sumber = document.querySelector(el.dataset.minDari);
        const min = tanggalDari(sumber);
        const minTetap = el.dataset.minTetap || '';
        const batas = [min, minTetap].filter(Boolean).sort().pop() || '';
        if (batas) el.min = batas; else el.removeAttribute('min');
        if (batas && el.value && el.value < batas) el.value = batas;
    }
    function siapkanBatas(el) {
        if (el._batasSiap) return;
        el._batasSiap = true;
        const sumber = document.querySelector(el.dataset.minDari);
        if (sumber) sumber.addEventListener('change', () => aturBatas(el));
        aturBatas(el);
    }

    /* ===================================================== 4. ISI OTOMATIS */
    function siapkanIsiOtomatis(sel) {
        if (sel._isiSiap) return;
        sel._isiSiap = true;
        sel.addEventListener('change', () => {
            const o = sel.options[sel.selectedIndex];
            if (!o?.dataset.isi) return;
            let isi;
            try { isi = JSON.parse(o.dataset.isi); } catch { return; }
            const form = sel.form;
            const atur = (nama, nilai) => {
                const el = form?.elements[nama];
                if (!el || nilai === null || nilai === undefined) return;
                el.value = nilai;
                if (el.matches?.('[data-uang]')) formatUang(el, false);
                picu(el, 'input', 'change');
            };
            // Provinsi dulu, lalu kabupaten setelah daftar kabupaten tergambar
            const { provinsi, kabupaten, ...lain } = isi;
            Object.entries(lain).forEach(([k, v]) => atur(k, v));
            if (provinsi !== undefined) {
                atur('provinsi', provinsi);
                setTimeout(() => atur('kabupaten', kabupaten), 60);
            }
            const catatan = document.querySelector(sel.dataset.isiOtomatis);
            if (catatan) { catatan.hidden = false; }
        });
    }

    /* ============================================================== mulai */
    function mulai(akar = document) {
        akar.querySelectorAll('input[data-uang]').forEach(siapkanUang);
        akar.querySelectorAll('select[data-cari]').forEach(siapkanCari);
        akar.querySelectorAll('input[data-min-dari]').forEach(siapkanBatas);
        akar.querySelectorAll('select[data-isi-otomatis]').forEach(siapkanIsiOtomatis);
    }
    window.isianTjsl = mulai;
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => mulai());
    else mulai();
    // Alpine merender sebagian form setelah DOM siap
    setTimeout(() => mulai(), 300);
})();
