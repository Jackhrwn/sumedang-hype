<?php
// Fungsi file: Mengelola daftar event favorit pengguna dan aksi tambah/hapus favorit.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use App\Models\Event;           // Mengimpor model Event
use App\Services\EventService;  // Mengimpor layanan query event
use Illuminate\Http\Request;    // Mengimpor kelas Request HTTP

class FavoriteController extends Controller  // Mendefinisikan controller fitur favorit
{
    public function index(Request $request, EventService $events)  // Menampilkan halaman daftar event favorit pengguna
    {
        $list = $events->publishedQuery(['favorite_of' => $request->user()->id], 'start')  // Mengambil event terbit milik favorit user
            ->limit(60)                                                                    // Membatasi maksimal 60 event
            ->get();                                                                       // Mengeksekusi query

        return view('favorites.index', [  // Merender view favorit
            'title' => 'Favorit Saya',    // Judul halaman
            'events' => $list,            // Koleksi event favorit
        ]);
    }

    public function toggle(Request $request)  // Menambah atau menghapus event dari daftar favorit
    {
        $eventId = (int) $request->input('event_id', 0);           // Mengambil ID event dari form POST
        $ev = Event::published()->where('id', $eventId)->first();  // Mencari event terbit yang sesuai

        if (!$ev) {      // Jika event tidak ditemukan
            abort(404);  // Hentikan dengan error 404
        }

        $user = $request->user();                                        // Mengambil data pengguna yang login
        if ($user->favorites()->where('event_id', $ev->id)->exists()) {  // Mengecek apakah sudah difavoritkan
            $user->favorites()->detach($ev->id);                         // Menghapus relasi favorit dari tabel pivot
            $msg = 'Dihapus dari favorit.';                              // Pesan notifikasi penghapusan
        } else {                                                         // Jika belum difavoritkan
            $user->favorites()->attach($ev->id);                         // Menambahkan relasi favorit ke tabel pivot
            $msg = 'Ditambahkan ke favorit.';                            // Pesan notifikasi penambahan
        }

        return redirect()                      // Mengalihkan kembali
            ->route('events.show', $ev->slug)  // Ke halaman detail event terkait
            ->with('flash', [$msg, 'ok']);     // Dengan notifikasi status
    }
}
