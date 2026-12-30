<?php
// Fungsi file: Konfigurasi antrean pekerjaan latar belakang (queue) dan pencatatan job gagal.

return [                                                                                           // Mengembalikan konfigurasi antrean

    'default' => env('QUEUE_CONNECTION', 'sync'),                                                  // Koneksi antrean default

    'connections' => [                                                                             // Daftar koneksi antrean

        'sync' => [                                                                                // Koneksi antrean sinkron (langsung dijalankan)
            'driver' => 'sync',                                                                    // Driver antrean sinkron
        ],

        'database' => [                                                                            // Koneksi antrean berbasis database
            'driver' => 'database',                                                                // Driver antrean database
            'table' => 'jobs',                                                                     // Nama tabel penyimpanan job
            'queue' => 'default',                                                                  // Nama antrean default
            'retry_after' => 90,                                                                   // Batas waktu percobaan ulang job (detik)
            'after_commit' => false,                                                               // Jalankan job setelah transaksi database selesai
        ],

        'beanstalkd' => [                                                                          // Koneksi antrean Beanstalkd
            'driver' => 'beanstalkd',                                                              // Driver antrean Beanstalkd
            'host' => 'localhost',                                                                 // Host server Beanstalkd
            'queue' => 'default',                                                                  // Nama antrean default
            'retry_after' => 90,                                                                   // Batas waktu percobaan ulang job (detik)
            'block_for' => 0,                                                                      // Lama menunggu job baru (detik)
            'after_commit' => false,                                                               // Jalankan job setelah transaksi database selesai
        ],

        'sqs' => [                                                                                 // Koneksi antrean Amazon SQS
            'driver' => 'sqs',                                                                     // Driver antrean SQS
            'key' => env('AWS_ACCESS_KEY_ID'),                                                     // Kunci akses AWS
            'secret' => env('AWS_SECRET_ACCESS_KEY'),                                              // Rahasia akses AWS
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),  // Prefix URL antrean SQS
            'queue' => env('SQS_QUEUE', 'default'),                                                // Nama antrean SQS
            'suffix' => env('SQS_SUFFIX'),                                                         // Sufiks nama antrean SQS
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),                                    // Wilayah AWS untuk SQS
            'after_commit' => false,                                                               // Jalankan job setelah transaksi database selesai
        ],

        'redis' => [                                                                               // Koneksi antrean Redis
            'driver' => 'redis',                                                                   // Driver antrean Redis
            'connection' => 'default',                                                             // Nama koneksi Redis yang dipakai
            'queue' => env('REDIS_QUEUE', 'default'),                                              // Nama antrean default
            'retry_after' => 90,                                                                   // Batas waktu percobaan ulang job (detik)
            'block_for' => null,                                                                   // Lama menunggu job baru (detik)
            'after_commit' => false,                                                               // Jalankan job setelah transaksi database selesai
        ],

    ],

    'failed' => [                                                                                  // Konfigurasi pencatatan job yang gagal
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),                                  // Driver penyimpanan job gagal
        'database' => env('DB_CONNECTION', 'mysql'),                                               // Koneksi database untuk job gagal
        'table' => 'failed_jobs',                                                                  // Nama tabel job gagal
    ],

];
