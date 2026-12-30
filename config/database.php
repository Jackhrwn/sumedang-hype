<?php
// Fungsi file: Konfigurasi koneksi database (MySQL db_smdhype dengan timezone +07:00, SQLite, PostgreSQL, dan Redis).

use Illuminate\Support\Str;                                                                            // Mengimpor helper Str untuk prefix Redis

return [                                                                                               // Mengembalikan konfigurasi database

    'default' => env('DB_CONNECTION', 'mysql'),                                                        // Koneksi database default

    'connections' => [                                                                                 // Daftar konfigurasi koneksi database

        'sqlite' => [                                                                                  // Koneksi database SQLite
            'driver' => 'sqlite',                                                                      // Driver database SQLite
            'url' => env('DATABASE_URL'),                                                              // URL koneksi database (opsional)
            'database' => env('DB_DATABASE', database_path('database.sqlite')),                        // Lokasi file database SQLite
            'prefix' => '',                                                                            // Prefix nama tabel
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),                                 // Aktifkan batasan foreign key SQLite
        ],

        'mysql' => [                                                                                   // Koneksi database MySQL
            'driver' => 'mysql',                                                                       // Driver database MySQL
            'url' => env('DATABASE_URL'),                                                              // URL koneksi database (opsional)
            'host' => env('DB_HOST', '127.0.0.1'),                                                     // Alamat host server MySQL
            'port' => env('DB_PORT', '3306'),                                                          // Port server MySQL
            'database' => env('DB_DATABASE', 'forge'),                                                 // Nama database MySQL
            'username' => env('DB_USERNAME', 'forge'),                                                 // Nama pengguna database MySQL
            'password' => env('DB_PASSWORD', ''),                                                      // Kata sandi database MySQL
            'unix_socket' => env('DB_SOCKET', ''),                                                     // Path socket Unix MySQL (opsional)
            'charset' => 'utf8mb4',                                                                    // Set karakter koneksi database
            'collation' => 'utf8mb4_unicode_ci',                                                       // Kolasi koneksi database
            'prefix' => '',                                                                            // Prefix nama tabel
            'prefix_indexes' => true,                                                                  // Terapkan prefix pada indeks tabel
            'strict' => true,                                                                          // Aktifkan mode strict MySQL
            'engine' => null,                                                                          // Mesin penyimpanan tabel (null = default)
            'options' => extension_loaded('pdo_mysql') ? array_filter([                                // Opsi koneksi PDO tambahan
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),                                    // Sertifikat CA untuk koneksi SSL MySQL
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",                            // Atur zona waktu koneksi ke WIB (+07:00)
            ]) : [],
        ],

        'pgsql' => [                                                                                   // Koneksi database PostgreSQL
            'driver' => 'pgsql',                                                                       // Driver database PostgreSQL
            'url' => env('DATABASE_URL'),                                                              // URL koneksi database (opsional)
            'host' => env('DB_HOST', '127.0.0.1'),                                                     // Alamat host server PostgreSQL
            'port' => env('DB_PORT', '5432'),                                                          // Port server PostgreSQL
            'database' => env('DB_DATABASE', 'forge'),                                                 // Nama database PostgreSQL
            'username' => env('DB_USERNAME', 'forge'),                                                 // Nama pengguna database PostgreSQL
            'password' => env('DB_PASSWORD', ''),                                                      // Kata sandi database PostgreSQL
            'charset' => 'utf8',                                                                       // Set karakter koneksi database
            'prefix' => '',                                                                            // Prefix nama tabel
            'prefix_indexes' => true,                                                                  // Terapkan prefix pada indeks tabel
            'search_path' => 'public',                                                                 // Skema pencarian default PostgreSQL
            'sslmode' => 'prefer',                                                                     // Mode SSL koneksi PostgreSQL
        ],

        'sqlsrv' => [                                                                                  // Koneksi database SQL Server
            'driver' => 'sqlsrv',                                                                      // Driver database SQL Server
            'url' => env('DATABASE_URL'),                                                              // URL koneksi database (opsional)
            'host' => env('DB_HOST', 'localhost'),                                                     // Alamat host server SQL Server
            'port' => env('DB_PORT', '1433'),                                                          // Port server SQL Server
            'database' => env('DB_DATABASE', 'forge'),                                                 // Nama database SQL Server
            'username' => env('DB_USERNAME', 'forge'),                                                 // Nama pengguna database SQL Server
            'password' => env('DB_PASSWORD', ''),                                                      // Kata sandi database SQL Server
            'charset' => 'utf8',                                                                       // Set karakter koneksi database
            'prefix' => '',                                                                            // Prefix nama tabel
            'prefix_indexes' => true,                                                                  // Terapkan prefix pada indeks tabel
        ],

    ],

    'migrations' => 'migrations',                                                                      // Nama tabel pencatat migrasi

    'redis' => [                                                                                       // Konfigurasi koneksi Redis

        'client' => env('REDIS_CLIENT', 'phpredis'),                                                   // Nama klien Redis yang dipakai

        'options' => [                                                                                 // Opsi umum koneksi Redis
            'cluster' => env('REDIS_CLUSTER', 'redis'),                                                // Mode klaster Redis
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_database_'),  // Prefix unik untuk kunci Redis
        ],

        'default' => [                                                                                 // Koneksi Redis default
            'url' => env('REDIS_URL'),                                                                 // URL koneksi Redis (opsional)
            'host' => env('REDIS_HOST', '127.0.0.1'),                                                  // Alamat host server Redis
            'username' => env('REDIS_USERNAME'),                                                       // Nama pengguna Redis
            'password' => env('REDIS_PASSWORD'),                                                       // Kata sandi Redis
            'port' => env('REDIS_PORT', '6379'),                                                       // Port server Redis
            'database' => env('REDIS_DB', '0'),                                                        // Nomor database Redis default
        ],

        'cache' => [                                                                                   // Koneksi Redis khusus cache
            'url' => env('REDIS_URL'),                                                                 // URL koneksi Redis (opsional)
            'host' => env('REDIS_HOST', '127.0.0.1'),                                                  // Alamat host server Redis
            'username' => env('REDIS_USERNAME'),                                                       // Nama pengguna Redis
            'password' => env('REDIS_PASSWORD'),                                                       // Kata sandi Redis
            'port' => env('REDIS_PORT', '6379'),                                                       // Port server Redis
            'database' => env('REDIS_CACHE_DB', '1'),                                                  // Nomor database Redis untuk cache
        ],

    ],

];
