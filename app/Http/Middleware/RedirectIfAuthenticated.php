<?php
// Fungsi file: Middleware untuk mengarahkan pengguna yang sudah login agar tidak membuka halaman tamu seperti login/register.

namespace App\Http\Middleware;  // Menentukan namespace middleware

use App\Providers\RouteServiceProvider;         // Mengimpor RouteServiceProvider untuk konstanta HOME
use Closure;                                    // Mengimpor tipe Closure
use Illuminate\Http\Request;                    // Mengimpor kelas Request HTTP
use Illuminate\Support\Facades\Auth;            // Mengimpor facade Auth
use Symfony\Component\HttpFoundation\Response;  // Mengimpor kelas Response HTTP

class RedirectIfAuthenticated  // Mendefinisikan middleware guest
{
    public function handle(Request $request, Closure $next, string ...$guards): Response  // Memeriksa status login sebelum melanjutkan request
    {
        $guards = empty($guards) ? [null] : $guards;  // Gunakan guard default jika tidak ditentukan

        foreach ($guards as $guard) {                         // Periksa setiap guard autentikasi
            if (Auth::guard($guard)->check()) {               // Jika pengguna sudah terautentikasi
                return redirect(RouteServiceProvider::HOME);  // Arahkan ke halaman utama (HOME)
            }
        }

        return $next($request);  // Lanjutkan permintaan jika belum login
    }
}
