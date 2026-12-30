<?php
// Fungsi file: Konfigurasi penyimpanan dan keamanan sesi pengguna (cookie, lifetime, dan driver).

use Illuminate\Support\Str;                                    // Mengimpor helper Str untuk nama cookie

return [                                                       // Mengembalikan konfigurasi sesi

    'driver' => env('SESSION_DRIVER', 'file'),                 // Driver penyimpanan sesi

    'lifetime' => env('SESSION_LIFETIME', 120),                // Lama sesi aktif (menit)

    'expire_on_close' => false,                                // Akhiri sesi saat browser ditutup

    'encrypt' => false,                                        // Enkripsi data sesi

    'files' => storage_path('framework/sessions'),             // Lokasi penyimpanan file sesi

    'connection' => env('SESSION_CONNECTION'),                 // Koneksi database/Redis untuk sesi

    'table' => 'sessions',                                     // Nama tabel sesi (bila memakai database)

    'store' => env('SESSION_STORE'),                           // Nama store sesi tambahan

    'lottery' => [2, 100],                                     // Peluang pembersihan sesi lama (lottery)

    'cookie' => env(                                           // Nama cookie sesi
        'SESSION_COOKIE',                                      // Nama variabel environment cookie sesi
        Str::slug(env('APP_NAME', 'laravel'), '_').'_session'  // Nama cookie bawaan dari nama aplikasi
    ),

    'path' => '/',                                             // Path cookie sesi

    'domain' => env('SESSION_DOMAIN'),                         // Domain cookie sesi

    'secure' => env('SESSION_SECURE_COOKIE'),                  // Kirim cookie hanya lewat HTTPS

    'http_only' => true,                                       // Cookie tidak dapat diakses JavaScript

    'same_site' => 'lax',                                      // Kebijakan SameSite cookie

];
