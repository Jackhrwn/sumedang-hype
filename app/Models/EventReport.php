<?php
// Fungsi file: Model Eloquent untuk tabel event_reports yang menyimpan laporan pelanggaran event dari pengguna.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;                // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\BelongsTo;  // Mengimpor relasi belongsTo
use Illuminate\Database\Eloquent\Relations\HasMany;    // Mengimpor relasi hasMany

class EventReport extends Model  // Mendefinisikan model EventReport
{
    protected $table = 'event_reports';  // Menentukan nama tabel database secara eksplisit

    protected $fillable = [  // Kolom yang boleh diisi secara massal
        'event_id',          // ID event yang dilaporkan
        'user_id',           // ID pengguna pelapor
        'reason',            // Alasan singkat pelaporan
        'description',       // Penjelasan detail laporan
        'status',            // Status penanganan laporan (open/handled)
    ];

    public function event(): BelongsTo  // Relasi ke event yang dilaporkan
    {
        return $this->belongsTo(Event::class, 'event_id');  // Menghubungkan ke model Event
    }

    public function user(): BelongsTo  // Relasi ke pengguna yang mengirim laporan
    {
        return $this->belongsTo(User::class, 'user_id');  // Menghubungkan ke model User
    }

    public function photos(): HasMany  // Relasi laporan memiliki banyak foto bukti
    {
        return $this->hasMany(EventReportPhoto::class, 'report_id')->orderBy('id');  // Mengambil foto bukti urut ID
    }
}
