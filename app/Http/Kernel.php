<?php
// Fungsi file: Kernel HTTP yang mengatur urutan middleware global, grup middleware web/api, dan alias middleware rute.

namespace App\Http;  // Menentukan namespace HTTP aplikasi

use Illuminate\Foundation\Http\Kernel as HttpKernel;  // Mengimpor HttpKernel dasar Laravel

class Kernel extends HttpKernel  // Mendefinisikan Kernel HTTP aplikasi
{
    protected $middleware = [  // Daftar middleware global yang berjalan pada setiap permintaan HTTP
        // \App\Http\Middleware\TrustHosts::class, // Pembatasan host tepercaya (opsional)
        \App\Http\Middleware\TrustProxies::class,                                 // Membaca header proxy tepercaya
        \Illuminate\Http\Middleware\HandleCors::class,                            // Menangani header CORS
        \App\Http\Middleware\PreventRequestsDuringMaintenance::class,             // Memblokir akses saat mode pemeliharaan aktif
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,           // Memvalidasi batas ukuran payload POST
        \App\Http\Middleware\TrimStrings::class,                                  // Menghapus spasi berlebih di awal/akhir input string
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,  // Mengubah string kosong menjadi null
    ];

    protected $middlewareGroups = [                                           // Pengelompokan middleware berdasarkan jenis rute
        'web' => [                                                            // Grup middleware untuk seluruh rute halaman web
            \App\Http\Middleware\EncryptCookies::class,                       // Mengenkripsi dan mendekripsi cookie
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,  // Menambahkan cookie antrean ke respons
            \Illuminate\Session\Middleware\StartSession::class,               // Memulai sesi pengguna
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,        // Membagikan error validasi ke Blade view
            \App\Http\Middleware\VerifyCsrfToken::class,                      // Memverifikasi token CSRF pada request POST
            \Illuminate\Routing\Middleware\SubstituteBindings::class,         // Mengikat parameter rute ke model
            \App\Http\Middleware\SecurityHeaders::class,                      // Menyisipkan header keamanan HTTP
        ],

        'api' => [  // Grup middleware untuk rute API
            // \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class, // Sesi stateful Sanctum
            \Illuminate\Routing\Middleware\ThrottleRequests::class.':api',  // Pembatasan frekuensi request API
            \Illuminate\Routing\Middleware\SubstituteBindings::class,       // Pengikatan parameter rute API
        ],
    ];

    protected $middlewareAliases = [                                                   // Alias singkat middleware untuk dipasang pada rute
        'admin' => \App\Http\Middleware\EnsureAdmin::class,                            // Alias middleware khusus admin
        'auth' => \App\Http\Middleware\Authenticate::class,                            // Alias middleware wajib login
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,  // Alias autentikasi HTTP Basic
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,   // Alias validasi sesi login aktif
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,         // Alias pengatur header cache HTTP
        'can' => \Illuminate\Auth\Middleware\Authorize::class,                         // Alias otorisasi policy/gate
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,                // Alias khusus pengunjung belum login
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,      // Alias konfirmasi ulang password
        'signed' => \App\Http\Middleware\ValidateSignature::class,                     // Alias verifikasi tanda tangan URL
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,          // Alias pembatas laju permintaan
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,        // Alias wajib verifikasi email
    ];
}
