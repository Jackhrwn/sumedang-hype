<?php
// Fungsi file: Model Eloquent untuk tabel events yang merepresentasikan data event, relasi, dan scope event terbit.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Builder;                  // Mengimpor query builder Eloquent
use Illuminate\Database\Eloquent\Model;                    // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\BelongsTo;      // Mengimpor relasi belongsTo
use Illuminate\Database\Eloquent\Relations\BelongsToMany;  // Mengimpor relasi many-to-many
use Illuminate\Database\Eloquent\Relations\HasMany;        // Mengimpor relasi hasMany
use Illuminate\Database\Eloquent\SoftDeletes;              // Mengimpor fitur arsip (soft delete)

class Event extends Model  // Mendefinisikan model Event
{
    use SoftDeletes;  // Mengaktifkan penghapusan lunak (kolom deleted_at) untuk arsip event

    protected $fillable = [   // Daftar kolom yang diizinkan untuk mass assignment
        'user_id',            // ID pengguna pengaju event
        'category_id',        // ID kategori event
        'title',              // Judul event
        'slug',               // Slug URL unik event
        'description',        // Deskripsi lengkap event
        'poster_path',        // Nama file gambar poster
        'start_at',           // Waktu mulai pelaksanaan
        'end_at',             // Waktu selesai pelaksanaan
        'district',           // Nama kecamatan lokasi event (atau "Online")
        'address',            // Alamat gabungan event
        'district_id',        // ID kecamatan referensi
        'village_id',         // ID desa/kelurahan referensi
        'venue_name',         // Nama tempat atau gedung
        'street',             // Nama jalan
        'hamlet',             // Nama dusun/kampung
        'rt_rw',              // Nomor RT/RW
        'postal_code',        // Kode pos lokasi
        'maps_url',           // Tautan Google Maps lokasi
        'latitude',           // Koordinat lintang lokasi
        'longitude',          // Koordinat bujur lokasi
        'mode',               // Mode pelaksanaan (offline atau online)
        'price_type',         // Jenis biaya (free atau paid)
        'price_amount',       // Nominal harga tiket jika berbayar
        'registration_url',   // Tautan pendaftaran opsional
        'organizer_name',     // Nama penyelenggara event
        'contact_info',       // Ringkasan kontak penyelenggara
        'contact_name',       // Nama narahubung
        'contact_phone',      // Nomor telepon/WhatsApp narahubung
        'contact_email',      // Email kontak penyelenggara
        'contact_instagram',  // Akun Instagram penyelenggara
        'contact_social',     // Tautan media sosial lainnya
        'contact_website',    // Situs resmi penyelenggara
        'contact_note',       // Catatan kontak tambahan
        'status',             // Status moderasi (pending, revision, approved, rejected)
        'is_featured',        // Penanda event unggulan
        'is_demo',            // Penanda data contoh/demo
        'published_at',       // Waktu event mulai dipublikasikan
    ];

    protected $casts = [              // Konversi tipe data atribut model
        'is_featured' => 'boolean',   // Konversi ke boolean
        'is_demo' => 'boolean',       // Konversi ke boolean
        'price_amount' => 'integer',  // Konversi nominal harga ke integer
        'latitude' => 'float',        // Konversi koordinat lintang ke float
        'longitude' => 'float',       // Konversi koordinat bujur ke float
    ];

    public function user(): BelongsTo  // Relasi event dimiliki oleh satu pengguna pengaju
    {
        return $this->belongsTo(User::class, 'user_id');  // Menghubungkan ke model User
    }

    public function category(): BelongsTo  // Relasi event termasuk dalam satu kategori
    {
        return $this->belongsTo(Category::class, 'category_id');  // Menghubungkan ke model Category
    }

    public function districtRef(): BelongsTo  // Relasi event menuju kecamatan referensi
    {
        return $this->belongsTo(District::class, 'district_id');  // Menghubungkan ke model District
    }

    public function village(): BelongsTo  // Relasi event menuju desa/kelurahan referensi
    {
        return $this->belongsTo(Village::class, 'village_id');  // Menghubungkan ke model Village
    }

    public function reviews(): HasMany  // Relasi event memiliki banyak riwayat pemeriksaan admin
    {
        return $this->hasMany(EventReview::class, 'event_id');  // Menghubungkan ke model EventReview
    }

    public function latestReview()  // Relasi ke catatan review terbaru untuk event ini
    {
        return $this->hasOne(EventReview::class, 'event_id')->latestOfMany('id');  // Mengambil satu review dengan ID terbesar
    }

    public function reports(): HasMany  // Relasi event memiliki banyak laporan dari pengguna
    {
        return $this->hasMany(EventReport::class, 'event_id');  // Menghubungkan ke model EventReport
    }

    public function favoritedBy(): BelongsToMany  // Relasi banyak pengguna yang memfavoritkan event ini
    {
        return $this->belongsToMany(User::class, 'event_favorites', 'event_id', 'user_id')  // Melalui tabel pivot event_favorites
            ->withPivot('created_at');                                                      // Menyertakan waktu disimpan ke favorit
    }

    public function scopePublished(Builder $query): Builder  // Scope query untuk menyaring event yang layak tampil di publik
    {
        return $query->where('status', 'approved')                                    // Hanya status yang sudah disetujui admin
            ->where(function (Builder $q) {                                           // Dan waktu terbitnya sudah tiba atau null
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());  // Memeriksa kolom published_at
            });
    }
}
