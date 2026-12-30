<?php
// Fungsi file: Middleware autentikasi untuk mengarahkan pengguna yang belum login ke halaman login.

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Auth\Middleware\Authenticate as Middleware;  // Mengimpor middleware Authenticate dasar
use Illuminate\Http\Request;                                // Mengimpor kelas Request HTTP

class Authenticate extends Middleware  // Mendefinisikan middleware Authenticate aplikasi
{
    protected function redirectTo(Request $request): ?string  // Menentukan URL tujuan redirect saat pengguna belum login
    {
        return $request->expectsJson() ? null : route('login');  // Kembalikan null untuk API JSON atau rute login untuk web
    }
}
