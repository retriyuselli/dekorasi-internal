<?php

return [
    'license' => [
        // Nonaktif secara default. Aktifkan dengan DEKORASI_LICENSE_ENABLED=true
        // setelah kode lisensi dimasukkan, agar deploy tidak langsung mengunci aplikasi.
        'enabled' => (bool) env('DEKORASI_LICENSE_ENABLED', false),
        'server' => rtrim((string) env('DEKORASI_LICENSE_SERVER', 'https://maknafinance.id'), '/'),
        'verify_path' => '/api/item-purchase-codes/verify',
        'reverify_hours' => max(1, (int) env('DEKORASI_LICENSE_REVERIFY_HOURS', 6)),
        // Bila server lisensi tidak bisa dihubungi, aplikasi tetap jalan selama
        // verifikasi terakhir masih dalam masa tenggang ini.
        'grace_days' => max(0, (int) env('DEKORASI_LICENSE_GRACE_DAYS', 7)),
    ],

    // Contoh isi form login. Kosong secara default agar tidak tampil di halaman publik. Isi hanya di local.
    'login_placeholder' => [
        'email' => env('LOGIN_PLACEHOLDER_EMAIL'),
        'password' => env('LOGIN_PLACEHOLDER_PASSWORD'),
    ],
];
