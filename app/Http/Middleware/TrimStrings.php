<?php
// Fungsi file: Middleware untuk menghapus spasi di awal dan akhir seluruh input teks kecuali field password.

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;  // Mengimpor middleware TrimStrings dasar

class TrimStrings extends Middleware  // Mendefinisikan middleware TrimStrings aplikasi
{
    protected $except = [         // Daftar atribut yang tidak di-trim agar spasi password tetap utuh
        'current_password',       // Password saat ini
        'password',               // Password
        'password_confirmation',  // Konfirmasi password
    ];
}
