<?php
// Fungsi file: Model Eloquent untuk tabel users yang mengelola akun pengguna, autentikasi, relasi, dan peran admin.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Factories\HasFactory;     // Trait dukungan factory model
use Illuminate\Database\Eloquent\Relations\BelongsToMany;  // Mengimpor relasi many-to-many
use Illuminate\Database\Eloquent\Relations\HasMany;        // Mengimpor relasi one-to-many
use Illuminate\Database\Eloquent\Relations\HasOne;         // Mengimpor relasi one-to-one
use Illuminate\Database\Eloquent\SoftDeletes;              // Mengimpor fitur penghapusan lunak (soft delete)
use Illuminate\Foundation\Auth\User as Authenticatable;    // Mengimpor kelas User autentikasi Laravel
use Illuminate\Notifications\Notifiable;                   // Trait dukungan notifikasi Laravel

class User extends Authenticatable  // Mendefinisikan model User turunan Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;  // Mengaktifkan factory, notifikasi, dan soft delete

    protected $fillable = [  // Kolom yang boleh diisi secara massal
        'name',              // Nama lengkap pengguna
        'email',             // Alamat email unik pengguna
        'password',          // Hash password pengguna
        'role',              // Peran pengguna (user atau admin)
    ];

    protected $hidden = [  // Kolom yang disembunyikan saat serialisasi array/JSON
        'password',        // Menjaga agar hash password tidak terekspos
    ];

    public function profile(): HasOne  // Relasi satu akun memiliki satu data profil lengkap
    {
        return $this->hasOne(UserProfile::class, 'user_id');  // Menghubungkan ke model UserProfile
    }

    public function events(): HasMany  // Relasi satu akun dapat mengajukan banyak event
    {
        return $this->hasMany(Event::class, 'user_id');  // Menghubungkan ke model Event
    }

    public function reports(): HasMany  // Relasi satu akun dapat membuat banyak laporan event
    {
        return $this->hasMany(EventReport::class, 'user_id');  // Menghubungkan ke model EventReport
    }

    public function favorites(): BelongsToMany  // Relasi daftar event yang difavoritkan akun ini
    {
        return $this->belongsToMany(Event::class, 'event_favorites', 'user_id', 'event_id')  // Melalui tabel pivot event_favorites
            ->withPivot('created_at');                                                       // Menyertakan waktu penambahan favorit
    }

    public function isAdmin(): bool  // Mengecek apakah pengguna memiliki role admin
    {
        return $this->role === 'admin';  // Mengembalikan true jika role bernilai 'admin'
    }

    public function hasPassword(): bool  // Mengecek apakah akun memiliki password aktif yang valid
    {
        return $this->password !== '' && $this->password !== '!';  // Mengabaikan string kosong atau penanda akun terkunci '!'
    }
}
