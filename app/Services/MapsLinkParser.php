<?php
// Fungsi file: Memvalidasi tautan Google Maps dan mengekstrak koordinat latitude serta longitude (termasuk tautan pendek).

namespace App\Services;  // Menentukan namespace layanan aplikasi

class MapsLinkParser  // Mendefinisikan service pengurai tautan Google Maps
{
    private const HOSTS_MAPS_PATH = ['www.google.com', 'google.com', 'www.google.co.id', 'google.co.id'];  // Domain Google utama yang wajib memakai path /maps
    private const HOSTS_ANY_PATH = ['maps.google.com', 'maps.google.co.id'];                               // Subdomain khusus Google Maps
    private const HOSTS_SHORT = ['maps.app.goo.gl', 'goo.gl'];                                             // Domain penyingkat URL resmi Google Maps

    public function parse(?string $input): array  // Mengurai dan memvalidasi URL Google Maps menjadi array hasil koordinat
    {
        $url = trim((string) $input);                                                             // Membersihkan spasi awal/akhir input
        if ($url === '') {                                                                        // Jika kosong, kembalikan hasil kosong tanpa error
            return ['ok' => true, 'url' => null, 'lat' => null, 'lng' => null, 'error' => null];  // Hasil kosong valid
        }
        if (strlen($url) > 500 || preg_match('/[\s\x00-\x1f]/', $url) || !$this->isAllowed($url)) {  // Validasi panjang, karakter kontrol, dan whitelist domain
            return [                                                                                 // Kembalikan status gagal beserta pesan panduan
                'ok' => false,                                                                       // Penanda validasi gagal
                'url' => null,                                                                       // URL dikosongkan
                'lat' => null,                                                                       // Latitude kosong
                'lng' => null,                                                                       // Longitude kosong
                'error' => 'Tautan harus berupa tautan Google Maps (diawali https://), contoh: https://maps.app.goo.gl/xxxx.',  // Pesan error
            ];
        }

        $coords = $this->coordinatesFrom($url);                      // Mencoba membaca koordinat langsung dari URL
        if (!$coords && $this->isShort($url)) {                      // Jika belum ditemukan dan berupa tautan pendek
            $full = $this->resolveShort($url);                       // Melacak redirect HTTPS untuk mendapatkan URL lengkap
            $coords = $full ? $this->coordinatesFrom($full) : null;  // Mengekstrak koordinat dari URL hasil redirect
        }

        return [                          // Mengembalikan hasil parsing sukses
            'ok' => true,                 // Penanda URL valid
            'url' => $url,                // URL asli yang disimpan
            'lat' => $coords[0] ?? null,  // Koordinat latitude atau null
            'lng' => $coords[1] ?? null,  // Koordinat longitude atau null
            'error' => null,              // Tidak ada error
        ];
    }

    public function isAllowed(string $url): bool  // Memastikan URL menggunakan HTTPS dan berasal dari domain Google Maps resmi
    {
        $p = parse_url($url);                                                                               // Memecah URL menjadi komponen
        if (!$p || strtolower($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass'])) {  // Wajib HTTPS tanpa kredensial di URL
            return false;                                                                                   // Tolak jika tidak memenuhi
        }
        if (isset($p['port']) && (int) $p['port'] !== 443) {  // Menolak port non-standar
            return false;                                     // Tolak
        }
        $host = strtolower($p['host'] ?? '');  // Mengambil nama host huruf kecil
        $path = $p['path'] ?? '';              // Mengambil path URL

        if (in_array($host, self::HOSTS_MAPS_PATH, true)) {  // Untuk google.com/google.co.id
            return str_starts_with($path, '/maps');          // Wajib diawali /maps
        }
        if (in_array($host, self::HOSTS_ANY_PATH, true)) {  // Untuk maps.google.com
            return true;                                    // Diizinkan untuk path apa pun
        }
        if ($host === 'goo.gl') {                    // Untuk goo.gl
            return str_starts_with($path, '/maps');  // Wajib diawali /maps
        }

        return $host === 'maps.app.goo.gl' && strlen($path) > 1;  // Untuk maps.app.goo.gl wajib memiliki kode path
    }

    private function isShort(string $url): bool  // Mengecek apakah URL merupakan tautan pendek Google Maps
    {
        return in_array(strtolower((string) parse_url($url, PHP_URL_HOST)), self::HOSTS_SHORT, true);  // Cocokkan host dengan daftar tautan pendek
    }

    public function coordinatesFrom(string $url): ?array  // Mengekstrak pasangan koordinat [lat, lng] dari berbagai pola URL Google Maps
    {
        $u = rawurldecode($url);         // Mendekode karakter URL encoding
        $num = '(-?\d{1,3}(?:\.\d+)?)';  // Pola regex angka desimal koordinat

        if (preg_match('/!3d' . $num . '!4d' . $num . '/', $u, $m)) {  // Pola pin tempat (!3dLAT!4dLNG)
            return $this->validPair($m[1], $m[2]);                     // Validasi rentang koordinat
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);            // Mengurai parameter query string URL
        foreach (['q', 'query', 'll', 'center', 'destination'] as $key) {  // Memeriksa parameter koordinat umum
            if (isset($q[$key]) && is_string($q[$key]) && preg_match('/^\s*' . $num . '\s*,\s*' . $num . '\s*$/', $q[$key], $m)) {  // Cocokkan format "lat,lng"
                return $this->validPair($m[1], $m[2]);                     // Validasi rentang koordinat
            }
        }

        if (preg_match('/@' . $num . ',' . $num . '/', $u, $m)) {  // Pola pusat peta (@LAT,LNG)
            return $this->validPair($m[1], $m[2]);                 // Validasi rentang koordinat
        }

        return null;  // Kembalikan null jika tidak ada koordinat ditemukan
    }

    private function validPair(string $lat, string $lng): ?array  // Memastikan nilai latitude (-90..90) dan longitude (-180..180) masuk akal
    {
        $lat = (float) $lat;                                               // Konversi latitude ke float
        $lng = (float) $lng;                                               // Konversi longitude ke float
        return abs($lat) <= 90 && abs($lng) <= 180 ? [$lat, $lng] : null;  // Kembalikan pasangan koordinat jika valid
    }

    private function resolveShort(string $url): ?string  // Mengikuti maksimal 4 redirect HTTPS dari tautan pendek untuk menemukan koordinat
    {
        $current = $url;                                     // URL awal yang akan diikuti
        for ($i = 0; $i < 4; $i++) {                         // Batas maksimal 4 kali lompatan redirect
            $next = $this->redirectOf($current);             // Mengambil header Location redirect berikutnya
            if ($next === null) {                            // Jika sudah tidak ada redirect lagi
                return $current === $url ? null : $current;  // Kembalikan URL terakhir yang didapat
            }
            $host = strtolower((string) parse_url($next, PHP_URL_HOST));          // Cek host tujuan redirect
            if ($host === 'consent.google.com') {                                 // Menangani halaman persetujuan cookie Google jika muncul
                parse_str((string) parse_url($next, PHP_URL_QUERY), $q);          // Mengurai query string consent
                $next = is_string($q['continue'] ?? null) ? $q['continue'] : '';  // Mengambil URL target dari parameter continue
            }
            if (!$this->isAllowed($next)) {  // Memastikan tujuan redirect tetap domain Google Maps resmi
                return null;                 // Hentikan jika mengarah ke domain luar
            }
            $current = $next;                        // Perbarui URL aktif
            if ($this->coordinatesFrom($current)) {  // Jika koordinat sudah ditemukan di URL ini
                return $current;                     // Segera kembalikan URL tersebut
            }
        }
        return $current;  // Kembalikan URL terakhir setelah batas iterasi
    }

    private function redirectOf(string $url): ?string  // Mengambil header Location dari respons HTTP tanpa mengunduh isi halaman
    {
        $agent = 'Mozilla/5.0 (SumedangHype link check)';  // User-Agent pengenal permintaan
        if (function_exists('curl_init')) {                // Gunakan cURL jika ekstensi tersedia
            $ch = curl_init($url);                         // Inisialisasi sesi cURL
            curl_setopt_array($ch, [                       // Mengatur opsi cURL yang aman
                CURLOPT_RETURNTRANSFER => true,            // Tidak langsung mencetak output
                CURLOPT_FOLLOWLOCATION => false,           // Jangan ikuti redirect otomatis agar setiap hop tervalidasi
                CURLOPT_TIMEOUT => 5,                      // Batas waktu total 5 detik
                CURLOPT_CONNECTTIMEOUT => 3,               // Batas waktu koneksi 3 detik
                CURLOPT_USERAGENT => $agent,               // Mengirim header User-Agent
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,      // Hanya izinkan protokol HTTPS
            ]);
            curl_exec($ch);                                        // Menjalankan permintaan HTTP
            $location = curl_getinfo($ch, CURLINFO_REDIRECT_URL);  // Mengambil URL redirect dari header Location
            curl_close($ch);                                       // Menutup koneksi cURL
            return $location ?: null;                              // Kembalikan URL redirect atau null
        }

        $context = stream_context_create([             // Fallback menggunakan stream context PHP jika cURL tidak aktif
            'http' => [                                // Opsi konteks HTTP
                'method' => 'GET',                     // Metode GET
                'follow_location' => 0,                // Nonaktifkan follow redirect otomatis
                'timeout' => 5,                        // Batas waktu 5 detik
                'ignore_errors' => true,               // Tetap baca header walau status bukan 200
                'header' => "User-Agent: $agent\r\n",  // Header User-Agent
            ],
        ]);
        @file_get_contents($url, false, $context, 0, 1);    // Membaca 1 byte untuk memicu pengisian $http_response_header
        foreach ($http_response_header ?? [] as $header) {  // Memindai daftar header respons
            if (stripos($header, 'Location:') === 0) {      // Mencari header Location
                return trim(substr($header, 9));            // Mengembalikan nilai URL setelah "Location:"
            }
        }
        return null;  // Kembalikan null jika tidak ada header Location
    }
}
