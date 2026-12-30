<?php
// Fungsi file: Model Eloquent untuk tabel categories yang menyimpan kategori event beserta relasi ke event.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;              // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\HasMany;  // Mengimpor tipe relasi satu-ke-banyak

class Category extends Model  // Mendefinisikan model Category
{
    protected $fillable = [  // Kolom yang boleh diisi secara massal
        'name',              // Nama kategori
        'slug',              // Slug URL kategori
        'description',       // Deskripsi singkat kategori
        'icon',              // Nama ikon Bootstrap bawaan
        'logo_path',         // Nama file logo kategori unggahan
        'is_active',         // Status aktif/nonaktif kategori
    ];

    protected $casts = [           // Konversi tipe data otomatis
        'is_active' => 'boolean',  // Mengonversi kolom is_active ke boolean
    ];

    public function events(): HasMany  // Relasi satu kategori memiliki banyak event
    {
        return $this->hasMany(Event::class, 'category_id');  // Menghubungkan ke model Event melalui category_id
    }

    public function scopeActive($query)  // Scope query untuk mengambil hanya kategori aktif
    {
        return $query->where('is_active', true)->orderBy('id');  // Filter is_active = true dan urutkan berdasarkan ID
    }
}
