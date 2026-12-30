<?php
// Fungsi file: Mengelola pengambilan data profil, validasi & penyimpanan profil pengguna, pemotongan foto profil, dan lokasi acuan event terdekat.

namespace App\Services;  // Menentukan namespace layanan aplikasi

use App\Models\User;                // Mengimpor model User
use App\Models\UserProfile;         // Mengimpor model UserProfile
use Illuminate\Http\UploadedFile;   // Mengimpor kelas UploadedFile
use Illuminate\Support\Facades\DB;  // Mengimpor facade DB untuk transaksi

class ProfileService  // Mendefinisikan service pengelolaan profil pengguna
{
    public const MAX_PHOTO_BYTES = 2097152;  // Batas ukuran maksimal foto profil (2 MB)

    public function __construct(         // Menyuntikkan dependensi service wilayah, parser maps, dan upload
        private RegionService $regions,  // Service wilayah Sumedang
        private MapsLinkParser $maps,    // Parser tautan Google Maps
        private UploadService $uploads   // Service penyimpanan file gambar
    ) {
    }

    /**
     * Ambil data gabungan akun dan profil untuk form edit.
     */
    public function get(User $user): array  // Menggabungkan data tabel users dan user_profiles menjadi satu array
    {
        $profile = UserProfile::with(['district', 'village'])->find($user->id);  // Mengambil profil beserta relasi kecamatan dan desa

        $blank = [                    // Struktur nilai awal kosong jika profil belum pernah diisi
            'photo_path' => null,     // Path foto profil
            'phone' => null,          // Nomor telepon/WA
            'birth_place' => null,    // Tempat lahir
            'birth_date' => null,     // Tanggal lahir
            'gender' => null,         // Jenis kelamin
            'address' => null,        // Alamat lengkap
            'district_id' => null,    // ID kecamatan
            'village_id' => null,     // ID desa/kelurahan
            'maps_url' => null,       // Tautan Google Maps
            'latitude' => null,       // Koordinat lintang
            'longitude' => null,      // Koordinat bujur
            'bio' => null,            // Informasi tambahan / bio
            'district_name' => null,  // Nama kecamatan
            'village_name' => null,   // Nama desa
            'village_type' => null,   // Tipe wilayah desa/kelurahan
        ];

        $data = $profile ? array_merge($blank, $profile->toArray(), [  // Menggabungkan data profil tersimpan jika ada
            'district_name' => $profile->district?->name,              // Nama kecamatan dari relasi
            'village_name' => $profile->village?->name,                // Nama desa dari relasi
            'village_type' => $profile->village?->type,                // Tipe desa/kelurahan dari relasi
        ]) : $blank;                                                   // Gunakan template kosong jika belum ada record profil

        return array_merge($data, [   // Menambahkan data utama dari tabel users
            'name' => $user->name,    // Nama lengkap akun
            'email' => $user->email,  // Email akun
            'role' => $user->role,    // Role akun
        ]);
    }

    public function regionTree(): array  // Mengembalikan daftar pohon wilayah Sumedang untuk form profil
    {
        return $this->regions->tree();  // Mendelegasikan ke RegionService
    }

    /**
     * Validasi dan simpan perubahan akun + profil.
     * Mengembalikan [values, errors].
     */
    public function update(User $user, array $in, ?UploadedFile $photoFile): array  // Memvalidasi dan menyimpan perubahan profil pengguna
    {
        $existing = UserProfile::find($user->id);                       // Mengambil profil eksisting jika sudah ada
        $d = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $in);  // Membersihkan spasi pada seluruh input string
        $errors = [];                                                   // Menampung daftar pesan error validasi

        $name = (string) ($d['name'] ?? '');                                  // Mengambil input nama
        if ($name === '' || mb_strlen($name) > 100) {                         // Validasi nama wajib dan panjang maksimal 100
            $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';  // Pesan error nama
        }

        $email = strtolower((string) ($d['email'] ?? ''));                                                    // Menormalisasi input email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {                             // Validasi format dan panjang email
            $errors[] = 'Email tidak valid.';                                                                 // Pesan error email
        } elseif ($email !== strtolower($user->email)) {                                                      // Jika pengguna mengubah alamat email
            if (!$user->hasPassword()) {                                                                      // Pastikan akun memiliki password untuk konfirmasi
                $errors[] = 'Akun ini belum memiliki password. Atur password lewat "Lupa password" sebelum mengganti email.';  // Pesan error belum punya password
            } elseif (!password_verify((string) ($in['current_password'] ?? ''), $user->password)) {          // Verifikasi password saat ini
                $errors[] = 'Password saat ini salah. Password diperlukan untuk mengganti email.';            // Pesan error password salah
            } elseif (User::withTrashed()->where('email', $email)->where('id', '<>', $user->id)->exists()) {  // Cek keunikan email baru
                $errors[] = 'Email sudah dipakai akun lain.';                                                 // Pesan error duplikasi email
            }
        }

        $phone = null;                                                                    // Nilai default nomor telepon
        if (($d['phone'] ?? '') !== '') {                                                 // Jika nomor telepon diisi
            $phone = self::normalizePhone((string) $d['phone']);                          // Normalisasi ke format 08...
            if (!$phone) {                                                                // Jika format nomor tidak valid
                $errors[] = 'Nomor telepon/WhatsApp tidak valid (contoh: 08123456789).';  // Pesan error nomor telepon
            }
        }

        $birthPlace = (string) ($d['birth_place'] ?? '');      // Mengambil input tempat lahir
        if (mb_strlen($birthPlace) > 80) {                     // Batas maksimal 80 karakter
            $errors[] = 'Tempat lahir maksimal 80 karakter.';  // Pesan error tempat lahir
        }

        $birthDate = null;                                                          // Nilai default tanggal lahir
        if (($d['birth_date'] ?? '') !== '') {                                      // Jika tanggal lahir diisi
            $dt = \DateTime::createFromFormat('Y-m-d', (string) $d['birth_date']);  // Mem-parsing format tanggal YYYY-MM-DD
            if (!$dt || $dt->format('Y-m-d') !== $d['birth_date'] || $dt > new \DateTime('today') || (int) $dt->format('Y') < 1900) {  // Cek keabsahan dan rentang tahun
                $errors[] = 'Tanggal lahir tidak valid.';                           // Pesan error tanggal lahir
            } else {                            // Tanggal lahir valid, simpan nilainya
                $birthDate = $d['birth_date'];  // Simpan tanggal yang valid
            }
        }

        $gender = in_array($d['gender'] ?? '', ['L', 'P'], true) ? $d['gender'] : null;  // Validasi pilihan jenis kelamin L/P

        $address = (string) ($d['address'] ?? '');        // Mengambil input alamat
        if (mb_strlen($address) > 255) {                  // Batas maksimal 255 karakter
            $errors[] = 'Alamat maksimal 255 karakter.';  // Pesan error alamat
        }

        $bio = (string) ($d['bio'] ?? '');                            // Mengambil input bio
        if (mb_strlen($bio) > 500) {                                  // Batas maksimal 500 karakter
            $errors[] = 'Informasi tambahan maksimal 500 karakter.';  // Pesan error bio
        }

        [$district, $village, $regionError] = $this->regions->resolve(  // Memvalidasi kecocokan kecamatan & desa Sumedang (opsional)
            (int) ($d['district_id'] ?? 0) ?: null,                     // ID kecamatan
            (int) ($d['village_id'] ?? 0) ?: null,                      // ID desa
            false                                                       // Wilayah bersifat opsional di halaman profil
        );
        if ($regionError) {            // Jika wilayah tidak cocok
            $errors[] = $regionError;  // Tambahkan pesan error wilayah
        }

        $rawMaps = trim((string) ($d['maps_url'] ?? ''));  // Mengambil input link Google Maps
        if ($rawMaps === '') {                             // Memastikan link Google Maps lokasi tinggal diisi
            $errors[] = 'Link Google Maps lokasi tinggal wajib diisi.';  // Pesan error wajib isi link Maps
        }
        $maps = $this->maps->parse($rawMaps);              // Memvalidasi dan mengekstrak koordinat link Google Maps
        if (!$maps['ok']) {                                // Jika link Maps tidak valid
            $errors[] = $maps['error'];                    // Tambahkan pesan error Maps
        }

        $ext = null;                                                                                 // Ekstensi foto unggahan non-JS
        if ($photoFile) {                                                                            // Jika ada file foto diunggah langsung via form
            [$ext, $photoError] = $this->uploads->validateImage($photoFile, self::MAX_PHOTO_BYTES);  // Validasi file gambar
            if ($photoError) {                                                                       // Jika gagal validasi foto
                $errors[] = 'Foto profil: ' . $photoError;                                           // Tambahkan pesan error foto
            }
        }

        $values = $d + ['photo_path' => $existing?->photo_path];  // Gabungkan input dengan path foto lama untuk prefill
        if ($errors) {                                            // Jika terdapat error validasi
            return [$values, $errors];                            // Kembalikan tanpa menyimpan ke database
        }

        DB::transaction(function () use ($user, $name, $email, $phone, $birthPlace, $birthDate, $gender, $address, $district, $village, $maps, $bio) {  // Simpan perubahan dalam transaksi
            $user->forceFill([      // Memperbarui nama dan email di tabel users
                'name' => $name,    // Nama baru
                'email' => $email,  // Email baru
            ])->save();             // Simpan ke tabel users

            UserProfile::updateOrCreate(                   // Membuat atau memperbarui baris di user_profiles
                ['user_id' => $user->id],                  // Kunci pencarian berdasarkan user_id
                [                                          // Kolom data profil yang diperbarui
                    'phone' => $phone,                     // Nomor telepon
                    'birth_place' => $birthPlace ?: null,  // Tempat lahir
                    'birth_date' => $birthDate,            // Tanggal lahir
                    'gender' => $gender,                   // Jenis kelamin
                    'address' => $address ?: null,         // Alamat lengkap
                    'district_id' => $district?->id,       // ID kecamatan
                    'village_id' => $village?->id,         // ID desa/kelurahan
                    'maps_url' => $maps['url'],            // Tautan Google Maps
                    'latitude' => $maps['lat'],            // Koordinat lintang
                    'longitude' => $maps['lng'],           // Koordinat bujur
                    'bio' => $bio ?: null,                 // Bio pengguna
                ]
            );
        });

        $old = $existing?->photo_path;                                                      // Mengambil path foto lama
        if ($photoFile && $ext) {                                                           // Jika ada foto baru diunggah via form fallback
            $this->savePhoto($user, $photoFile, $ext, $old);                                // Simpan foto dan hapus yang lama
        } elseif (!empty($in['remove_photo']) && $old) {                                    // Jika pengguna mencentang hapus foto
            UserProfile::updateOrCreate(['user_id' => $user->id], ['photo_path' => null]);  // Kosongkan kolom photo_path
            $this->uploads->delete('profiles', $old);                                       // Hapus file fisik foto lama
        }

        return [$values, []];  // Kembalikan nilai tersimpan dan array error kosong
    }

    /**
     * Lokasi acuan "Event Terdekat": hanya dari profil tersimpan.
     */
    public function locationFor(?User $user): array  // Mengambil koordinat dan kecamatan pengguna untuk pengurutan Event Terdekat
    {
        $none = ['source' => null, 'lat' => null, 'lng' => null, 'district_id' => null, 'district' => null];  // Nilai default jika belum ada lokasi
        if (!$user) {                                                                                         // Jika pengunjung belum login
            return $none;                                                                                     // Kembalikan kosong
        }

        $p = UserProfile::with('district')->find($user->id);                               // Mencari profil pengguna beserta kecamatannya
        if ($p && ($p->latitude !== null || $p->district_id !== null)) {                   // Jika profil memiliki koordinat atau kecamatan
            return [                                                                       // Kembalikan sumber lokasi dari profil
                'source' => 'profile',                                                     // Penanda sumber lokasi dari profil
                'lat' => $p->latitude !== null ? (float) $p->latitude : null,              // Koordinat lintang
                'lng' => $p->longitude !== null ? (float) $p->longitude : null,            // Koordinat bujur
                'district_id' => $p->district_id !== null ? (int) $p->district_id : null,  // ID kecamatan
                'district' => $p->district?->name,                                         // Nama kecamatan
            ];
        }

        return $none;  // Kembalikan kosong jika profil belum lengkap
    }

    /**
     * Ganti foto profil dari hasil crop di browser.
     * Mengembalikan [bool, string].
     */
    public function updatePhoto(User $user, ?UploadedFile $file): array  // Menyimpan foto profil yang dikirim dari cropper JS
    {
        if (!$file) {                                       // Pastikan ada file yang dikirim
            return [false, 'Pilih foto terlebih dahulu.'];  // Pesan gagal
        }
        [$ext, $error] = $this->uploads->validateImage($file, self::MAX_PHOTO_BYTES);  // Validasi MIME dan ukuran file
        if ($error) {                                                                  // Jika validasi gagal
            return [false, $error];                                                    // Kembalikan pesan error validasi
        }
        $old = UserProfile::find($user->id)?->photo_path;          // Mengambil nama foto lama
        return $this->savePhoto($user, $file, $ext, $old)          // Simpan foto baru berukuran 512x512
            ? [true, 'Foto profil berhasil diperbarui.']           // Kembalikan status sukses
            : [false, 'Foto gagal disimpan. Silakan coba lagi.'];  // Kembalikan status gagal
    }

    private function savePhoto(User $user, UploadedFile $file, string $ext, ?string $old): bool  // Memproses crop persegi 512x512, menyimpan file, dan memperbarui database
    {
        $realPath = $file->getRealPath();                            // Mengambil path file sementara
        $bytes = $realPath ? $this->squareJpeg($realPath) : null;    // Mengonversi gambar menjadi JPEG persegi 512x512 via GD
        $new = $bytes !== null                                       // Pilih metode simpan berdasarkan ketersediaan hasil GD
            ? $this->uploads->storeBytes($bytes, 'profiles', 'jpg')  // Simpan biner JPEG 512x512
            : $this->uploads->store($file, 'profiles', $ext);        // Fallback simpan file asli jika GD gagal

        if (!$new) {       // Jika gagal menyimpan file ke disk
            return false;  // Kembalikan false
        }

        UserProfile::updateOrCreate(['user_id' => $user->id], ['photo_path' => $new]);  // Simpan nama file baru ke user_profiles
        $this->uploads->delete('profiles', $old);                                       // Hapus foto profil lama
        return true;                                                                    // Kembalikan true
    }

    private function squareJpeg(string $path): ?string  // Memotong tengah gambar menjadi persegi 512x512 berformat JPEG kualitas 90
    {
        if (!function_exists('imagecreatefromstring')) {  // Mengecek apakah ekstensi PHP GD aktif
            return null;                                  // Kembalikan null jika GD tidak tersedia
        }
        $src = @imagecreatefromstring((string) file_get_contents($path));  // Membaca gambar sumber ke resource GD
        if (!$src) {                                                       // Jika gagal membaca gambar
            return null;                                                   // Kembalikan null
        }
        $w = imagesx($src);                                                                                          // Mengambil lebar gambar asli
        $h = imagesy($src);                                                                                          // Mengambil tinggi gambar asli
        $side = min($w, $h);                                                                                         // Menentukan sisi persegi terkecil
        $dst = imagecreatetruecolor(512, 512);                                                                       // Membuat kanvas baru 512x512 piksel
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));                                              // Mengisi latar putih (untuk PNG/WEBP transparan)
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), 512, 512, $side, $side);  // Memotong tengah dan mengubah ukuran
        ob_start();                                                                                                  // Memulai output buffering untuk menangkap biner JPEG
        imagejpeg($dst, null, 90);                                                                                   // Merender gambar menjadi JPEG kualitas 90
        $bytes = ob_get_clean();                                                                                     // Mengambil hasil biner dari buffer
        imagedestroy($src);                                                                                          // Membebaskan memori gambar sumber
        imagedestroy($dst);                                                                                          // Membebaskan memori gambar tujuan
        return $bytes ?: null;                                                                                       // Mengembalikan data biner JPEG atau null
    }

    public static function normalizePhone(string $raw): ?string  // Menormalisasi nomor telepon Indonesia (+62/62/0) ke format 08...
    {
        $p = preg_replace('/[\s().-]/', '', $raw);        // Menghapus spasi, tanda kurung, titik, dan strip
        if (preg_match('/^\+?62(\d{8,12})$/', $p, $m)) {  // Jika diawali 62 atau +62
            return '0' . $m[1];                           // Ubah awalan menjadi 0
        }
        return preg_match('/^0\d{8,13}$/', $p) ? $p : null;  // Validasi panjang 9-14 digit diawali 0
    }
}
