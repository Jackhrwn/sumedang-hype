<?php
// Fungsi file: Konfigurasi disk penyimpanan berkas lokal dan publik aplikasi.

return [                                                                             // Mengembalikan konfigurasi sistem berkas

    'default' => env('FILESYSTEM_DISK', 'local'),                                    // Disk penyimpanan default

    'disks' => [                                                                     // Daftar disk penyimpanan

        'local' => [                                                                 // Disk penyimpanan lokal privat
            'driver' => 'local',                                                     // Driver disk lokal
            'root' => storage_path('app'),                                           // Folder akar disk lokal
            'throw' => false,                                                        // Jangan lempar exception saat operasi gagal
        ],

        'public' => [                                                                // Disk penyimpanan lokal publik
            'driver' => 'local',                                                     // Driver disk publik
            'root' => storage_path('app/public'),                                    // Folder akar disk publik
            'url' => env('APP_URL').'/storage',                                      // URL publik untuk berkas disk ini
            'visibility' => 'public',                                                // Hak akses berkas bersifat publik
            'throw' => false,                                                        // Jangan lempar exception saat operasi gagal
        ],

        's3' => [                                                                    // Disk penyimpanan Amazon S3
            'driver' => 's3',                                                        // Driver disk S3
            'key' => env('AWS_ACCESS_KEY_ID'),                                       // Kunci akses AWS
            'secret' => env('AWS_SECRET_ACCESS_KEY'),                                // Rahasia akses AWS
            'region' => env('AWS_DEFAULT_REGION'),                                   // Wilayah AWS untuk bucket S3
            'bucket' => env('AWS_BUCKET'),                                           // Nama bucket S3
            'url' => env('AWS_URL'),                                                 // URL kustom bucket S3 (opsional)
            'endpoint' => env('AWS_ENDPOINT'),                                       // Endpoint kustom S3 (opsional)
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),  // Gunakan URL bergaya path untuk endpoint
            'throw' => false,                                                        // Jangan lempar exception saat operasi gagal
        ],

    ],

    'links' => [                                                                     // Pemetaan tautan simbolik storage
        public_path('storage') => storage_path('app/public'),                        // Tautan public/storage menuju storage/app/public
    ],

];
