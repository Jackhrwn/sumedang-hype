<?php
// Fungsi file: Model Eloquent untuk tabel user_profiles yang menyimpan biodata, foto profil, dan alamat pengguna.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;                // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\BelongsTo;  // Mengimpor relasi belongsTo

class UserProfile extends Model  // Mendefinisikan model UserProfile
{
    protected $table = 'user_profiles';  // Menentukan nama tabel database
    protected $primaryKey = 'user_id';   // Primary key menggunakan user_id (relasi 1-ke-1)
    public $incrementing = false;        // Primary key bukan auto-increment
    const CREATED_AT = null;             // Tabel profil hanya mencatat updated_at tanpa created_at

    protected $fillable = [  // Kolom profil yang boleh diisi secara massal
        'user_id',           // ID pengguna pemilik profil
        'photo_path',        // Nama file foto profil
        'phone',             // Nomor telepon atau WhatsApp
        'birth_place',       // Tempat lahir
        'birth_date',        // Tanggal lahir
        'gender',            // Jenis kelamin (L atau P)
        'address',           // Alamat tempat tinggal
        'district_id',       // ID kecamatan tempat tinggal
        'village_id',        // ID desa/kelurahan tempat tinggal
        'maps_url',          // Tautan Google Maps lokasi tempat tinggal
        'latitude',          // Koordinat lintang lokasi pengguna
        'longitude',         // Koordinat bujur lokasi pengguna
        'bio',               // Informasi singkat tentang pengguna
    ];

    public function user(): BelongsTo  // Relasi profil milik satu pengguna
    {
        return $this->belongsTo(User::class, 'user_id');  // Menghubungkan ke model User
    }

    public function district(): BelongsTo  // Relasi profil menuju data kecamatan
    {
        return $this->belongsTo(District::class, 'district_id');  // Menghubungkan ke model District
    }

    public function village(): BelongsTo  // Relasi profil menuju data desa/kelurahan
    {
        return $this->belongsTo(Village::class, 'village_id');  // Menghubungkan ke model Village
    }
}
