<?php
// Fungsi file: Kelas controller dasar yang diwarisi oleh semua controller aplikasi untuk otorisasi dan validasi.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;  // Trait untuk otorisasi permintaan
use Illuminate\Foundation\Validation\ValidatesRequests;    // Trait untuk validasi input request
use Illuminate\Routing\Controller as BaseController;       // Mengimpor controller dasar bawaan Laravel

class Controller extends BaseController  // Mendefinisikan kelas Controller turunan BaseController
{
    use AuthorizesRequests, ValidatesRequests;  // Mengaktifkan trait otorisasi dan validasi pada controller
}
