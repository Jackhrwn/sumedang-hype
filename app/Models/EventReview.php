<?php
// Fungsi file: Model Eloquent untuk tabel event_reviews yang mencatat riwayat keputusan moderasi admin.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;                // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\BelongsTo;  // Mengimpor relasi belongsTo

class EventReview extends Model  // Mendefinisikan model EventReview
{
    protected $table = 'event_reviews';  // Menentukan nama tabel database
    const UPDATED_AT = null;             // Tabel riwayat review hanya memiliki created_at

    protected $fillable = [  // Kolom yang boleh diisi secara massal
        'event_id',          // ID event yang diperiksa
        'admin_id',          // ID admin pemeriksa
        'status',            // Status keputusan admin
        'note',              // Catatan pemeriksaan untuk pengaju
    ];

    public function event(): BelongsTo  // Relasi review merujuk pada satu event
    {
        return $this->belongsTo(Event::class, 'event_id');  // Menghubungkan ke model Event
    }

    public function admin(): BelongsTo  // Relasi review dibuat oleh satu admin
    {
        return $this->belongsTo(User::class, 'admin_id');  // Menghubungkan ke model User
    }
}
