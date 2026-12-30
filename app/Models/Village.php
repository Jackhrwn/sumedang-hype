<?php
// Fungsi file: Model Eloquent untuk tabel villages yang menyimpan daftar desa/kelurahan di Kabupaten Sumedang.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;                // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\BelongsTo;  // Mengimpor tipe relasi milik-dari

class Village extends Model  // Mendefinisikan model Village
{
    public $timestamps = false;  // Tabel master desa tidak memakai kolom timestamps

    protected $fillable = ['district_id', 'kode', 'name', 'type'];  // Kolom yang boleh diisi secara massal

    public function district(): BelongsTo  // Relasi desa/kelurahan termasuk dalam satu kecamatan
    {
        return $this->belongsTo(District::class, 'district_id');  // Menghubungkan ke model District melalui district_id
    }
}
