<?php
// Fungsi file: Middleware untuk memvalidasi tanda tangan kriptografi pada URL bertanda tangan (signed URL).

namespace App\Http\Middleware;  // Menentukan namespace middleware

use Illuminate\Routing\Middleware\ValidateSignature as Middleware;  // Mengimpor middleware ValidateSignature dasar

class ValidateSignature extends Middleware  // Mendefinisikan middleware ValidateSignature aplikasi
{
    protected $except = [  // Parameter pelacakan query string yang diabaikan saat validasi tanda tangan
        // 'fbclid', // Parameter klik Facebook
        // 'utm_campaign', // Parameter kampanye UTM
        // 'utm_content', // Parameter konten UTM
        // 'utm_medium', // Parameter medium UTM
        // 'utm_source', // Parameter sumber UTM
        // 'utm_term', // Parameter kata kunci UTM
    ];
}
