<?php
// Fungsi file: Kelas Mailable untuk menyusun dan mengirim email tautan atur ulang password pengguna.

namespace App\Mail;  // Menentukan namespace kelas Mail aplikasi

use Illuminate\Bus\Queueable;           // Trait dukungan antrean pengiriman email
use Illuminate\Mail\Mailable;           // Mengimpor kelas dasar Mailable Laravel
use Illuminate\Queue\SerializesModels;  // Trait serialisasi properti model saat diantrekan

class PasswordResetMail extends Mailable  // Mendefinisikan kelas email reset password
{
    use Queueable, SerializesModels;  // Mengaktifkan dukungan queue dan serialisasi

    public function __construct(       // Menerima data yang akan ditampilkan pada isi email
        public string $userName,       // Nama lengkap penerima email
        public string $resetLink,      // URL tautan sekali pakai untuk reset password
        public int $validMinutes = 60  // Durasi masa berlaku tautan dalam menit
    ) {
    }

    public function build(): self  // Menyusun subjek dan template teks email
    {
        return $this->subject('Atur ulang password SUMEDANG HYPE')  // Menetapkan judul subjek email
            ->text('emails.password-reset');                        // Menggunakan view plain-text resources/views/emails/password-reset.blade.php
    }
}
