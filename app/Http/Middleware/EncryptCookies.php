<?php
// Fungsi file: Middleware untuk mengenkripsi seluruh cookie HTTP kecuali yang dikecualikan di properti $except.

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;  // Mengimpor middleware EncryptCookies dasar

class EncryptCookies extends Middleware  // Mendefinisikan middleware EncryptCookies aplikasi
{
    protected $except = [  // Daftar nama cookie yang tidak ikut dienkripsi
        //
    ];
}
