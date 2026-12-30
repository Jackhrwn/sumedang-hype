<?php
// Fungsi file: Membuat instance container aplikasi Laravel dan mengikat kontrak Kernel HTTP, Konsol, serta Exception Handler.

$app = new Illuminate\Foundation\Application(   // Membuat instance utama aplikasi Laravel
    $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__)  // Menentukan direktori root proyek
);

$app->singleton(                              // Mendaftarkan singleton untuk Kernel HTTP
    Illuminate\Contracts\Http\Kernel::class,  // Antarmuka Kernel HTTP
    App\Http\Kernel::class                    // Implementasi Kernel HTTP aplikasi
);

$app->singleton(                                 // Mendaftarkan singleton untuk Kernel Konsol
    Illuminate\Contracts\Console\Kernel::class,  // Antarmuka Kernel Konsol
    App\Console\Kernel::class                    // Implementasi Kernel Konsol aplikasi
);

$app->singleton(                                         // Mendaftarkan singleton untuk Penangan Exception
    Illuminate\Contracts\Debug\ExceptionHandler::class,  // Antarmuka Exception Handler
    App\Exceptions\Handler::class                        // Implementasi Exception Handler aplikasi
);

return $app;  // Mengembalikan instance aplikasi ke pemanggil (public/index.php atau artisan)
