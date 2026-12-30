<?php
// Fungsi file: Mendefinisikan perintah konsol Artisan berbasis closure.

use Illuminate\Foundation\Inspiring;     // Mengimpor kelas kutipan inspiratif bawaan Laravel
use Illuminate\Support\Facades\Artisan;  // Mengimpor facade Artisan

Artisan::command('inspire', function () {   // Mendaftarkan perintah "php artisan inspire"
    $this->comment(Inspiring::quote());     // Menampilkan satu kutipan inspiratif di terminal
})->purpose('Display an inspiring quote');  // Deskripsi singkat perintah
