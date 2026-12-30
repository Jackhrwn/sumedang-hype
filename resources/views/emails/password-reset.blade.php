{{-- Fungsi file: Template email teks biasa (plain-text) berisi tautan atur ulang password pengguna. --}}
Halo {{ $userName }}, {{-- Sapaan nama pengguna --}}

Kami menerima permintaan untuk mengatur ulang password akun SUMEDANG HYPE Anda. {{-- Pembuka pesan --}}
Buka tautan berikut untuk membuat password baru (berlaku {{ $validMinutes }} menit dan hanya bisa dipakai sekali): {{-- Instruksi masa berlaku tautan --}}

{{ $resetLink }} {{-- URL lengkap tautan reset password --}}

Jika Anda tidak merasa meminta ini, abaikan email ini; password Anda tidak berubah. {{-- Peringatan keamanan jika bukan pengguna yang meminta --}}

SUMEDANG HYPE {{-- Penutup identitas pengirim --}}
