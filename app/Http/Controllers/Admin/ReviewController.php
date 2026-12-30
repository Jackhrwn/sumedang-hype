<?php
// Fungsi file: Mengelola antrean verifikasi pengajuan event oleh admin, pratinjau detail lengkap, dan keputusan moderasi.

namespace App\Http\Controllers\Admin;  // Menentukan namespace controller admin

use App\Http\Controllers\Controller;  // Mengimpor controller dasar aplikasi
use App\Models\Event;                 // Mengimpor model Event
use App\Services\EventService;        // Mengimpor layanan manajemen pengajuan dan review
use Illuminate\Http\Request;          // Mengimpor kelas Request HTTP

class ReviewController extends Controller  // Mendefinisikan controller verifikasi event admin
{
    private const ACTION_BUTTONS = [          // Definisi label dan varian class tombol aksi moderasi
        'approve' => ['Setujui', ''],         // Tombol menyetujui event
        'revision' => ['Minta Revisi', 'alt'], // Tombol meminta revisi
        'reject' => ['Tolak', 'alt'],         // Tombol menolak event
        'reopen' => ['Tinjau Ulang', 'alt'],  // Tombol mengembalikan ke status pending
    ];

    public function index(Request $request, EventService $events)  // Menampilkan daftar pengajuan berdasarkan tab status
    {
        $queue = $events->reviewQueue((string) $request->query('status', 'pending'));  // Mengambil antrean event sesuai filter status

        return view('admin.reviews', [              // Merender view verifikasi event
            'title' => 'Verifikasi Event',          // Judul halaman
            'queue' => $queue,                      // Data antrean event dan status aktif
            'eventsService' => $events,             // Instance service untuk memeriksa catatan review
            'buttons' => self::ACTION_BUTTONS,      // Daftar label tombol aksi
        ]);
    }

    public function show(int $id, EventService $events)  // Menampilkan detail lengkap sebuah pengajuan event untuk diperiksa admin
    {
        $ev = Event::with(['user', 'category', 'districtRef', 'village', 'reviews.admin'])  // Memuat seluruh relasi detail event dan riwayat review
            ->find($id);                                                                    // Mencari event berdasarkan ID

        if (!$ev) {                                                                 // Jika event tidak ditemukan
            return redirect()                                                       // Alihkan kembali ke daftar verifikasi
                ->route('admin.reviews.index')                                      // Rute antrean verifikasi
                ->with('flash', ['Pengajuan event tidak ditemukan.', 'err']);        // Pesan error
        }

        return view('admin.review-detail', [                    // Merender halaman detail verifikasi admin
            'title' => 'Detail Verifikasi: ' . $ev->title,      // Judul halaman
            'ev' => $ev,                                        // Objek event lengkap
            'actions' => $events->allowedActions($ev->status),  // Daftar aksi moderasi yang diizinkan
            'buttons' => self::ACTION_BUTTONS,                  // Daftar label tombol aksi
        ]);
    }

    public function decide(Request $request, EventService $events)  // Memproses keputusan verifikasi admin terhadap suatu pengajuan
    {
        [$message, $type] = $events->decide(      // Menjalankan keputusan admin lewat EventService
            $request->user()->id,                 // ID admin yang memberi keputusan
            (int) $request->input('id', 0),       // ID event yang diproses
            (string) $request->input('act', ''),  // Jenis aksi (approve, revision, reject, reopen)
            (string) $request->input('note', '')  // Catatan pemeriksaan untuk pengaju
        );

        $backStatus = (string) $request->input('back', 'pending');  // Mengambil tab status asal untuk redirect kembali

        return redirect()                                              // Mengalihkan kembali ke halaman antrean verifikasi
            ->route('admin.reviews.index', ['status' => $backStatus])  // Menyertakan parameter status tab
            ->with('flash', [$message, $type]);                        // Menampilkan pesan hasil keputusan
    }
}
