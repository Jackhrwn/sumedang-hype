<?php
// Fungsi file: Middleware untuk melindungi seluruh form POST/PUT/DELETE dari serangan Cross-Site Request Forgery (CSRF).

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;  // Mengimpor middleware VerifyCsrfToken dasar

class VerifyCsrfToken extends Middleware  // Mendefinisikan middleware VerifyCsrfToken aplikasi
{
    protected $except = [  // Daftar URI yang dikecualikan dari pemeriksaan token CSRF
        //
    ];
}
