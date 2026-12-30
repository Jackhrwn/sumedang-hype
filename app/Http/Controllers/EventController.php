<?php
// Fungsi file: Menangani daftar event publik, detail event, kalender event, dan pengiriman laporan event.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use App\Models\Event;                // Mengimpor model Event
use App\Models\EventReport;          // Mengimpor model laporan event
use App\Models\EventReportPhoto;     // Mengimpor model foto bukti laporan event
use App\Services\EventService;       // Mengimpor layanan pengelolaan event
use App\Services\UploadService;      // Mengimpor layanan unggah file gambar
use Illuminate\Http\Request;         // Mengimpor kelas Request HTTP
use Illuminate\Support\Facades\DB;   // Mengimpor facade database untuk transaksi
use Illuminate\Support\Facades\Log;  // Mengimpor facade pencatatan log aplikasi

class EventController extends Controller  // Mendefinisikan controller halaman event publik
{
    private const REPORT_MAX_PER_HOUR = 3;           // Batas maksimal laporan per pengguna dalam 1 jam
    private const REPORT_MAX_PHOTOS = 3;             // Batas maksimal jumlah foto bukti per laporan
    private const REPORT_MAX_PHOTO_BYTES = 2097152;  // Batas ukuran maksimal tiap foto bukti (2 MB)

    public function index(Request $request, EventService $events)  // Menampilkan halaman jelajah dan filter event
    {
        $page = max(1, (int) $request->query('page', 1));  // Menentukan nomor halaman minimal 1
        $query = $request->query();                        // Mengambil seluruh parameter filter dari URL
        $list = $events->browse($query, $page);            // Mengambil daftar event sesuai filter dan halaman

        return view('events.index', [               // Merender view daftar event
            'title' => 'Jelajahi Event',            // Judul halaman
            'events' => $list,                      // Data event hasil pencarian
            'categories' => $events->categories(),  // Daftar kategori untuk dropdown filter
            'districts' => $events->districts(),    // Daftar kecamatan untuk dropdown filter
            'page' => $page,                        // Nomor halaman aktif
            'perPage' => EventService::PER_PAGE,    // Jumlah event per halaman
            'query' => $query,                      // Parameter query aktif
        ]);
    }

    public function show(Request $request, string $slug, EventService $events)  // Menampilkan halaman detail event berdasarkan slug
    {
        $data = $events->detail($slug);                                            // Mengambil data detail event dan event terkait
        if (!$data) {                                                              // Jika event tidak ditemukan atau belum terbit
            return response()->view('events.not-found', ['title' => '404'], 404);  // Kembalikan halaman 404 khusus event
        }

        $ev = $data['event'];                                           // Mengambil objek model event utama
        $user = $request->user();                                       // Mengambil data pengguna yang sedang login
        $isFavorite = $user                                             // Mengecek status favorit jika pengguna login
            ? $user->favorites()->where('event_id', $ev->id)->exists()  // True jika event sudah ada di favorit pengguna
            : false;                                                    // False jika belum login

        return view('events.detail', [      // Merender view detail event
            'title' => $ev->title,          // Judul halaman mengikuti judul event
            'ev' => $ev,                    // Data event lengkap
            'related' => $data['related'],  // Daftar event terkait
            'isFavorite' => $isFavorite,    // Status apakah event difavoritkan pengguna
        ]);
    }

    public function calendar(Request $request, EventService $events)  // Menampilkan halaman kalender jadwal event
    {
        $cal = $events->calendar(               // Mengambil data kalender bulanan dan event pada tanggal terpilih
            (string) $request->query('m', ''),  // Parameter bulan (YYYY-MM)
            (string) $request->query('d', '')   // Parameter tanggal terpilih (YYYY-MM-DD)
        );

        return view('events.calendar', [  // Merender view kalender event
            'title' => 'Kalender Event',  // Judul halaman
            'cal' => $cal,                // Data grid kalender dan daftar event
        ]);
    }

    public function report(Request $request, int $eventId, UploadService $uploads)  // Memproses pengiriman laporan pelanggaran event
    {
        $ev = Event::published()->where('id', $eventId)->first();  // Mencari event terbit berdasarkan ID
        if (!$ev) {                                                // Jika event tidak ditemukan
            abort(404);                                            // Hentikan dengan error 404
        }

        $userId = $request->user()->id;                        // Mengambil ID pengguna pelapor
        $recentCount = EventReport::where('user_id', $userId)  // Menghitung laporan pengguna ini
            ->where('created_at', '>', now()->subHour())       // Dalam 1 jam terakhir
            ->count();                                         // Mengambil total jumlah laporan

        if ($recentCount >= self::REPORT_MAX_PER_HOUR) {                               // Jika melebihi batas per jam
            return redirect()                                                          // Alihkan kembali
                ->route('events.show', $ev->slug)                                      // Ke halaman detail event
                ->with('flash', ['Terlalu banyak laporan. Coba lagi nanti.', 'err']);  // Dengan pesan error
        }

        $files = array_values(array_filter((array) $request->file('photos', [])));                      // Mengambil daftar file foto yang valid
        if (count($files) > self::REPORT_MAX_PHOTOS) {                                                  // Jika jumlah foto melebihi batas
            return redirect()                                                                           // Alihkan kembali
                ->route('events.show', $ev->slug)                                                       // Ke halaman detail event
                ->with('flash', ['Foto bukti maksimal ' . self::REPORT_MAX_PHOTOS . ' file.', 'err']);  // Dengan pesan batas foto
        }

        $validated = [];                                                                    // Menampung daftar foto yang lolos validasi
        foreach ($files as $i => $file) {                                                   // Melakukan validasi setiap file foto
            [$ext, $error] = $uploads->validateImage($file, self::REPORT_MAX_PHOTO_BYTES);  // Memeriksa format dan ukuran gambar
            if ($error) {                                                                   // Jika ada foto yang tidak valid
                return redirect()                                                           // Alihkan kembali
                    ->route('events.show', $ev->slug)                                       // Ke halaman detail event
                    ->with('flash', ['Foto bukti ' . ($i + 1) . ': ' . $error, 'err']);     // Dengan pesan error per foto
            }
            $validated[] = [$file, $ext];  // Menyimpan pasangan file dan ekstensinya
        }

        $reason = mb_substr(trim((string) $request->input('reason', '')), 0, 120);  // Membersihkan dan membatasi panjang alasan laporan
        $description = trim((string) $request->input('description', ''));           // Membersihkan deskripsi laporan

        $stored = [];                                                            // Menampung nama file foto yang berhasil disimpan
        try {                                                                    // Mencoba menyimpan file dan data laporan ke database
            foreach ($validated as [$file, $ext]) {                              // Menyimpan setiap foto yang lolos validasi
                $name = $uploads->store($file, 'reports', $ext);                 // Menyimpan gambar ke folder uploads/reports
                if (!$name) {                                                    // Jika gagal menyimpan file
                    throw new \RuntimeException('Gagal menyimpan foto bukti.');  // Lempar exception agar rollback berjalan
                }
                $stored[] = $name;  // Mencatat nama file yang tersimpan
            }

            DB::transaction(function () use ($ev, $userId, $reason, $description, $stored) {  // Menjalankan penyimpanan database dalam transaksi
                $report = EventReport::create([                                               // Membuat baris laporan baru
                    'event_id' => $ev->id,                                                    // ID event yang dilaporkan
                    'user_id' => $userId,                                                     // ID pelapor
                    'reason' => $reason,                                                      // Alasan laporan
                    'description' => $description,                                            // Detail laporan
                ]);
                foreach ($stored as $name) {         // Menyimpan setiap nama file foto bukti
                    EventReportPhoto::create([       // Membuat baris foto bukti laporan
                        'report_id' => $report->id,  // ID laporan induk
                        'file_path' => $name,        // Nama file foto
                    ]);
                }
            });
        } catch (\Throwable $e) {                    // Menangkap error penyimpanan file atau database
            foreach ($stored as $name) {             // Menghapus file foto yang terlanjur tersimpan
                $uploads->delete('reports', $name);  // Menghapus file dari folder reports
            }
            Log::error('Laporan gagal: ' . $e->getMessage());                           // Mencatat pesan error ke log sistem
            return redirect()                                                           // Alihkan kembali
                ->route('events.show', $ev->slug)                                       // Ke halaman detail event
                ->with('flash', ['Laporan gagal dikirim. Silakan coba lagi.', 'err']);  // Dengan pesan kegagalan
        }

        return redirect()                                                // Alihkan kembali jika sukses
            ->route('events.show', $ev->slug)                            // Ke halaman detail event
            ->with('flash', ['Laporan terkirim. Terima kasih.', 'ok']);  // Dengan pesan sukses
    }
}
