<?php
// Fungsi file: Menangani proses login, registrasi akun baru, konfirmasi logout, dan keluar sesi pengguna.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use App\Models\User;                  // Mengimpor model User
use Illuminate\Http\Request;          // Mengimpor kelas Request HTTP
use Illuminate\Support\Facades\Auth;  // Mengimpor facade autentikasi Laravel

class AuthController extends Controller  // Mendefinisikan controller autentikasi pengguna
{
    private const MAX_FAILS = 5;       // Batas maksimal percobaan login gagal sebelum dikunci sementara
    private const LOCK_SECONDS = 300;  // Durasi penguncian sementara dalam detik (5 menit)

    public function showLogin(Request $request)  // Menampilkan halaman formulir masuk
    {
        return view('auth.login', [             // Merender view login
            'title' => 'Masuk',                 // Judul halaman
            'info' => $request->query('info'),  // Parameter info opsional (misal ajakan login untuk favorit)
            'error' => '',                      // Pesan error awal kosong
        ]);
    }

    public function login(Request $request)  // Memproses autentikasi login pengguna
    {
        $fails = (int) $request->session()->get('auth_fails', 0);      // Mengambil jumlah gagal login dari session
        $failTime = (int) $request->session()->get('auth_fail_t', 0);  // Mengambil waktu gagal login terakhir

        if ($fails >= self::MAX_FAILS && (time() - $failTime) < self::LOCK_SECONDS) {  // Mengecek apakah sesi sedang dalam masa penguncian
            return view('auth.login', [                                                // Menampilkan kembali halaman login dengan pesan batas percobaan
                'title' => 'Masuk',                                                    // Judul halaman
                'info' => $request->query('info'),                                     // Parameter info
                'error' => 'Terlalu banyak percobaan. Coba lagi 5 menit lagi.',        // Pesan error penguncian
            ]);
        }

        $email = strtolower(trim((string) $request->input('email', '')));  // Menormalisasi input email menjadi huruf kecil
        $password = (string) $request->input('password', '');              // Mengambil input password

        $user = User::where('email', $email)->first();                                       // Mencari akun aktif berdasarkan email
        if ($user && $user->hasPassword() && password_verify($password, $user->password)) {  // Memverifikasi keberadaan akun dan kecocokan hash password
            Auth::login($user);                                                              // Melakukan login ke sesi Laravel
            $request->session()->regenerate();                                               // Meregenerasi ID session untuk mencegah session fixation
            $request->session()->forget(['auth_fails', 'auth_fail_t']);                      // Menghapus penghitung kegagalan login

            $flash = ['Berhasil masuk. Selamat datang, ' . $user->name . '!', 'ok'];  // Menyiapkan pesan selamat datang
            if ($user->isAdmin()) {                                                   // Jika pengguna adalah admin
                return redirect()->route('admin.dashboard')->with('flash', $flash);   // Arahkan ke dashboard admin
            }
            return redirect()->intended(route('home'))->with('flash', $flash);  // Arahkan ke halaman tujuan sebelumnya atau Home
        }

        $request->session()->put('auth_fails', $fails + 1);  // Menambah hitungan gagal login pada session
        $request->session()->put('auth_fail_t', time());     // Mencatat waktu gagal login terbaru

        return view('auth.login', [                   // Menampilkan kembali halaman login dengan pesan gagal
            'title' => 'Masuk',                       // Judul halaman
            'info' => $request->query('info'),        // Parameter info
            'error' => 'Email atau password salah.',  // Pesan error kredensial
        ]);
    }

    public function showRegister()  // Menampilkan halaman formulir pendaftaran akun baru
    {
        return view('auth.register', [  // Merender view register
            'title' => 'Daftar',        // Judul halaman
            'errorsList' => [],         // Daftar error awal kosong
        ]);
    }

    public function register(Request $request)  // Memproses pendaftaran akun pengguna baru
    {
        $name = trim((string) $request->input('name', ''));                // Membersihkan spasi pada input nama
        $email = strtolower(trim((string) $request->input('email', '')));  // Menormalisasi input email
        $password = (string) $request->input('password', '');              // Mengambil input password
        $confirm = (string) $request->input('confirm', '');                // Mengambil input konfirmasi password

        $errors = [];                         // Menampung pesan error validasi
        if ($name === '') {                   // Memastikan nama tidak kosong
            $errors[] = 'Nama wajib diisi.';  // Menambah pesan error nama
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {  // Memvalidasi format email
            $errors[] = 'Email tidak valid.';              // Menambah pesan error email
        }
        if (strlen($password) < 8) {                     // Memastikan panjang password minimal 8 karakter
            $errors[] = 'Password minimal 8 karakter.';  // Menambah pesan error panjang password
        }
        if ($password !== $confirm) {                        // Memastikan konfirmasi password cocok
            $errors[] = 'Konfirmasi password tidak cocok.';  // Menambah pesan error konfirmasi
        }
        if (!$errors && User::withTrashed()->where('email', $email)->exists()) {  // Mengecek keunikan email termasuk akun terhapus
            $errors[] = 'Email sudah terdaftar.';                                 // Menambah pesan error duplikasi email
        }

        if (!$errors) {                                                    // Jika seluruh validasi lolos
            User::create([                                                 // Membuat baris pengguna baru di database
                'name' => $name,                                           // Nama lengkap
                'email' => $email,                                         // Alamat email
                'password' => password_hash($password, PASSWORD_DEFAULT),  // Hash password aman
                'role' => 'user',                                          // Role standar pengguna biasa
            ]);

            return redirect()     // Mengalihkan ke halaman login
                ->route('login')  // Rute halaman masuk
                ->with('flash', ['Akun berhasil dibuat. Silakan masuk dengan email dan password yang baru kamu daftarkan.', 'ok']);  // Dengan pesan sukses
        }

        return view('auth.register', [  // Jika ada error, tampilkan kembali form daftar
            'title' => 'Daftar',        // Judul halaman
            'errorsList' => $errors,    // Daftar error validasi
        ]);
    }

    public function showLogout(Request $request)  // Menampilkan halaman konfirmasi keluar (fallback non-JS)
    {
        if (!$request->user()) {               // Jika belum login
            return redirect()->route('home');  // Alihkan ke beranda
        }

        return view('auth.logout', ['title' => 'Keluar']);  // Merender view konfirmasi keluar
    }

    public function logout(Request $request)  // Memproses keluar dari sesi akun
    {
        Auth::logout();                          // Menghapus status autentikasi pengguna
        $request->session()->invalidate();       // Menghapus data session saat ini
        $request->session()->regenerateToken();  // Meregenerasi token CSRF baru

        return redirect()->route('home');  // Mengalihkan kembali ke beranda
    }
}
