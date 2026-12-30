<?php
// Fungsi file: Titik masuk utama (front controller) semua permintaan HTTP web menuju aplikasi Laravel.

use Illuminate\Contracts\Http\Kernel;  // Mengimpor antarmuka Kernel HTTP
use Illuminate\Http\Request;           // Mengimpor kelas Request HTTP

define('LARAVEL_START', microtime(true));  // Mencatat waktu mulai eksekusi permintaan

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {  // Cek apakah mode pemeliharaan aktif
    require $maintenance;                                                           // Muat halaman mode pemeliharaan
}

require __DIR__.'/../vendor/autoload.php';  // Memuat autoloader Composer dan file helpers.php

$app = require_once __DIR__.'/../bootstrap/app.php';  // Memuat instance aplikasi Laravel

$kernel = $app->make(Kernel::class);  // Membuat instance Kernel HTTP dari container

$response = $kernel->handle(       // Memproses request masuk dan menghasilkan respons HTTP
    $request = Request::capture()  // Menangkap detail permintaan HTTP saat ini
)->send();                         // Mengirimkan respons ke browser

$kernel->terminate($request, $response);  // Menjalankan tugas akhir setelah respons terkirim
