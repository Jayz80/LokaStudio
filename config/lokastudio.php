<?php

return [

    // Berapa menit slot ditahan setelah checkout sebelum dianggap kedaluwarsa.
    'hold_minutes' => (int) env('LOKASTUDIO_HOLD_MINUTES', 15),

    // true: studio baru harus disetujui admin dulu. false: langsung aktif.
    'verify_studios' => (bool) env('LOKASTUDIO_VERIFIKASI', false),

    // simulasi: tombol "Simulasikan pembayaran" tersedia. midtrans: QRIS asli lewat Midtrans.
    'payment_mode' => env('LOKASTUDIO_PAYMENT', 'simulasi'),

    // Kunci halaman setup sementara (/setup/KUNCI/migrate). Kosongkan setelah selesai dipakai.
    'setup_token' => env('SETUP_TOKEN'),

    // Berapa hari ke depan jadwal boleh dipesan.
    'horizon_days' => 60,

    'max_photos' => 6,
    'per_page' => 12,

    // Lokasi penyimpanan foto unggahan. Kosongkan untuk memakai storage/app/uploads.
    // Di Wasmer, isi dengan path volume Storage supaya foto tidak hilang saat redeploy.
    'uploads_path' => env('UPLOADS_PATH'),

    // Password akun demo (khusus data contoh).
    'demo_password' => env('LOKASTUDIO_DEMO_PASSWORD', 'demo12345'),
];
