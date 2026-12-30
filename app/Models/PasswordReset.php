<?php
// Fungsi file: Model Eloquent untuk tabel password_resets yang menyimpan token reset password pengguna.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;                // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\BelongsTo;  // Mengimpor relasi belongsTo

class PasswordReset extends Model  // Mendefinisikan model PasswordReset
{
    protected $table = 'password_resets';  // Menentukan nama tabel database
    const UPDATED_AT = null;               // Tabel token hanya menyimpan created_at

    protected $fillable = [  // Kolom yang boleh diisi secara massal
        'user_id',           // ID pengguna pemilik token
        'token_hash',        // Hash SHA-256 dari token reset
        'expires_at',        // Batas waktu berlaku token
        'used_at',           // Waktu token digunakan (null jika belum dipakai)
    ];

    protected $casts = [             // Konversi kolom tanggal menjadi objek Carbon
        'expires_at' => 'datetime',  // Tanggal kedaluwarsa token
        'used_at' => 'datetime',     // Tanggal pemakaian token
    ];

    public function user(): BelongsTo  // Relasi token milik satu pengguna
    {
        return $this->belongsTo(User::class, 'user_id');  // Menghubungkan ke model User
    }
}
