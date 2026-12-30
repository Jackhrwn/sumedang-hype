<?php
// Fungsi file: Middleware untuk membatasi akses route panel admin hanya bagi pengguna ber-role admin.

namespace App\Http\Middleware;  // Menentukan namespace middleware aplikasi

use Closure;                                    // Mengimpor tipe fungsi penutup (Closure)
use Illuminate\Http\Request;                    // Mengimpor kelas Request HTTP
use Symfony\Component\HttpFoundation\Response;  // Mengimpor kelas Response HTTP

class EnsureAdmin  // Mendefinisikan middleware EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response  // Menangani pemeriksaan otorisasi admin sebelum masuk controller
    {
        if (!$request->user()) {                       // Jika pengunjung belum login
            return redirect()->guest(route('login'));  // Arahkan ke halaman masuk
        }

        if (!$request->user()->isAdmin()) {                 // Jika pengguna bukan admin
            abort(403, '403 - Halaman ini khusus admin.');  // Tolak akses dengan status HTTP 403
        }

        return $next($request);  // Lanjutkan permintaan ke middleware atau controller berikutnya
    }
}
