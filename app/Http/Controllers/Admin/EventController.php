<?php
// Fungsi file: Mengelola daftar semua event di panel admin, termasuk pencarian, status unggulan, arsip, dan pemulihan.

namespace App\Http\Controllers\Admin;  // Menentukan namespace controller admin

use App\Http\Controllers\Controller;  // Mengimpor controller dasar aplikasi
use App\Models\Event;                 // Mengimpor model Event
use App\Services\EventService;        // Mengimpor layanan pencarian event
use Illuminate\Http\Request;          // Mengimpor kelas Request HTTP

class EventController extends Controller  // Mendefinisikan controller manajemen event admin
{
    public function index(Request $request, EventService $events)  // Menampilkan tabel daftar event aktif atau arsip
    {
        $archived = $request->query('view') === 'archive';  // Mengecek apakah sedang membuka tab arsip
        $q = trim((string) $request->query('q', ''));       // Mengambil kata kunci pencarian dari query string

        return view('admin.events', [                     // Merender view daftar semua event admin
            'title' => 'Semua Event',                     // Judul halaman
            'archived' => $archived,                      // Flag tampilan tab arsip
            'q' => $q,                                    // Kata kunci pencarian saat ini
            'rows' => $events->searchAll($q, $archived),  // Hasil pencarian event aktif/arsip
            'counts' => $events->archiveCounts(),         // Jumlah event aktif dan diarsipkan untuk tab
        ]);
    }

    public function action(Request $request)  // Menangani aksi admin terhadap event (unggulan, arsip, pulihkan)
    {
        $id = (int) $request->input('id', 0);                              // Mengambil ID event target
        $act = (string) $request->input('act', '');                        // Mengambil jenis aksi
        $view = $request->input('view') === 'archive' ? 'archive' : null;  // Menyimpan tab asal agar redirect tetap sesuai
        $flash = null;                                                     // Pesan notifikasi hasil aksi

        if ($act === 'feature') {                                // Jika aksi adalah toggle status unggulan
            $ev = Event::find($id);                              // Mencari event aktif berdasarkan ID
            if ($ev) {                                           // Jika event ditemukan
                $ev->is_featured = !$ev->is_featured;            // Membalikkan nilai boolean unggulan
                $ev->save();                                     // Menyimpan perubahan ke database
                $flash = ['Status unggulan diperbarui.', 'ok'];  // Pesan sukses
            }
        } elseif ($act === 'archive') {                                                // Jika aksi adalah mengarsipkan event (soft delete)
            Event::where('id', $id)->delete();                                         // Menandai deleted_at pada event
            $flash = ['Event diarsipkan. Event dapat ditemukan di tab Arsip.', 'ok'];  // Pesan sukses arsip
        } elseif ($act === 'restore') {                                                // Jika aksi adalah memulihkan event dari arsip
            Event::onlyTrashed()->where('id', $id)->restore();                         // Menghapus deleted_at untuk memulihkan event
            $flash = ['Event berhasil dikembalikan dari arsip.', 'ok'];                // Pesan sukses pemulihan
        }

        $redirect = redirect()->route('admin.events.index', $view ? ['view' => 'archive'] : []);  // Menyiapkan redirect kembali ke daftar event
        return $flash ? $redirect->with('flash', $flash) : $redirect;                             // Menyertakan pesan flash jika ada
    }
}
