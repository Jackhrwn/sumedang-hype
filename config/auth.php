<?php
// Fungsi file: Konfigurasi autentikasi pengguna (guard web, provider Eloquent User, dan pengaturan reset password).

return [                                         // Mengembalikan konfigurasi autentikasi

    'defaults' => [                              // Pilihan guard dan broker password default
        'guard' => 'web',                        // Guard autentikasi default yang dipakai
        'passwords' => 'users',                  // Broker reset password default
    ],

    'guards' => [                                // Definisi guard autentikasi
        'web' => [                               // Guard web berbasis sesi
            'driver' => 'session',               // Driver autentikasi berbasis sesi
            'provider' => 'users',               // Provider data pengguna yang digunakan
        ],
    ],

    'providers' => [                             // Definisi provider data pengguna
        'users' => [                             // Provider pengguna aplikasi
            'driver' => 'eloquent',              // Driver provider berbasis Eloquent
            'model' => App\Models\User::class,   // Model Eloquent yang mewakili pengguna
        ],

    ],

    'passwords' => [                             // Definisi broker reset password
        'users' => [                             // Broker reset password untuk pengguna
            'provider' => 'users',               // Provider pengguna yang terkait
            'table' => 'password_reset_tokens',  // Tabel penyimpanan token reset password
            'expire' => 60,                      // Masa berlaku token reset (menit)
            'throttle' => 60,                    // Jeda pengiriman ulang token (detik)
        ],
    ],

    'password_timeout' => 10800,                 // Batas waktu konfirmasi password (detik)

];
