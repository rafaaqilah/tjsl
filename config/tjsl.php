<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Bisnis SI TJSL
|--------------------------------------------------------------------------
|
| Semua nilai bertanda [ISI] adalah placeholder yang WAJIB diganti oleh
| Unit TJSL PT INTI sebelum aplikasi dipakai untuk data nyata.
| Nilai bertanda ILUSTRASI hanya dipakai agar seeder dan pengujian berjalan.
|
*/

return [

    /*
    | Perhitungan jasa pinjaman (PRD Temuan 12).
    | 'flat'  : jasa = pinjaman x persen_jasa/100 x (lama_angsuran/12), dibagi rata per bulan.
    | basis_persen_jasa 'tahunan' berarti persen_jasa pada kontrak adalah persen per tahun.
    | [ISI: konfirmasi metode jasa, basis persen, dan aturan pembulatan resmi]
    */
    'jasa' => [
        'metode' => env('TJSL_METODE_JASA', 'flat'),
        'basis_persen_jasa' => env('TJSL_BASIS_PERSEN_JASA', 'tahunan'),
    ],

    /*
    | Pemetaan akun untuk jurnal otomatis (PRD Temuan 5, DEP-03).
    | Kode di bawah ILUSTRASI dan harus sama dengan kolom coa.kode_rekening.
    | [ISI: kode COA resmi Unit TJSL per jenis transaksi]
    */
    'coa' => [
        'bank_penyaluran' => env('TJSL_COA_BANK_PENYALURAN', '1-102'),
        'bank_virtual_account' => env('TJSL_COA_BANK_VA', '1-103'),
        'piutang_mitra_binaan' => env('TJSL_COA_PIUTANG_MB', '1-201'),
        'pendapatan_jasa' => env('TJSL_COA_PENDAPATAN_JASA', '4-101'),
        'titipan_lebih_bayar' => env('TJSL_COA_TITIPAN_LEBIH_BAYAR', '2-101'),
    ],

    /*
    | Penomoran bukti jurnal. Format: PREFIX-YYYYMM-#### (ILUSTRASI).
    */
    'nomor_bukti' => [
        'penyaluran' => 'BKK',
        'angsuran' => 'BKM',
        'manual' => 'BM',
        'panjang_urut' => 4,
    ],

    /*
    | Kriteria kolektibilitas berdasarkan hari keterlambatan jadwal tertua yang belum lunas
    | (PRD Temuan 7, DEP-05). Batas di bawah ILUSTRASI.
    | [ISI: kriteria resmi sesuai Permen BUMN PER-1/MBU/03/2023 atau kebijakan internal]
    */
    'kolektibilitas' => [
        'lancar_maks_hari' => (int) env('TJSL_KOLEK_LANCAR_MAKS_HARI', 30),
        'kurang_lancar_maks_hari' => (int) env('TJSL_KOLEK_KURANG_LANCAR_MAKS_HARI', 90),
        'diragukan_maks_hari' => (int) env('TJSL_KOLEK_DIRAGUKAN_MAKS_HARI', 180),
    ],

    /*
    | Tindakan penagihan menurut jumlah jadwal tertunggak (fakta dari konteks):
    | < 3 bulan telepon, 3 s.d. 6 bulan surat peringatan, > 6 bulan kunjungan.
    | Satuan "bulan" = jumlah jadwal jatuh tempo yang belum lunas.
    | [ISI: konfirmasi satuan bulan dan perlakuan batas tepat 3 dan 6 bulan]
    */
    'penagihan' => [
        'surat_mulai_bulan' => 3,
        'kunjungan_lebih_dari_bulan' => 6,
    ],

    /*
    | Bukti pembayaran (keputusan tetap): jpg/png/pdf, maks. 2 MB, di luar folder publik.
    */
    'bukti_pembayaran' => [
        'disk' => 'bukti',
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
        'mimetypes' => ['image/jpeg', 'image/png', 'application/pdf'],
        'maks_kb' => 2048,
    ],

    /*
    | Notifikasi (keputusan tetap): badge + polling, tanpa WebSocket.
    */
    'notifikasi' => [
        'interval_polling_detik' => (int) env('TJSL_POLLING_DETIK', 20),
    ],

];
