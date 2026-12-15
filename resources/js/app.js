import './bootstrap';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

// Badge menu dan lonceng: diperiksa berkala tanpa WebSocket.
Alpine.data('badgeTjsl', (alamat, detik) => ({
    menuTerbuka: false,
    angka: {},
    mulai() {
        this.ambil();
        setInterval(() => this.ambil(), Math.max(10, detik) * 1000);
    },
    ambil() {
        fetch(alamat, { headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? r.json() : {}))
            .then((data) => { this.angka = data; })
            .catch(() => {});
    },
}));

// Ubah angka seperti 1.500.000 atau 1500000,50 menjadi bilangan rupiah.
window.keAngka = (teks) => {
    const bersih = String(teks ?? '').replace(/[^0-9,.-]/g, '');
    if (bersih.includes(',')) return Number(bersih.replace(/\./g, '').replace(',', '.')) || 0;
    if (/^\d+(\.\d{1,2})?$/.test(bersih)) return Number(bersih) || 0;
    return Number(bersih.replace(/\./g, '')) || 0;
};
window.rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

Alpine.plugin(collapse);

// Pop-up "sudah yakin?" sebelum form yang menyimpan data dikirim.
Alpine.store('konfirmasi', {
    buka: false, judul: '', pesan: '', tombol: 'Ya, simpan', bahaya: false, form: null, pengirim: null,
    tanya(form, pengirim) {
        const d = form.dataset;
        const tombolBahaya = pengirim?.value === 'Tidak Layak' || /tolak|hapus|nonaktif/i.test(pengirim?.textContent ?? '');
        this.form = form;
        this.pengirim = pengirim;
        this.bahaya = d.bahaya !== undefined || tombolBahaya;
        this.judul = d.judul ?? 'Sudah yakin?';
        this.pesan = d.konfirmasi ?? 'Pastikan data yang diisi sudah benar sebelum disimpan.';
        this.tombol = d.tombol ?? (pengirim?.textContent?.trim() ? 'Ya, ' + pengirim.textContent.trim().toLowerCase() : 'Ya, simpan');
        this.buka = true;
    },
    batal() { this.buka = false; this.form = null; },
    lanjut() {
        const { form, pengirim } = this;
        this.buka = false;
        if (!form) return;
        form.dataset.dikonfirmasi = '1';
        form.requestSubmit(pengirim && pengirim.form === form ? pengirim : undefined);
    },
});

document.addEventListener('submit', (e) => {
    const form = e.target;
    const metode = (form.getAttribute('method') || 'get').toLowerCase();
    if (metode !== 'post' || form.dataset.tanpaKonfirmasi !== undefined) return;
    if (form.dataset.dikonfirmasi === '1') { delete form.dataset.dikonfirmasi; return; }
    e.preventDefault();
    e.stopImmediatePropagation();
    Alpine.store('konfirmasi').tanya(form, e.submitter);
}, true);
// Filter lebih mudah: pilihan (select) pada form pencarian langsung diterapkan tanpa menekan tombol Cari.
// Tambahkan data-tanpa-otomatis pada form bila tidak diinginkan.
document.addEventListener('change', (e) => {
    const el = e.target;
    const form = el.form;
    if (!form || el.tagName !== 'SELECT') return;
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get' || form.dataset.tanpaOtomatis !== undefined) return;
    form.requestSubmit();
});

// ------------------------------------------------------------------
// Validasi form: pesan kesalahan tampil langsung di bawah field yang salah,
// field diberi bingkai merah. Berlaku untuk semua form (tambah dan ubah).
// ------------------------------------------------------------------
const labelField = (el) => {
    const teks = el.labels?.[0]?.textContent ?? el.closest('label')?.textContent ?? el.getAttribute('aria-label') ?? el.placeholder ?? '';
    const bersih = teks.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
    return bersih || 'Isian ini';
};

const pesanBrowser = (el) => {
    const v = el.validity;
    const label = labelField(el);
    if (v.valueMissing) {
        if (el.type === 'file') return `${label} wajib diunggah.`;
        if (el.tagName === 'SELECT') return `${label} wajib dipilih.`;
        return `${label} wajib diisi.`;
    }
    if (v.rangeOverflow) return ['date', 'month'].includes(el.type) ? `${label} tidak boleh melewati ${el.max === new Date().toISOString().slice(0, 10) ? 'hari ini' : el.max}.` : `${label} maksimal ${el.max}.`;
    if (v.rangeUnderflow) return `${label} minimal ${el.min}.`;
    if (v.tooLong) return `${label} maksimal ${el.maxLength} karakter.`;
    if (v.tooShort) return `${label} minimal ${el.minLength} karakter.`;
    if (v.typeMismatch || v.patternMismatch || v.badInput) return `Format ${label.toLowerCase()} tidak sesuai.`;
    if (v.stepMismatch) return `${label} tidak sesuai kelipatan yang diizinkan.`;
    return el.validationMessage;
};

// Tempat pesan: setelah field (atau setelah pembungkusnya untuk kata sandi / unggah file)
const jangkar = (el) => {
    if (el.classList.contains('sr-only')) return el.closest('label') ?? el;
    if (el.parentElement?.classList.contains('relative')) return el.parentElement;
    return el;
};
const wadah = (el) => jangkar(el).parentElement;

const tandaiGalat = (el, pesan) => {
    el.setAttribute('aria-invalid', 'true');
    const tempat = wadah(el);
    let p = tempat?.querySelector(':scope > .pesan-galat');
    if (!p) {
        p = document.createElement('p');
        p.className = 'pesan-galat';
        jangkar(el).insertAdjacentElement('afterend', p);
    }
    p.textContent = pesan;
    tempat?.querySelectorAll(':scope > .hint-isian').forEach((h) => { h.hidden = true; });
};

const hapusGalat = (el) => {
    if (el.getAttribute('aria-invalid') !== 'true') return;
    el.removeAttribute('aria-invalid');
    const tempat = wadah(el);
    tempat?.querySelectorAll(':scope > .pesan-galat').forEach((p) => p.remove());
    tempat?.querySelectorAll(':scope > .hint-isian').forEach((h) => { h.hidden = false; });
};

// Validasi bawaan browser: ganti balon pop-up dengan pesan di bawah field
let sudahFokus = false;
document.addEventListener('invalid', (e) => {
    const el = e.target;
    e.preventDefault();
    tandaiGalat(el, pesanBrowser(el));
    if (!sudahFokus) {
        sudahFokus = true;
        el.focus({ preventScroll: true });
        jangkar(el).scrollIntoView({ block: 'center', behavior: 'smooth' });
        setTimeout(() => { sudahFokus = false; }, 0);
    }
}, true);

// Begitu field diperbaiki, tanda merah dan pesannya hilang
const periksaUlang = (e) => {
    const el = e.target;
    if (!(el instanceof HTMLElement) || el.getAttribute('aria-invalid') !== 'true') return;
    if (typeof el.checkValidity !== 'function' || el.checkValidity()) hapusGalat(el);
};
document.addEventListener('input', periksaUlang);
document.addEventListener('change', periksaUlang);

// Kesalahan dari server (Laravel): tempel ke field yang namanya cocok, termasuk field buatan sendiri
const namaField = (kunci) => kunci.split('.').map((bagian, i) => (i === 0 ? bagian : `[${bagian}]`)).join('');
const pasangGalatServer = () => {
    const galat = window.galatServer ?? {};
    Object.entries(galat).forEach(([kunci, daftar]) => {
        const nama = namaField(kunci);
        const el = [...document.querySelectorAll('input, select, textarea')]
            .find((f) => f.name === nama && f.type !== 'hidden' && !f.disabled);
        if (el) tandaiGalat(el, daftar[0]);
    });
};
document.addEventListener('alpine:initialized', () => setTimeout(pasangGalatServer, 0));

window.Alpine = Alpine;
Alpine.start();
