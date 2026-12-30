<?php
// Fungsi file: Konfigurasi utama aplikasi (nama, environment, debug, URL, zona waktu Asia/Jakarta, bahasa id, dan service provider).

use Illuminate\Support\Facades\Facade;                                         // Mengimpor facade Facade untuk alias bawaan

return [                                                                       // Mengembalikan konfigurasi utama aplikasi

    'name' => env('APP_NAME', 'Laravel'),                                      // Nama aplikasi yang diambil dari environment

    'env' => env('APP_ENV', 'production'),                                     // Lingkungan berjalan aplikasi (local, production, dsb.)

    'debug' => (bool) env('APP_DEBUG', false),                                 // Mode debug untuk menampilkan detail error

    'url' => env('APP_URL', 'http://localhost'),                               // URL dasar aplikasi

    'asset_url' => env('ASSET_URL', '/'),                                      // URL dasar untuk aset statis (CSS, JS, gambar)

    'timezone' => 'Asia/Jakarta',                                              // Zona waktu aplikasi (WIB)

    'locale' => 'id',                                                          // Bahasa utama aplikasi (Indonesia)

    'fallback_locale' => 'en',                                                 // Bahasa cadangan bila terjemahan Indonesia tidak tersedia

    'faker_locale' => 'en_US',                                                 // Bahasa data palsu untuk Faker saat pengujian/seeding

    'key' => env('APP_KEY'),                                                   // Kunci enkripsi aplikasi dari environment

    'cipher' => 'AES-256-CBC',                                                 // Algoritma cipher untuk enkripsi data aplikasi

    'maintenance' => [                                                         // Konfigurasi mode pemeliharaan aplikasi
        'driver' => 'file',                                                    // Driver penyimpanan status pemeliharaan
    ],

    'providers' => [                                                           // Daftar service provider yang dimuat otomatis

        Illuminate\Auth\AuthServiceProvider::class,                            // Provider layanan autentikasi Laravel
        Illuminate\Broadcasting\BroadcastServiceProvider::class,               // Provider layanan broadcasting Laravel
        Illuminate\Bus\BusServiceProvider::class,                              // Provider layanan bus perintah Laravel
        Illuminate\Cache\CacheServiceProvider::class,                          // Provider layanan cache Laravel
        Illuminate\Foundation\Providers\ConsoleSupportServiceProvider::class,  // Provider dukungan perintah console Laravel
        Illuminate\Cookie\CookieServiceProvider::class,                        // Provider layanan cookie Laravel
        Illuminate\Database\DatabaseServiceProvider::class,                    // Provider layanan database Laravel
        Illuminate\Encryption\EncryptionServiceProvider::class,                // Provider layanan enkripsi Laravel
        Illuminate\Filesystem\FilesystemServiceProvider::class,                // Provider layanan sistem berkas Laravel
        Illuminate\Foundation\Providers\FoundationServiceProvider::class,      // Provider layanan inti framework Laravel
        Illuminate\Hashing\HashServiceProvider::class,                         // Provider layanan hashing password Laravel
        Illuminate\Mail\MailServiceProvider::class,                            // Provider layanan pengiriman email Laravel
        Illuminate\Notifications\NotificationServiceProvider::class,           // Provider layanan notifikasi Laravel
        Illuminate\Pagination\PaginationServiceProvider::class,                // Provider layanan paginasi Laravel
        Illuminate\Pipeline\PipelineServiceProvider::class,                    // Provider layanan pipeline request Laravel
        Illuminate\Queue\QueueServiceProvider::class,                          // Provider layanan antrean pekerjaan Laravel
        Illuminate\Redis\RedisServiceProvider::class,                          // Provider layanan Redis Laravel
        Illuminate\Auth\Passwords\PasswordResetServiceProvider::class,         // Provider layanan reset password Laravel
        Illuminate\Session\SessionServiceProvider::class,                      // Provider layanan sesi Laravel
        Illuminate\Translation\TranslationServiceProvider::class,              // Provider layanan terjemahan Laravel
        Illuminate\Validation\ValidationServiceProvider::class,                // Provider layanan validasi input Laravel
        Illuminate\View\ViewServiceProvider::class,                            // Provider layanan view Blade Laravel

        App\Providers\AppServiceProvider::class,                               // Provider utama aplikasi SUMEDANG HYPE
        App\Providers\AuthServiceProvider::class,                              // Provider layanan autentikasi aplikasi
        App\Providers\EventServiceProvider::class,                             // Provider layanan event aplikasi
        App\Providers\RouteServiceProvider::class,                             // Provider layanan rute aplikasi

    ],

    'aliases' => Facade::defaultAliases()->merge([                             // Daftar alias facade yang tersedia secara global
    ])->toArray(),                                                             // Gabungkan alias bawaan Laravel dengan alias tambahan

];
