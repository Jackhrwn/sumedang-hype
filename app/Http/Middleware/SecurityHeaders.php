<?php
// Fungsi file: Middleware untuk menambahkan header keamanan HTTP standar pada setiap respons halaman web.

namespace App\Http\Middleware;  // Menentukan namespace middleware aplikasi

use Closure;                                    // Mengimpor tipe fungsi penutup (Closure)
use Illuminate\Http\Request;                    // Mengimpor kelas Request HTTP
use Symfony\Component\HttpFoundation\Response;  // Mengimpor kelas Response HTTP

class SecurityHeaders  // Mendefinisikan middleware SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response  // Menyisipkan header keamanan setelah respons diproses
    {
        $response = $next($request);  // Menjalankan request terlebih dahulu untuk mendapatkan respons

        $response->headers->set('X-Content-Type-Options', 'nosniff');                   // Mencegah browser menebak tipe MIME secara paksa
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');                       // Mencegah penyematan halaman dalam iframe situs lain (anti-clickjacking)
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');  // Membatasi informasi referrer saat berpindah ke origin lain

        return $response;  // Mengembalikan respons yang sudah dilengkapi header keamanan
    }
}
