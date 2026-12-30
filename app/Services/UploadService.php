<?php
// Fungsi file: Memvalidasi keamanan file gambar yang diunggah (MIME asli & dimensi) serta menyimpan/menghapus file di public/uploads.

namespace App\Services;  // Menentukan namespace layanan aplikasi

use Illuminate\Http\UploadedFile;  // Mengimpor kelas file unggahan HTTP Laravel

class UploadService  // Mendefinisikan service pengelolaan unggahan file
{
    public const IMAGES = [      // Peta tipe MIME gambar standar beserta ekstensinya
        'image/jpeg' => 'jpg',   // Format JPEG
        'image/png' => 'png',    // Format PNG
        'image/webp' => 'webp',  // Format WEBP
    ];

    private function dir(string $folder): string  // Menghasilkan path direktori tujuan di dalam public/uploads
    {
        return public_path('uploads/' . $folder);  // Menggabungkan path publik dengan subfolder
    }

    /**
     * Validasi gambar berdasarkan MIME asli (finfo) dan getimagesize().
     * Mengembalikan [ekstensi|null, pesanError|null].
     */
    public function validateImage(UploadedFile $file, int $maxBytes, array $allowed = self::IMAGES): array  // Memeriksa keabsahan dan batas ukuran gambar
    {
        $limit = rtrim(rtrim(number_format($maxBytes / 1048576, 1, ',', ''), '0'), ',') . ' MB';  // Format teks batas ukuran (misal 2 MB)
        $types = strtoupper(implode('/', array_unique(array_values($allowed))));                  // Format daftar ekstensi yang diizinkan

        if (!$file->isValid()) {                                                                                     // Mengecek apakah proses upload PHP berhasil tanpa error
            $tooBig = in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);                // Cek apakah melebihi batas php.ini/form
            return [null, $tooBig ? "Ukuran file melebihi batas ($limit)." : 'Unggahan gagal, silakan coba lagi.'];  // Kembalikan pesan error upload
        }
        if ($file->getSize() > $maxBytes) {                 // Memastikan ukuran file tidak melewati batas maksimal aplikasi
            return [null, "Ukuran file maksimal $limit."];  // Kembalikan pesan kelebihan ukuran
        }

        $realPath = $file->getRealPath();                                              // Mengambil path sementara file unggahan
        $mime = $realPath ? (new \finfo(FILEINFO_MIME_TYPE))->file($realPath) : null;  // Mendeteksi tipe MIME asli dari isi biner file
        $ext = $allowed[$mime] ?? null;                                                // Mencocokkan MIME dengan ekstensi yang diizinkan
        $info = ($ext && $realPath) ? @getimagesize($realPath) : false;                // Memvalidasi header dimensi gambar

        if (!$ext || !$info || $info[0] < 1 || $info[0] > 6000 || $info[1] > 6000) {  // Tolak jika bukan gambar valid atau resolusi > 6000px
            return [null, "Format file harus $types dan berupa gambar yang valid."];  // Kembalikan pesan format tidak valid
        }

        return [$ext, null];  // Kembalikan ekstensi valid dan null error
    }

    public function store(UploadedFile $file, string $folder, string $ext): ?string  // Memindahkan file unggahan ke folder tujuan dengan nama acak
    {
        $dir = $this->dir($folder);                       // Menentukan direktori target
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {  // Membuat direktori jika belum ada
            return null;                                  // Gagal membuat folder
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;                     // Membuat nama file acak 24 karakter hex + ekstensi
        $file->move($dir, $name);                                           // Memindahkan file ke folder tujuan
        return is_file($dir . DIRECTORY_SEPARATOR . $name) ? $name : null;  // Pastikan file benar-benar tersimpan
    }

    public function storeBytes(string $bytes, string $folder, string $ext): ?string  // Menyimpan data biner gambar (misal hasil crop JPEG) ke file
    {
        $dir = $this->dir($folder);                       // Menentukan direktori target
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {  // Membuat direktori jika belum ada
            return null;                                  // Gagal membuat folder
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;                                                 // Membuat nama file acak unik
        return file_put_contents($dir . DIRECTORY_SEPARATOR . $name, $bytes) !== false ? $name : null;  // Menulis byte ke file dan mengembalikan namanya
    }

    public function delete(string $folder, ?string $file): void  // Menghapus file unggahan lama dari disk jika ada
    {
        if ($file) {                                                              // Pastikan nama file tidak kosong
            $path = $this->dir($folder) . DIRECTORY_SEPARATOR . basename($file);  // Mengambil path aman dengan basename()
            if (is_file($path)) {                                                 // Cek apakah file fisik ada
                @unlink($path);                                                   // Hapus file dari disk
            }
        }
    }
}
