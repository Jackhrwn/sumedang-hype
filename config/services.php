<?php
// Fungsi file: Konfigurasi kredensial layanan pihak ketiga (Mailgun, Postmark, dan AWS SES).

return [                                                           // Mengembalikan konfigurasi layanan pihak ketiga

    'mailgun' => [                                                 // Kredensial layanan Mailgun
        'domain' => env('MAILGUN_DOMAIN'),                         // Domain Mailgun
        'secret' => env('MAILGUN_SECRET'),                         // Kunci rahasia Mailgun
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),  // Endpoint API Mailgun
        'scheme' => 'https',                                       // Skema koneksi Mailgun
    ],

    'postmark' => [                                                // Kredensial layanan Postmark
        'token' => env('POSTMARK_TOKEN'),                          // Token API Postmark
    ],

    'ses' => [                                                     // Kredensial layanan Amazon SES
        'key' => env('AWS_ACCESS_KEY_ID'),                         // Kunci akses AWS
        'secret' => env('AWS_SECRET_ACCESS_KEY'),                  // Rahasia akses AWS
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),        // Wilayah AWS untuk SES
    ],

];
