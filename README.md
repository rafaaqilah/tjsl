# SI TJSL — Unit TJSL PT INTI (Persero)

Sistem informasi Program PUMK: data Mitra Binaan, cicilan, jurnal, kartu piutang, kolektibilitas.
Laravel 12 · PHP 8.2+ · MySQL · Blade + Alpine + Tailwind.

## Memperbarui dari versi sebelumnya

1. Ekstrak isi zip ke `C:\xampp\htdocs\tjsl` (timpa file yang ada).
2. Jalankan `perbarui.bat` di folder itu. Skrip menghapus file versi lama, menjalankan
   `composer dump-autoload`, lalu `php artisan migrate:fresh --seed` (**database dikosongkan**).

## Susunan kode

| Bagian | File |
| --- | --- |
| Semua model | `app/Models/Model.php` (dimuat lewat `composer.json` > autoload > files) |
| Semua fungsi bersama | `app/Support/Fungsi.php` (uang, jadwal, kartu piutang, kolektibilitas, pembagian cicilan, jurnal, buku besar, neraca saldo, menu) |
| Pemeriksaan akses | `app/Http/Middleware/Akses.php` (login, akun aktif, wajib ganti sandi, peran) |
| 1 menu = 1 controller + 1 view | `app/Http/Controllers/<Menu>Controller.php` dan `resources/views/<menu>.blade.php` |
| Komponen tampilan bersama | `resources/views/components/*` (layout, field, tombol, status, logo, pilih wilayah) |
| Pengaturan bisnis | `config/tjsl.php` (akun jurnal otomatis, batas kolektibilitas, wilayah, sektor) |
| Database | satu migrasi `database/migrations/2026_12_11_000001_create_tabel_tjsl.php`, skema SQL `database/skema-si-tjsl.sql` |
| Data contoh | `database/seeders/DatabaseSeeder.php` (ILUSTRASI) |

## Database minimal (10 tabel aplikasi)

`users`, `akun`, `proposal`, `survei`, `kontrak` (data mitra + ketentuan pinjaman, kunci `no_kontrak`),
`jaminan`, `jurnal`, `jurnal_detail`, `konfirmasi`, `kritik_saran`.

- Mitra Binaan tidak punya ID sendiri; nomor kontrak wajib dan menjadi kunci.
- Tidak ada tabel angsuran/jadwal/kolektibilitas terpisah: **cicilan = jurnal angsuran**. Kartu piutang,
  kolektibilitas, dashboard, buku besar, dan neraca saldo dihitung langsung dari jurnal, jadi uang yang masuk
  langsung terlihat tanpa menunggu akhir bulan. Jurnal manual yang diberi nomor kontrak juga langsung masuk kartu piutang.
- Kolektibilitas dari hari keterlambatan: Lancar ≤30, Kurang Lancar ≤180, Diragukan ≤270, Macet >270
  (sesuai sebaran Laporan Manajemen Mei 2023; dapat diubah di `config/tjsl.php`).

## Logo PT INTI

Simpan file logo resmi sebagai `public/img/logo-inti.png`. Selama file belum ada, tampil teks "INTI".

## Pengujian

`php artisan test` — 26 test alur utama (SQLite memori; lihat `phpunit.xml`).

## Akun contoh (ILUSTRASI)

ops01, akt01, manager01, admin01; Mitra: 6001, 6002, 6004. Sandi `Ilustrasi#2026` (wajib diganti).
