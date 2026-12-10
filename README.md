# SI TJSL — Tahap 1: Database, Model, Service Domain, dan Seeder

Sistem Informasi Pengelolaan Pinjaman, Piutang Mitra Binaan UMKM, dan Laporan Keuangan Berbasis SAK EP
pada Unit TJSL PT INTI (Persero). Paket ini berisi berkas Tahap 1 yang disalin ke atas proyek Laravel 12 baru.

> Seluruh data seeder adalah **ILUSTRASI**. Nama mitra dan nomor kontrak (PK5089, PK5108, PK5112) diambil dari
> permintaan; nominal, alamat, nomor VA, rekening, kode COA, dan batas kolektibilitas adalah contoh dan wajib
> diganti dengan data resmi Unit TJSL.

## 1. Instalasi

Prasyarat: PHP 8.2+ (ekstensi pdo_mysql, mbstring, intl, gd, zip), Composer 2, MySQL 8.0, Node.js 20+
(Laragon atau XAMPP).

```bash
composer create-project laravel/laravel:^12.0 si-tjsl
cd si-tjsl

composer require spatie/laravel-permission:^6.0
composer require livewire/livewire:^3.0
composer require barryvdh/laravel-dompdf:^3.0
composer require maatwebsite/excel:^3.1

php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
php artisan vendor:publish --provider="Maatwebsite\Excel\ExcelServiceProvider" --tag=config
php artisan livewire:publish --config

npm install
npm install -D tailwindcss@^3.4 postcss autoprefixer @tailwindcss/forms
npx tailwindcss init -p
```

Salin isi paket ini ke folder proyek dan **timpa** berkas yang sama namanya
(`database/migrations/0001_01_01_000000_create_users_table.php`, `config/filesystems.php`,
`app/Models/User.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php`).

Atur `.env`:

```dotenv
APP_NAME="SI TJSL"
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=si_tjsl
DB_USERNAME=root
DB_PASSWORD=
DB_COLLATION=utf8mb4_unicode_ci

SESSION_DRIVER=database

# Kata sandi awal akun seeder (semua akun wajib ganti sandi saat login pertama)
SEED_PASSWORD="Ilustrasi#2026"

# Konfigurasi bisnis (lihat config/tjsl.php; semua nilai ILUSTRASI / [ISI])
TJSL_METODE_JASA=flat
TJSL_BASIS_PERSEN_JASA=tahunan
TJSL_POLLING_DETIK=20
```

Buat database lalu jalankan:

```bash
php artisan migrate:fresh --seed
```

## 2. Struktur berkas Tahap 1

```
app/
  Domain/                      Logika murni tanpa Laravel (bisa diuji tanpa database)
    Uang.php                   Konversi DECIMAL <-> sen (int), tanpa float
    JadwalCalculator.php       Jadwal angsuran (jasa flat, pembulatan, tanggal jatuh tempo)
    AlokasiCalculator.php      Alokasi: jasa -> tunggakan pokok -> pokok berjalan -> lebih bayar
    KolektibilitasCalculator.php  Tunggakan, hari telat, status kolektibilitas, tindakan penagihan
  Enums/                       Peran, StatusVerifikasi, StatusKolektibilitas, StatusJadwal,
                               KomponenAlokasi, KategoriAlokasi, SumberAngsuran, SumberJurnal,
                               KelompokAkun, StatusKritikSaran
  Exceptions/TransaksiDitolakException.php
  Models/                      19 model Eloquent
  Services/                    JurnalService, NomorBuktiService, JadwalAngsuranService,
                               PenyaluranService, PencatatanAngsuranService,
                               VerifikasiKonfirmasiService, NotifikasiService,
                               KolektibilitasService, SuratTagihService
config/
  tjsl.php                     Parameter bisnis: metode jasa, pemetaan COA, kolektibilitas, penagihan,
                               bukti pembayaran, polling
  filesystems.php              Disk "bukti" di storage/app/private/bukti-pembayaran (bukan public)
database/
  migrations/                  20 migration (users diganti + 19 tabel domain)
  factories/UserFactory.php
  seeders/                     8 seeder ilustrasi
```

## 3. Tabel dan penyimpangan dari ERD

Struktur mengikuti ERD dan dua class diagram. Penyimpangan berikut disengaja dan merujuk ke temuan PRD:

| Tabel | Perubahan terhadap ERD | Alasan |
| --- | --- | --- |
| users | Tanpa kolom `role`; role disimpan oleh spatie/laravel-permission. Tambah `nama`, `aktif`, `harus_ganti_password` | Satu sumber hak akses; PRD Temuan 9 |
| proposal | Tambah `hasil_kelayakan`, `catatan_kelayakan`, `dinilai_oleh`, `dinilai_pada` | PRD Temuan 8: keputusan Manager belum punya tempat |
| survei | Ejaan "survei"; tambah `nama_petugas_survei_2` | UR lama mencatat dua petugas |
| kontrak_pinjaman | Tambah `id_proposal`, `status_kontrak`; `no_virtual_account` unique | Jejak asal kontrak; PRD Temuan 10 |
| penyaluran | Tambah `jumlah`, `dicatat_oleh` | ERD tidak punya nominal penyaluran |
| jadwal_pembayaran | Tambah `pokok_terbayar`, `jasa_terbayar`, `status_jadwal`; unique (no_kontrak, no) | PRD Temuan 4 |
| konfirmasi_pembayaran | **Tanpa no_kontrak** (keputusan tetap). Tambah `id_mitra`, `id_user` (dari sesi), `token_kirim` unique, `alasan_penolakan`, `referensi_mutasi` unique, `tanggal_mutasi`, `diverifikasi_*` | PRD Temuan 1, 2, 11 |
| angsuran | `id_jadwal` diganti tabel alokasi; tambah `sumber`, `lebih_bayar`, `referensi_mutasi` unique; `id_konfirmasi` unique | PRD Temuan 3, 4 |
| alokasi_angsuran | **Tabel baru**; composite unique (id_angsuran, id_jadwal, komponen) | PRD Temuan 4; anti double-posting |
| jurnal_umum + jurnal_detail | Kepala–detail (class diagram 2); `sumber_tipe` + `sumber_id` unique | PRD Temuan 5 |
| coa | Tambah `is_kas_setara_kas`, `aktivitas_arus_kas`, `aktif`, `catatan` | Laporan Arus Kas (PRD 4.4) |
| kolektibilitas | Snapshot per kontrak per bulan; `status_sistem` vs `status_kolek` + alasan | PRD Temuan 7 |
| kritik_saran, notifikasi | **Tabel baru** ([USULAN], belum ada di ERD) | Konteks proyek |

## 4. Aturan yang sudah ditegakkan di Tahap 1

- **Alokasi pembayaran**: jasa (tunggakan lalu berjalan) -> pokok tunggakan -> pokok berjalan -> jadwal berikutnya
  (lebih bayar) -> sisa menjadi titipan. Kurang bayar tetap melekat di jadwalnya sebagai tunggakan.
- **Jurnal otomatis seimbang**: penyaluran (Dr Piutang / Cr Bank Penyaluran) dan penerimaan
  (Dr Bank VA / Cr Piutang, Cr Pendapatan Jasa, Cr Titipan Lebih Bayar). Jurnal ditolak bila debet != kredit.
- **Anti pencatatan ganda (sisi server)**: `lockForUpdate` pada konfirmasi, kontrak, dan jadwal; pemeriksaan ulang
  status "Menunggu Verifikasi" di dalam transaksi; `firstOrCreate` pada angsuran (per id_konfirmasi) dan alokasi;
  unique pada `referensi_mutasi`, `token_kirim`, `id_konfirmasi`, dan sumber jurnal.
- **Bukti pembayaran** disimpan di disk `bukti` (di luar folder publik). Validasi jpg/png/pdf maks. 2 MB dan
  tombol kirim yang dinonaktifkan Alpine.js dikerjakan di Tahap 2 dan 4 (form request + view).

## 5. Akun ilustrasi

| Username | Role | Catatan |
| --- | --- | --- |
| ops01 | Staf Operasional | Menerima notifikasi konfirmasi baru |
| akt01 | Staf Akuntansi | Pencatat penyaluran |
| manager01 | Manager | Penilai kelayakan |
| admin01 | Admin | |
| PK5089 | Mitra Binaan | Neni Tresnawati – Perdagangan – lancar |
| PK5108 | Mitra Binaan | Tedi Supriadi – Jasa – menunggak, 1 konfirmasi ditolak, 1 menunggu verifikasi |
| PK5112 | Mitra Binaan | Dasep Cahyo – Industri – lebih bayar |

Semua akun memakai `SEED_PASSWORD` dan wajib mengganti kata sandi saat login pertama.

## 6. Item [ISI] yang memengaruhi kode

Lihat `config/tjsl.php`. Sebelum data nyata dipakai, Unit TJSL perlu memastikan: metode dan basis persen jasa,
aturan pembulatan, kode COA per transaksi, kriteria kolektibilitas, batas penagihan 3/6 bulan, serta apakah
satu akun mitra selalu tepat satu kontrak aktif (PRD Temuan 1).

---

# Tahap 2 — Backend: autentikasi, konfirmasi, verifikasi, notifikasi, kolektibilitas

Proyek terpasang di Laravel **12** (Composer menolak Laravel 11 karena seluruh versinya memiliki
laporan celah keamanan dan masa dukungan keamanannya sudah berakhir). Struktur kode sama dengan Laravel 11.

## Isi Tahap 2

| Bagian | Berkas |
| --- | --- |
| Konfigurasi aplikasi | `bootstrap/app.php` (alias middleware role, `akun.aktif`, `wajib.ganti.sandi`; pesan TransaksiDitolakException) |
| Route | `routes/web.php` (40 route: `/login`, `/mitra/*`, `/tjsl/*`, `/bukti-pembayaran/{id}`) |
| Middleware | `PastikanAkunAktif`, `WajibGantiPassword` |
| Form Request | Login (kunci 60 detik setelah 5x gagal), ganti sandi, kirim konfirmasi (jpg/png/pdf, maks. 2 MB, token anti double-submit), terima/tolak, angsuran manual, penyaluran, kolektibilitas, surat tagih, kritik & saran, kelayakan |
| Policy | `KonfirmasiPembayaranPolicy` (lihat bukti, verifikasi), `KontrakPinjamanPolicy` (kartu piutang) |
| Service baru | `KonfirmasiPembayaranService` (kirim, idempoten), `KartuPiutangService` (kartu + ringkasan) |
| Controller | Auth, Portal, Bukti, Mitra (Beranda, Konfirmasi, Kartu Piutang, Kritik & Saran), TJSL (Dashboard, Notifikasi, Verifikasi, Angsuran, Penyaluran, Kolektibilitas, Surat Tagih, Kartu Piutang, Kritik & Saran, Kelayakan) |
| Livewire | `App\Livewire\NotifikasiBadge` + `resources/views/livewire/notifikasi-badge.blade.php` (wire:poll) |
| Pengujian | `tests/Unit/KalkulatorDomainTest.php`, `tests/Feature/*` (34 test) |

## Yang belum ada (Tahap 3 dan 4)

Halaman Blade (login, dashboard, verifikasi, portal mitra, dan lainnya) belum dibuat, sehingga membuka
URL GET di browser masih menghasilkan error "View not found". Logika di balik setiap halaman sudah diuji
lewat feature test. CRUD data master (proposal, survei, kontrak, jaminan, akun) dan siklus akuntansi
(jurnal manual, buku besar, neraca saldo) dikerjakan bersama tampilannya di Tahap 3.

## Menjalankan pengujian

```
php artisan test
```

`phpunit.xml` memakai SQLite di memori. Bila muncul "could not find driver", buka `C:\xampp\php\php.ini`,
hapus tanda `;` di depan `extension=pdo_sqlite` dan `extension=sqlite3`, lalu jalankan ulang.

Untuk menguji di MySQL XAMPP, buat database `si_tjsl_test` lalu ubah dua baris di `phpunit.xml`:
`DB_CONNECTION` menjadi `mysql` dan `DB_DATABASE` menjadi `si_tjsl_test`. **Jangan** arahkan ke `si_tjsl`,
karena pengujian mengosongkan database.
