<?php
// Fungsi file: Penangan exception global aplikasi untuk pencatatan log error dan daftar input sensitif yang tidak disimpan ke session.

namespace App\Exceptions;  // Menentukan namespace exception aplikasi

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;  // Mengimpor handler exception dasar Laravel
use Throwable;                                                     // Mengimpor antarmuka Throwable PHP

class Handler extends ExceptionHandler  // Mendefinisikan Handler exception aplikasi
{
    protected $levels = [];  // Peta level log khusus untuk jenis exception tertentu

    protected $dontReport = [];  // Daftar jenis exception yang tidak perlu dicatat ke log
    

    protected $dontFlash = [      // Daftar nama input sensitif yang tidak pernah disimpan ke session old()
        'current_password',       // Password saat ini
        'password',               // Password baru atau login
        'password_confirmation',  // Konfirmasi password
    ];

    public function register(): void  // Mendaftarkan callback pelaporan atau rendering exception
    {
        $this->reportable(function (Throwable $e) {  // Callback saat exception dilaporkan
            //
        });
    }
}
