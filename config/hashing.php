<?php
// Fungsi file: Konfigurasi algoritma hashing password (Bcrypt/Argon2).

return [                                       // Mengembalikan konfigurasi hashing

    'driver' => 'bcrypt',                      // Algoritma hashing password default

    'bcrypt' => [                              // Pengaturan algoritma Bcrypt
        'rounds' => env('BCRYPT_ROUNDS', 10),  // Jumlah putaran hashing Bcrypt
    ],

    'argon' => [                               // Pengaturan algoritma Argon2
        'memory' => 65536,                     // Memori yang dipakai Argon2 (KiB)
        'threads' => 1,                        // Jumlah thread Argon2
        'time' => 4,                           // Jumlah iterasi Argon2
    ],

];
