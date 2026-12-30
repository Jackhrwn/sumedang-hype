<?php
// Fungsi file: Service provider untuk mendaftarkan kebijakan otorisasi (policy/gate) antara model dan pengguna.

namespace App\Providers;  // Menentukan namespace provider aplikasi

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;  // Mengimpor AuthServiceProvider dasar Laravel

class AuthServiceProvider extends ServiceProvider  // Mendefinisikan AuthServiceProvider aplikasi
{
    protected $policies = [  // Daftar pemetaan model ke kelas policy otorisasi
        //
    ];

    public function boot(): void  // Mendaftarkan seluruh policy dan gate otorisasi saat aplikasi boot
    {
        $this->registerPolicies();  // Memuat pemetaan policy yang terdaftar di $policies
    }
}
