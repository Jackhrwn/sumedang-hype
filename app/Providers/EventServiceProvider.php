<?php
// Fungsi file: Service provider untuk mendaftarkan listener event internal Laravel.

namespace App\Providers;  // Menentukan namespace provider aplikasi

use Illuminate\Auth\Events\Registered;                                                // Mengimpor event saat pengguna baru mendaftar
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;                      // Mengimpor listener pengirim email verifikasi
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;  // Mengimpor EventServiceProvider dasar
use Illuminate\Support\Facades\Event;                                                 // Mengimpor facade Event

class EventServiceProvider extends ServiceProvider  // Mendefinisikan EventServiceProvider aplikasi
{
    protected $listen = [                              // Peta pemetaan event ke listener yang menanganinya
        Registered::class => [                         // Saat event Registered dipicu
            SendEmailVerificationNotification::class,  // Jalankan notifikasi verifikasi email bawaan
        ],
    ];

    public function boot(): void  // Menjalankan inisialisasi event kustom saat boot
    {
        //
    }

    public function shouldDiscoverEvents(): bool  // Menentukan apakah listener ditemukan secara otomatis
    {
        return false;  // Dinonaktifkan agar memakai pemetaan eksplisit di $listen
    }
}
