<?php
// Fungsi file: Middleware untuk memvalidasi daftar nama host HTTP yang diizinkan mengakses aplikasi.

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Http\Middleware\TrustHosts as Middleware;  // Mengimpor middleware TrustHosts dasar

class TrustHosts extends Middleware  // Mendefinisikan middleware TrustHosts aplikasi
{
    public function hosts(): array  // Mengembalikan pola domain yang dipercaya
    {
        return [                                     // Daftar pola host tepercaya
            $this->allSubdomainsOfApplicationUrl(),  // Mengizinkan semua subdomain dari APP_URL
        ];
    }
}
