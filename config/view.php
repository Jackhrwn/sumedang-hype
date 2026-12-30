<?php
// Fungsi file: Konfigurasi lokasi direktori template Blade dan folder kompilasi view.

return [                                           // Mengembalikan konfigurasi view

    'paths' => [                                   // Daftar lokasi folder template Blade
        resource_path('views'),                    // Folder view bawaan aplikasi
    ],

    'compiled' => env(                             // Lokasi folder hasil kompilasi view
        'VIEW_COMPILED_PATH',                      // Nama variabel environment lokasi kompilasi
        realpath(storage_path('framework/views'))  // Lokasi default kompilasi view di storage
    ),

];
