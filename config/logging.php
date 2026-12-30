<?php
// Fungsi file: Konfigurasi saluran pencatatan log error dan aktivitas aplikasi.

use Monolog\Handler\NullHandler;                                                                  // Mengimpor handler Null Monolog
use Monolog\Handler\StreamHandler;                                                                // Mengimpor handler Stream Monolog
use Monolog\Handler\SyslogUdpHandler;                                                             // Mengimpor handler SyslogUdp Monolog

return [                                                                                          // Mengembalikan konfigurasi logging

    'default' => env('LOG_CHANNEL', 'stack'),                                                     // Kanal log default

    'deprecations' => [                                                                           // Pengaturan pencatatan peringatan deprecation
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),                                     // Kanal log untuk pesan deprecation
        'trace' => false,                                                                         // Sertakan stack trace pada pesan deprecation
    ],

    'channels' => [                                                                               // Daftar kanal log yang tersedia
        'stack' => [                                                                              // Kanal log bertumpuk (stack)
            'driver' => 'stack',                                                                  // Driver kanal stack
            'channels' => ['single'],                                                             // Kanal log yang digabung dalam stack
            'ignore_exceptions' => false,                                                         // Jangan abaikan exception saat menulis log
        ],

        'single' => [                                                                             // Kanal log satu berkas
            'driver' => 'single',                                                                 // Driver log satu berkas
            'path' => storage_path('logs/laravel.log'),                                           // Lokasi berkas log
            'level' => env('LOG_LEVEL', 'debug'),                                                 // Tingkat keparahan minimum log
        ],

        'daily' => [                                                                              // Kanal log harian
            'driver' => 'daily',                                                                  // Driver log harian
            'path' => storage_path('logs/laravel.log'),                                           // Lokasi berkas log harian
            'level' => env('LOG_LEVEL', 'debug'),                                                 // Tingkat keparahan minimum log
            'days' => 14,                                                                         // Lama penyimpanan berkas log (hari)
        ],

        'slack' => [                                                                              // Kanal log ke Slack
            'driver' => 'slack',                                                                  // Driver log Slack
            'url' => env('LOG_SLACK_WEBHOOK_URL'),                                                // URL webhook Slack
            'username' => 'Laravel Log',                                                          // Nama pengirim pesan Slack
            'emoji' => ':boom:',                                                                  // Emoji pengirim pesan Slack
            'level' => env('LOG_LEVEL', 'critical'),                                              // Tingkat keparahan minimum log
        ],

        'papertrail' => [                                                                         // Kanal log ke Papertrail
            'driver' => 'monolog',                                                                // Driver Monolog kustom
            'level' => env('LOG_LEVEL', 'debug'),                                                 // Tingkat keparahan minimum log
            'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),                  // Kelas handler yang digunakan
            'handler_with' => [                                                                   // Parameter untuk handler
                'host' => env('PAPERTRAIL_URL'),                                                  // Host server Papertrail
                'port' => env('PAPERTRAIL_PORT'),                                                 // Port server Papertrail
                'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),  // String koneksi TLS Papertrail
            ],
        ],

        'stderr' => [                                                                             // Kanal log ke stderr
            'driver' => 'monolog',                                                                // Driver Monolog kustom
            'level' => env('LOG_LEVEL', 'debug'),                                                 // Tingkat keparahan minimum log
            'handler' => StreamHandler::class,                                                    // Kelas handler stream
            'formatter' => env('LOG_STDERR_FORMATTER'),                                           // Kelas formatter log (opsional)
            'with' => [                                                                           // Opsi tambahan handler
                'stream' => 'php://stderr',                                                       // Aliran output stderr
            ],
        ],

        'syslog' => [                                                                             // Kanal log ke syslog sistem
            'driver' => 'syslog',                                                                 // Driver log syslog
            'level' => env('LOG_LEVEL', 'debug'),                                                 // Tingkat keparahan minimum log
        ],

        'errorlog' => [                                                                           // Kanal log ke error log PHP
            'driver' => 'errorlog',                                                               // Driver log errorlog
            'level' => env('LOG_LEVEL', 'debug'),                                                 // Tingkat keparahan minimum log
        ],

        'null' => [                                                                               // Kanal log tanpa output
            'driver' => 'monolog',                                                                // Driver Monolog kustom
            'handler' => NullHandler::class,                                                      // Handler yang membuang semua pesan
        ],

        'emergency' => [                                                                          // Kanal log darurat
            'path' => storage_path('logs/laravel.log'),                                           // Lokasi berkas log darurat
        ],
    ],

];
