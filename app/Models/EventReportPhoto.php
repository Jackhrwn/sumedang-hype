<?php
// Fungsi file: Model Eloquent untuk tabel event_report_photos yang menyimpan file foto bukti laporan event.

namespace App\Models;  // Menentukan namespace model aplikasi

use Illuminate\Database\Eloquent\Model;                // Mengimpor kelas dasar Model Eloquent
use Illuminate\Database\Eloquent\Relations\BelongsTo;  // Mengimpor relasi belongsTo

class EventReportPhoto extends Model  // Mendefinisikan model EventReportPhoto
{
    protected $table = 'event_report_photos';  // Menentukan nama tabel database
    const UPDATED_AT = null;                   // Tabel ini hanya mencatat created_at tanpa updated_at

    protected $fillable = [  // Kolom yang boleh diisi secara massal
        'report_id',         // ID laporan induk
        'file_path',         // Nama file foto bukti
    ];

    public function report(): BelongsTo  // Relasi foto milik satu laporan event
    {
        return $this->belongsTo(EventReport::class, 'report_id');  // Menghubungkan ke model EventReport
    }
}
