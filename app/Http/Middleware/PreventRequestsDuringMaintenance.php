<?php
// Fungsi file: Middleware untuk memblokir akses saat aplikasi berada dalam mode pemeliharaan (artisan down) kecuali URL di $except.

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;  // Mengimpor middleware mode pemeliharaan dasar

class PreventRequestsDuringMaintenance extends Middleware  // Mendefinisikan middleware PreventRequestsDuringMaintenance aplikasi
{
    protected $except = [  // Daftar URI yang tetap bisa diakses saat maintenance
        //
    ];
}
