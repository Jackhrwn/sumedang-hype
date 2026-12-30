<?php
// Fungsi file: Konfigurasi driver dan penyimpanan cache aplikasi.

use Illuminate\Support\Str;                                                                 // Mengimpor helper Str untuk membentuk prefix cache

return [                                                                                    // Mengembalikan konfigurasi cache

    'default' => env('CACHE_DRIVER', 'file'),                                               // Driver cache default

    'stores' => [                                                                           // Daftar penyimpanan cache yang tersedia

        'apc' => [                                                                          // Penyimpanan cache APC
            'driver' => 'apc',                                                              // Driver cache APC
        ],

        'array' => [                                                                        // Penyimpanan cache di memori (khusus pengujian)
            'driver' => 'array',                                                            // Driver cache array
            'serialize' => false,                                                           // Nonaktifkan serialisasi nilai
        ],

        'database' => [                                                                     // Penyimpanan cache di tabel database
            'driver' => 'database',                                                         // Driver cache database
            'table' => 'cache',                                                             // Nama tabel cache
            'connection' => null,                                                           // Koneksi database untuk cache (null = default)
            'lock_connection' => null,                                                      // Koneksi database untuk cache lock
        ],

        'file' => [                                                                         // Penyimpanan cache di sistem berkas
            'driver' => 'file',                                                             // Driver cache file
            'path' => storage_path('framework/cache/data'),                                 // Lokasi folder penyimpanan cache file
        ],

        'memcached' => [                                                                    // Penyimpanan cache Memcached
            'driver' => 'memcached',                                                        // Driver cache Memcached
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),                              // ID koneksi persisten Memcached
            'sasl' => [                                                                     // Kredensial SASL Memcached
                env('MEMCACHED_USERNAME'),                                                  // Nama pengguna SASL Memcached
                env('MEMCACHED_PASSWORD'),                                                  // Kata sandi SASL Memcached
            ],
            'options' => [                                                                  // Opsi tambahan klien Memcached
            ],
            'servers' => [                                                                  // Daftar server Memcached
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),                           // Host server Memcached
                    'port' => env('MEMCACHED_PORT', 11211),                                 // Port server Memcached
                    'weight' => 100,                                                        // Bobot server Memcached
                ],
            ],
        ],

        'redis' => [                                                                        // Penyimpanan cache Redis
            'driver' => 'redis',                                                            // Driver cache Redis
            'connection' => 'cache',                                                        // Koneksi Redis untuk operasi cache
            'lock_connection' => 'default',                                                 // Koneksi Redis untuk cache lock
        ],

        'dynamodb' => [                                                                     // Penyimpanan cache DynamoDB
            'driver' => 'dynamodb',                                                         // Driver cache DynamoDB
            'key' => env('AWS_ACCESS_KEY_ID'),                                              // Kunci akses AWS
            'secret' => env('AWS_SECRET_ACCESS_KEY'),                                       // Rahasia akses AWS
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),                             // Wilayah AWS untuk DynamoDB
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),                                // Nama tabel DynamoDB
            'endpoint' => env('DYNAMODB_ENDPOINT'),                                         // Endpoint kustom DynamoDB
        ],

        'octane' => [                                                                       // Penyimpanan cache Octane
            'driver' => 'octane',                                                           // Driver cache Octane
        ],

    ],

    'prefix' => env('CACHE_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_cache_'),  // Prefix unik untuk kunci-kunci cache

];
