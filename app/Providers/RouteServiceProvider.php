<?php
// Fungsi file: Service provider untuk memuat daftar rute web aplikasi dan menentukan URL tujuan default setelah login.

namespace App\Providers;  // Menentukan namespace provider aplikasi

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;  // Mengimpor RouteServiceProvider dasar Laravel
use Illuminate\Support\Facades\Route;                                                 // Mengimpor facade Route

class RouteServiceProvider extends ServiceProvider  // Mendefinisikan RouteServiceProvider aplikasi
{
    public const HOME = '/';  // Rute tujuan default setelah login atau jika pengguna terautentikasi mengakses halaman guest

    public function boot(): void  // Mendaftarkan berkas rute aplikasi saat boot
    {
        $this->routes(function () {                    // Mendaftarkan grup rute
            Route::middleware('web')                   // Menggunakan grup middleware web (session, CSRF, cookie, security headers)
                ->group(base_path('routes/web.php'));  // Memuat seluruh rute dari routes/web.php
        });
    }
}
