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

window.Alpine = Alpine;
Alpine.start();
