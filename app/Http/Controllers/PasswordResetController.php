<?php
// Fungsi file: Menangani fitur lupa password, pengiriman email tautan reset, dan pembaruan password baru.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use App\Mail\PasswordResetMail;       // Mengimpor Mailable email reset password
use App\Models\PasswordReset;         // Mengimpor model token reset password
use App\Models\User;                  // Mengimpor model User
use Illuminate\Http\Request;          // Mengimpor kelas Request HTTP
use Illuminate\Support\Facades\DB;    // Mengimpor facade DB untuk transaksi
use Illuminate\Support\Facades\Mail;  // Mengimpor facade Mail untuk pengiriman email

class PasswordResetController extends Controller  // Mendefinisikan controller reset password
{
    private const VALID_MINUTES = 60;       // Masa berlaku token reset password dalam menit
    private const MAX_PER_USER_HOURLY = 3;  // Batas permintaan reset per akun dalam 1 jam
    private const MAX_PER_SESSION = 5;      // Batas permintaan reset per sesi browser dalam 15 menit

    public function showForgot()  // Menampilkan formulir permintaan lupa password
    {
        return view('auth.forgot', [                 // Merender view lupa password
            'title' => 'Lupa Password',              // Judul halaman
            'sent' => false,                         // Status belum mengirim email
            'error' => '',                           // Pesan error awal kosong
            'mailDriver' => config('mail.default'),  // Driver email aktif saat ini
        ]);
    }

    public function sendResetLink(Request $request)  // Memproses permintaan dan mengirim email tautan reset password
    {
        $email = strtolower(trim((string) $request->input('email', '')));  // Menormalisasi input email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {                  // Memvalidasi format alamat email
            return view('auth.forgot', [                                   // Jika tidak valid, tampilkan kembali form dengan error
                'title' => 'Lupa Password',                                // Judul halaman
                'sent' => false,                                           // Status gagal kirim
                'error' => 'Masukkan alamat email yang valid.',            // Pesan error format email
                'mailDriver' => config('mail.default'),                    // Driver email aktif
            ]);
        }

        $now = time();                                          // Mengambil timestamp saat ini
        $log = array_values(array_filter(                       // Menyaring riwayat permintaan pada session agar hanya 15 menit terakhir
            (array) $request->session()->get('reset_req', []),  // Mengambil daftar timestamp permintaan dari session
            fn ($t) => ($now - (int) $t) < 900                  // Mempertahankan entri di bawah 900 detik (15 menit)
        ));
        if (count($log) >= self::MAX_PER_SESSION) {                                      // Mengecek apakah sesi melebihi batas permintaan
            return view('auth.forgot', [                                                 // Tampilkan pesan pembatasan
                'title' => 'Lupa Password',                                              // Judul halaman
                'sent' => false,                                                         // Status belum terkirim
                'error' => 'Terlalu banyak permintaan. Coba lagi beberapa menit lagi.',  // Pesan rate limit
                'mailDriver' => config('mail.default'),                                  // Driver email aktif
            ]);
        }
        $log[] = $now;                                // Menambahkan timestamp permintaan saat ini
        $request->session()->put('reset_req', $log);  // Menyimpan ulang log ke session

        $user = User::where('email', $email)->first();                 // Mencari pengguna terdaftar berdasarkan email
        if ($user) {                                                   // Jika pengguna ditemukan
            $recentCount = PasswordReset::where('user_id', $user->id)  // Menghitung token yang dibuat untuk pengguna ini
                ->where('created_at', '>', now()->subMinutes(60))      // Dalam 60 menit terakhir
                ->count();                                             // Mengambil total token

            if ($recentCount < self::MAX_PER_USER_HOURLY) {                  // Jika belum melewati batas per jam
                $token = bin2hex(random_bytes(32));                          // Membuat token acak 64 karakter heksadesimal
                PasswordReset::create([                                      // Menyimpan hash token ke tabel password_resets
                    'user_id' => $user->id,                                  // ID pengguna pemilik token
                    'token_hash' => hash('sha256', $token),                  // Simpan hash SHA-256 agar token asli tidak tersimpan di DB
                    'expires_at' => now()->addMinutes(self::VALID_MINUTES),  // Waktu kedaluwarsa 60 menit dari sekarang
                ]);

                $link = route('password.reset', ['token' => $token]);                                    // Membuat URL tautan reset password
                Mail::to($email)->send(new PasswordResetMail($user->name, $link, self::VALID_MINUTES));  // Mengirim email berisi tautan reset
            }
        }

        PasswordReset::where('expires_at', '<', now()->subDay())->delete();  // Membersihkan token lama yang kedaluwarsa lebih dari 1 hari

        return view('auth.forgot', [                 // Menampilkan halaman konfirmasi pengiriman (selalu generik demi privasi akun)
            'title' => 'Lupa Password',              // Judul halaman
            'sent' => true,                          // Menandai permintaan telah diproses
            'error' => '',                           // Tidak ada error
            'mailDriver' => config('mail.default'),  // Driver email aktif
        ]);
    }

    public function showReset(Request $request)  // Menampilkan formulir pengaturan ulang password dari tautan email
    {
        $token = (string) $request->query('token', '');  // Mengambil parameter token dari URL
        $valid = $this->findUsable($token) !== null;     // Mengecek apakah token valid dan belum kedaluwarsa

        return view('auth.reset', [            // Merender view atur ulang password
            'title' => 'Atur Ulang Password',  // Judul halaman
            'token' => $token,                 // Token reset untuk input tersembunyi form
            'valid' => $valid,                 // Status keabsahan token
            'errorsList' => [],                // Daftar error awal kosong
        ]);
    }

    public function reset(Request $request)  // Memproses penyimpanan password baru berdasarkan token
    {
        $token = (string) $request->input('token', '');        // Mengambil token dari form POST
        $password = (string) $request->input('password', '');  // Mengambil password baru
        $confirm = (string) $request->input('confirm', '');    // Mengambil konfirmasi password baru

        $row = $this->findUsable($token);                                                                         // Mencari baris token yang masih aktif
        if (!$row) {                                                                                              // Jika token tidak valid atau kedaluwarsa
            return view('auth.reset', [                                                                           // Tampilkan pesan token tidak berlaku
                'title' => 'Atur Ulang Password',                                                                 // Judul halaman
                'token' => $token,                                                                                // Token input
                'valid' => false,                                                                                 // Menandai token tidak valid
                'errorsList' => ['Tautan reset tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.'],  // Pesan error
            ]);
        }

        $errors = [];                                    // Menampung daftar error validasi password
        if (strlen($password) < 8) {                     // Memastikan panjang minimal 8 karakter
            $errors[] = 'Password minimal 8 karakter.';  // Pesan error panjang password
        }
        if ($password !== $confirm) {                        // Memastikan konfirmasi cocok
            $errors[] = 'Konfirmasi password tidak cocok.';  // Pesan error konfirmasi
        }

        if ($errors) {                             // Jika ada error validasi input
            return view('auth.reset', [            // Tampilkan kembali form reset
                'title' => 'Atur Ulang Password',  // Judul halaman
                'token' => $token,                 // Token input
                'valid' => true,                   // Token masih valid untuk dicoba ulang
                'errorsList' => $errors,           // Daftar error validasi
            ]);
        }

        $done = false;                                               // Penanda apakah pembaruan berhasil dilakukan
        DB::transaction(function () use ($row, $password, &$done) {  // Menjalankan pembaruan secara atomik dalam transaksi DB
            $affected = PasswordReset::where('id', $row->id)         // Mengunci pemakaian token secara atomik
                ->whereNull('used_at')                               // Memastikan belum pernah dipakai
                ->where('expires_at', '>', now())                    // Memastikan belum kedaluwarsa
                ->update(['used_at' => now()]);                      // Menandai token sudah terpakai

            if ($affected !== 1) {  // Jika token ternyata sudah terpakai oleh request lain
                return;             // Batalkan pembaruan password
            }

            User::where('id', $row->user_id)->update([                     // Memperbarui password pengguna di tabel users
                'password' => password_hash($password, PASSWORD_DEFAULT),  // Hash password baru
            ]);

            PasswordReset::where('user_id', $row->user_id)  // Menonaktifkan semua token lain milik pengguna yang sama
                ->whereNull('used_at')                      // Yang belum terpakai
                ->update(['used_at' => now()]);             // Tandai terpakai

            $done = true;  // Menandai proses sukses
        });

        if ($done) {                                                                                           // Jika password berhasil diperbarui
            return redirect()                                                                                  // Alihkan ke halaman login
                ->route('login')                                                                               // Rute halaman masuk
                ->with('flash', ['Password berhasil diperbarui. Silakan masuk dengan password baru.', 'ok']);  // Pesan sukses
        }

        return view('auth.reset', [                                                        // Jika token sudah terpakai saat transaksi
            'title' => 'Atur Ulang Password',                                              // Judul halaman
            'token' => $token,                                                             // Token input
            'valid' => false,                                                              // Token tidak lagi valid
            'errorsList' => ['Tautan reset sudah digunakan. Silakan minta tautan baru.'],  // Pesan error
        ]);
    }

    private function findUsable(string $token): ?PasswordReset  // Mencari token reset yang formatnya valid, belum dipakai, dan belum kedaluwarsa
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {  // Memastikan token terdiri dari 64 karakter hex
            return null;                                // Kembalikan null jika format salah
        }

        return PasswordReset::where('token_hash', hash('sha256', $token))  // Mencocokkan hash SHA-256 token
            ->whereNull('used_at')                                         // Belum pernah digunakan
            ->where('expires_at', '>', now())                              // Belum melewati waktu kedaluwarsa
            ->first();                                                     // Kembalikan record pertama atau null
    }
}
