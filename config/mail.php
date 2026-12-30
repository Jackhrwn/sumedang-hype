<?php
// Fungsi file: Konfigurasi pengiriman email aplikasi (SMTP Gmail, log, dan alamat pengirim default).

return [                                                                       // Mengembalikan konfigurasi email

    'default' => env('MAIL_MAILER', 'smtp'),                                   // Mailer default yang dipakai

    'mailers' => [                                                             // Daftar konfigurasi mailer
        'smtp' => [                                                            // Mailer SMTP
            'transport' => 'smtp',                                             // Transport pengiriman SMTP
            'host' => env('MAIL_HOST', 'smtp.mailgun.org'),                    // Host server SMTP
            'port' => env('MAIL_PORT', 587),                                   // Port server SMTP
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),                     // Enkripsi koneksi SMTP
            'username' => env('MAIL_USERNAME'),                                // Nama pengguna SMTP
            'password' => env('MAIL_PASSWORD'),                                // Kata sandi SMTP
            'timeout' => null,                                                 // Batas waktu koneksi SMTP (detik)
            'local_domain' => env('MAIL_EHLO_DOMAIN'),                         // Domain lokal untuk EHLO
        ],

        'ses' => [                                                             // Mailer Amazon SES
            'transport' => 'ses',                                              // Transport pengiriman SES
        ],

        'mailgun' => [                                                         // Mailer Mailgun
            'transport' => 'mailgun',                                          // Transport pengiriman Mailgun
        ],

        'postmark' => [                                                        // Mailer Postmark
            'transport' => 'postmark',                                         // Transport pengiriman Postmark
        ],

        'sendmail' => [                                                        // Mailer Sendmail
            'transport' => 'sendmail',                                         // Transport pengiriman Sendmail
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),  // Perintah Sendmail yang dijalankan
        ],

        'log' => [                                                             // Mailer yang menulis email ke log
            'transport' => 'log',                                              // Transport penulisan ke log
            'channel' => env('MAIL_LOG_CHANNEL'),                              // Kanal log untuk email
        ],

        'array' => [                                                           // Mailer yang menyimpan email di memori (pengujian)
            'transport' => 'array',                                            // Transport array
        ],

        'failover' => [                                                        // Mailer failover
            'transport' => 'failover',                                         // Transport failover
            'mailers' => [                                                     // Daftar mailer cadangan berurutan
                'smtp',                                                        // Mailer utama SMTP
                'log',                                                         // Mailer cadangan berupa log
            ],
        ],
    ],

    'from' => [                                                                // Alamat pengirim default
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),            // Alamat email pengirim
        'name' => env('MAIL_FROM_NAME', 'Example'),                            // Nama pengirim
    ],

    'markdown' => [                                                            // Pengaturan template email Markdown
        'theme' => 'default',                                                  // Tema tampilan email Markdown

        'paths' => [                                                           // Lokasi kustom template email Markdown
            resource_path('views/vendor/mail'),                                // Folder view vendor untuk template email
        ],
    ],

];
