<?php
// Fungsi file: Model Eloquent untuk tabel districts yang menyimpan daftar kecamatan di Kabupaten Sumedang.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;              // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\HasMany;  // Mengimpor tipe relasi satu-ke-banyak

class District extends Model  // Mendefinisikan model District
{
    public $timestamps = false;    // Tabel master kecamatan tidak memakai kolom created_at/updated_at
    public $incrementing = false;  // Primary key menggunakan ID wilayah tetap (non auto-increment)

    protected $fillable = ['id', 'kode', 'name'];  // Kolom yang boleh diisi secara massal

    public function villages(): HasMany  // Relasi satu kecamatan memiliki banyak desa/kelurahan
    {
        return $this->hasMany(Village::class, 'district_id')->orderBy('name');  // Mengambil daftar desa urut abjad
    }
}
