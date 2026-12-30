<?php
// Fungsi file: Kumpulan fungsi helper global untuk pemformatan tanggal, harga, URL aset upload, badge status, kontak, dan avatar di Blade view.

if (!function_exists('tgl')) {   // Mencegah redefinisi fungsi tgl()
    function tgl($date): string  // Memformat tanggal ke bahasa Indonesia (contoh: Kamis, 17 Desember 2026)
    {
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];  // Daftar nama hari dalam bahasa Indonesia
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',     // Daftar nama bulan (indeks 1-6)
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];    // Daftar nama bulan (indeks 7-12)
        $t = is_numeric($date) ? (int) $date : strtotime((string) $date);          // Mengonversi input menjadi Unix timestamp
        return $days[date('w', $t)] . ', ' . date('j', $t) . ' '                   // Menggabungkan nama hari dan tanggal
            . $months[(int) date('n', $t)] . ' ' . date('Y', $t);                  // Menggabungkan nama bulan dan tahun
    }
}

if (!function_exists('bulan_tahun')) {   // Mencegah redefinisi fungsi bulan_tahun()
    function bulan_tahun($date): string  // Memformat tanggal menjadi nama bulan dan tahun (contoh: Desember 2026)
    {
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',   // Daftar nama bulan bagian pertama
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];  // Daftar nama bulan bagian kedua
        $t = is_numeric($date) ? (int) $date : strtotime((string) $date);        // Mengonversi tanggal ke timestamp
        return $months[(int) date('n', $t)] . ' ' . date('Y', $t);               // Mengembalikan string "Bulan Tahun"
    }
}

if (!function_exists('harga_event')) {  // Mencegah redefinisi fungsi harga_event()
    function harga_event($ev): string   // Memformat harga tiket event menjadi "Gratis" atau "Rp xx.xxx"
    {
        $type = is_array($ev) ? ($ev['price_type'] ?? 'free') : $ev->price_type;   // Mengambil jenis biaya dari array atau objek model
        $amount = is_array($ev) ? ($ev['price_amount'] ?? 0) : $ev->price_amount;  // Mengambil nominal harga
        if ($type === 'free') {                                                    // Jika event gratis
            return 'Gratis';                                                       // Kembalikan teks Gratis
        }
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');  // Format angka dengan pemisah ribuan titik
    }
}

if (!function_exists('poster_url')) {           // Mencegah redefinisi fungsi poster_url()
    function poster_url(?string $path): string  // Menghasilkan URL lengkap poster event atau gambar placeholder jika kosong
    {
        return $path                                                     // Mengecek apakah path poster ada
            ? asset('uploads/posters/' . rawurlencode(basename($path)))  // URL file poster di public/uploads/posters
            : asset('images/placeholder.svg');                           // URL gambar cadangan default
    }
}

if (!function_exists('upload_url')) {                          // Mencegah redefinisi fungsi upload_url()
    function upload_url(string $folder, string $file): string  // Menghasilkan URL publik untuk file di folder public/uploads
    {
        return asset('uploads/' . $folder . '/' . rawurlencode(basename($file)));  // Mengamankan nama file dengan basename dan rawurlencode
    }
}

if (!function_exists('format_km')) {       // Mencegah redefinisi fungsi format_km()
    function format_km(float $km): string  // Memformat angka jarak kilometer agar mudah dibaca
    {
        return $km < 1 ? '< 1 km' : number_format($km, 1, ',', '.') . ' km';  // Tampilkan "< 1 km" jika kurang dari 1 km
    }
}

if (!function_exists('status_label')) {            // Mencegah redefinisi fungsi status_label()
    function status_label(string $status): string  // Menerjemahkan kode status pengajuan event ke teks bahasa Indonesia
    {
        return [                                  // Peta label status
            'pending' => 'Menunggu pemeriksaan',  // Status menunggu review admin
            'revision' => 'Perlu revisi',         // Status dikembalikan untuk diperbaiki pengaju
            'approved' => 'Disetujui',            // Status disetujui dan tampil publik
            'rejected' => 'Ditolak',              // Status ditolak admin
        ][$status] ?? $status;                    // Fallback ke kode status asli jika tidak dikenal
    }
}

if (!function_exists('status_badge_html')) {            // Mencegah redefinisi fungsi status_badge_html()
    function status_badge_html(string $status): string  // Menghasilkan markup HTML badge status lengkap dengan ikon Bootstrap
    {
        $icons = [                              // Peta nama ikon Bootstrap untuk setiap status
            'pending' => 'hourglass-split',     // Ikon jam pasir
            'revision' => 'pencil-square',      // Ikon pensil edit
            'approved' => 'check-circle-fill',  // Ikon centang
            'rejected' => 'x-circle-fill',      // Ikon silang
        ];
        $icon = $icons[$status] ?? 'circle';  // Memilih ikon sesuai status
        return '<span class="badge s-' . e($status) . '"><i class="bi bi-' . $icon . '"></i> ' . e(status_label($status)) . '</span>';  // Mengembalikan HTML badge yang sudah di-escape
    }
}

if (!function_exists('safe_url')) {          // Mencegah redefinisi fungsi safe_url()
    function safe_url(?string $url): string  // Memastikan URL tautan eksternal diawali http:// atau https:// (anti-XSS javascript:)
    {
        return preg_match('#^https?://#i', (string) $url) ? (string) $url : '#';  // Kembalikan '#' jika skema tidak aman
    }
}

if (!function_exists('wa_link')) {                              // Mencegah redefinisi fungsi wa_link()
    function wa_link(string $phone, string $text = ''): string  // Membuat tautan WhatsApp wa.me/62... dari nomor telepon lokal
    {
        $digits = preg_replace('/\D/', '', $phone);                                                       // Mengambil hanya karakter angka
        $url = 'https://wa.me/' . (str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits);  // Mengubah awalan 0 menjadi kode negara 62
        return $text !== '' ? $url . '?text=' . rawurlencode($text) : $url;                               // Menyertakan pesan awal jika ada
    }
}

if (!function_exists('tel_link')) {           // Mencegah redefinisi fungsi tel_link()
    function tel_link(string $phone): string  // Membuat tautan panggilan telepon tel:+62...
    {
        $digits = preg_replace('/\D/', '', $phone);                                                    // Mengambil hanya digit angka
        return 'tel:' . (str_starts_with($digits, '0') ? '+62' . substr($digits, 1) : '+' . $digits);  // Memformat ke kode internasional +62
    }
}

if (!function_exists('req_tag')) {                   // Mencegah redefinisi fungsi req_tag()
    function req_tag(bool $required = true): string  // Menghasilkan label tag "Wajib" atau "Opsional" untuk label input form
    {
        return $required ? '<span class="tag req">Wajib</span>' : '<span class="tag opt">Opsional</span>';  // Kembalikan HTML tag sesuai parameter
    }
}

if (!function_exists('category_icon_html')) {                              // Mencegah redefinisi fungsi category_icon_html()
    function category_icon_html($cat, string $class = 'cat-logo'): string  // Menampilkan gambar logo kategori atau ikon Bootstrap fallback
    {
        $logo = is_array($cat) ? ($cat['logo_path'] ?? null) : $cat->logo_path;    // Mengambil path logo kategori
        $icon = is_array($cat) ? ($cat['icon'] ?? 'tag') : ($cat->icon ?: 'tag');  // Mengambil nama ikon bawaan
        if (!empty($logo)) {                                                       // Jika kategori memiliki logo unggahan
            return '<img class="' . e($class) . '" src="' . upload_url('categories', $logo) . '" alt="" loading="lazy">';  // Kembalikan tag img
        }
        return '<i class="bi bi-' . e($icon ?: 'tag') . '"></i>';  // Kembalikan ikon Bootstrap jika tidak ada logo
    }
}

if (!function_exists('avatar_html')) {                                                           // Mencegah redefinisi fungsi avatar_html()
    function avatar_html(string $name, ?string $photo = null, string $class = 'avatar'): string  // Menampilkan foto avatar pengguna atau inisial huruf pertama
    {
        if ($photo) {  // Jika pengguna memiliki foto profil
            return '<img class="' . e($class) . '" src="' . upload_url('profiles', $photo) . '" alt="Foto profil ' . e($name) . '">';  // Kembalikan tag img foto profil
        }
        $initial = mb_strtoupper(mb_substr(trim($name) ?: '?', 0, 1));                           // Mengambil huruf pertama nama dalam huruf kapital
        return '<span class="' . e($class) . '" aria-hidden="true">' . e($initial) . '</span>';  // Kembalikan lingkaran inisial
    }
}

if (!function_exists('logo_html')) {                    // Mencegah redefinisi fungsi logo_html()
    function logo_html(string $class = 'logo'): string  // Menampilkan gambar logo SUMEDANG HYPE atau ikon kalender fallback
    {
        if (is_file(public_path('images/logo.gif'))) {  // Mengecek keberadaan file public/images/logo.gif
            return '<img class="' . e($class) . '" src="' . asset('images/logo.gif') . '" alt="Logo Sumedang Hype">';  // Kembalikan tag img logo
        }
        return '<i class="bi bi-calendar-event logo-fallback"></i>';  // Kembalikan ikon fallback jika file logo tidak ditemukan
    }
}
