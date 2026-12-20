<?php

/*
|--------------------------------------------------------------------------
| Pengaturan SI TJSL
|--------------------------------------------------------------------------
| Nilai bertanda [ISI] wajib dicek Unit TJSL sebelum dipakai untuk data nyata.
*/

return [

    // Bank penyaluran dan penerimaan BRIVA (penyaluran PUMK melalui BRI)
    'bank_utama' => '1-103',

    /*
    | Akun yang dipakai jurnal otomatis. Nama akun mengikuti Laporan Manajemen Program
    | TJSL Mei 2023; kode akun masih ILUSTRASI. [ISI: kode akun resmi]
    */
    'akun' => [
        'kas' => '1-101',
        'bank_mandiri' => '1-102',
        'bank_bri' => '1-103',
        'piutang' => '1-201',
        'penyisihan_piutang' => '1-202',
        'piutang_bermasalah' => '1-401',
        'penyisihan_bermasalah' => '1-402',
        'lebih_bayar' => '2-101',
        'belum_teridentifikasi' => '2-102',
        'pendapatan_jasa' => '4-101',
        'jasa_giro' => '4-102',
        'pendapatan_lain' => '4-103',
        'inventaris' => '1-301',
        'aset_neto_tidak_terikat' => '3-102',
        'dana_pembinaan' => '5-101',
        'dana_bina_lingkungan' => '5-102',
        'beban_administrasi' => '5-103',
        'beban_pemeliharaan' => '5-105',
        'beban_penyisihan' => '5-106',
    ],

    /*
    | Skor kinerja (persen minimal => skor). Sesuai Laporan Manajemen Mei 2023:
    | kolektibilitas 61,72% = skor 2, efektivitas 28,09% = skor 0, target 100% = skor 3.
    | [ISI: konfirmasi tabel skor resmi]
    */
    'skor_kolektibilitas' => [70 => 3, 40 => 2, 10 => 1, 0 => 0],
    'skor_efektivitas' => [90 => 3, 85 => 2, 80 => 1, 0 => 0],

    // Target RKA penyaluran per tahun (Rp). [ISI: angka RKA resmi; kosong = ditampilkan [ISI]]
    'rka_penyaluran' => [],

    // Penandatangan laporan dan surat tagih. [ISI: nama dan NIP pejabat]
    'penandatangan' => ['jabatan' => 'Manager TJSL', 'nama' => '[ISI: nama Manager TJSL]', 'nip' => '[ISI: NIP]'],

    /*
    | Penagihan menurut jumlah angsuran tertunggak: kurang dari 3 bulan WhatsApp/telepon,
    | 3 s.d. 6 bulan surat tagih, lebih dari 6 bulan kunjungan langsung.
    */
    'penagihan' => ['surat_mulai_bulan' => 3, 'kunjungan_lebih_dari_bulan' => 6],

    // Kontak Unit TJSL untuk Mitra Binaan (halaman login & lupa kata sandi Portal Mitra). [ISI: kontak resmi]
    'kontak' => [
        'telepon' => '[ISI: nomor telepon / WhatsApp Unit TJSL]',
        'email' => '[ISI: email Unit TJSL]',
        'alamat' => 'PT INTI (Persero), Jl. Moch. Toha No. 77, Bandung',
        'jam' => 'Senin–Jumat, 08.00–16.00 WIB',
    ],

    'bank_pengirim' => ['BRI', 'Mandiri', 'BNI', 'BCA', 'BSI', 'BJB', 'Lainnya'],

    // Pilihan rekening penerimaan cicilan
    'rekening_penerimaan' => ['1-103' => 'Bank BRI (BRIVA)', '1-102' => 'Bank Mandiri', '1-101' => 'Kas'],

    /*
    | Kolektibilitas menurut hari keterlambatan angsuran tertua yang belum dibayar.
    | Batas di bawah sesuai sebaran pada Laporan Manajemen Mei 2023
    | (Lancar s.d. 30 hari, Kurang Lancar s.d. 180, Diragukan s.d. 270, lebih dari itu Macet).
    | Bobot dipakai untuk Tingkat Pengembalian Pinjaman (100%, 75%, 25%, 0%).
    */
    'kolektibilitas' => [
        'Lancar' => ['sampai_hari' => 30, 'bobot' => 100],
        'Kurang Lancar' => ['sampai_hari' => 180, 'bobot' => 75],
        'Diragukan' => ['sampai_hari' => 270, 'bobot' => 25],
        'Macet' => ['sampai_hari' => null, 'bobot' => 0],
    ],

    'sektor' => ['Industri', 'Perdagangan', 'Pertanian', 'Perkebunan', 'Perikanan', 'Peternakan', 'Jasa', 'Lain-lain'],

    // Wilayah kerja: Banten, Jawa Barat, Jawa Tengah. [ISI: tambah atau kurangi kabupaten/kota]
    // Batas pinjaman per Mitra Binaan (kebijakan perusahaan; PER-1/MBU/03/2023 membolehkan s.d. Rp250 juta).
    // Berlaku untuk nilai pengajuan, nilai disetujui, dan pinjaman kontrak baru.
    'maks_pinjaman' => 50_000_000,

    'wilayah' => [
        'Banten' => [
            'Kab. Serang', 'Kota Serang', 'Kota Cilegon', 'Kab. Pandeglang', 'Kab. Lebak',
            'Kab. Tangerang', 'Kota Tangerang', 'Kota Tangerang Selatan',
        ],
        'Jawa Barat' => [
            'Kota Bandung', 'Kab. Bandung', 'Kab. Bandung Barat', 'Kota Cimahi', 'Kab. Sumedang',
            'Kab. Subang', 'Kab. Majalengka', 'Kab. Sukabumi', 'Kab. Indramayu', 'Kab. Cirebon',
            'Kab. Ciamis', 'Kab. Garut', 'Kab. Tasikmalaya', 'Kab. Cianjur', 'Kab. Kuningan',
        ],
        'Jawa Tengah' => [
            'Kab. Brebes', 'Kab. Tegal', 'Kota Tegal', 'Kab. Cilacap', 'Kab. Banyumas',
            'Kota Semarang', 'Kab. Semarang', 'Kota Surakarta', 'Kab. Pekalongan',
        ],
    ],

    // Bukti pembayaran mitra: jpg/png/pdf, maks. 2 MB, disimpan di luar folder public
    'bukti' => [
        'disk' => 'bukti',
        'mimes' => 'jpg,jpeg,png,pdf',
        'maks_kb' => 2048,
    ],

    // Selang waktu pemeriksaan badge notifikasi (detik)
    'polling_detik' => 20,
];
