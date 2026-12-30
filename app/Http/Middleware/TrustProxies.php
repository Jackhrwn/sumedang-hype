<?php
// Fungsi file: Middleware untuk mempercayai header X-Forwarded-* dari reverse proxy atau load balancer.

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Http\Middleware\TrustProxies as Middleware;  // Mengimpor middleware TrustProxies dasar
use Illuminate\Http\Request;                                // Mengimpor kelas Request HTTP

class TrustProxies extends Middleware  // Mendefinisikan middleware TrustProxies aplikasi
{
    protected $proxies;  // Daftar alamat IP proxy tepercaya

    protected $headers =                      // Kombinasi flag header proxy yang dikenali
        Request::HEADER_X_FORWARDED_FOR |     // Alamat IP asli klien
        Request::HEADER_X_FORWARDED_HOST |    // Host asli permintaan
        Request::HEADER_X_FORWARDED_PORT |    // Port asli permintaan
        Request::HEADER_X_FORWARDED_PROTO |   // Protokol asli (http/https)
        Request::HEADER_X_FORWARDED_AWS_ELB;  // Header proxy AWS ELB
}
