<?php
// Fungsi file: Menampilkan dan menyelesaikan laporan pelanggaran event dari pengguna pada panel admin.

namespace App\Http\Controllers\Admin;  // Menentukan namespace controller admin

use App\Http\Controllers\Controller;  // Mengimpor controller dasar aplikasi
use App\Models\Event;                 // Mengimpor model Event
use App\Models\EventReport;           // Mengimpor model EventReport
use Illuminate\Http\Request;          // Mengimpor kelas Request HTTP
use Illuminate\Support\Facades\DB;    // Mengimpor facade DB untuk transaksi

class ReportController extends Controller  // Mendefinisikan controller laporan event admin
{
    public function index()  // Menampilkan daftar laporan event yang masih berstatus terbuka
    {
        $rows = EventReport::with(['event', 'user', 'photos'])  // Memuat relasi event, pelapor, dan foto bukti
            ->where('status', 'open')                           // Hanya mengambil laporan yang belum ditangani
            ->orderByDesc('created_at')                         // Mengurutkan dari laporan terbaru
            ->get();                                            // Mengeksekusi query

        return view('admin.reports', [   // Merender view daftar laporan admin
            'title' => 'Laporan Event',  // Judul halaman
            'rows' => $rows,             // Daftar laporan terbuka
        ]);
    }

    public function resolve(Request $request)  // Menangani penyelesaian laporan (tandai selesai atau arsipkan event)
    {
        $act = (string) $request->input('act', '');  // Mengambil jenis aksi dari form
        $id = (int) $request->input('id', 0);        // Mengambil ID laporan target

        if (in_array($act, ['done', 'archive'], true)) {                  // Memvalidasi aksi yang diperbolehkan
            $report = EventReport::find($id);                             // Mencari record laporan
            if ($report) {                                                // Jika laporan ditemukan
                DB::transaction(function () use ($report, $act) {         // Menjalankan aksi dalam transaksi database
                    if ($act === 'archive' && $report->event_id) {        // Jika admin memilih mengarsipkan event terlapor
                        Event::where('id', $report->event_id)->delete();  // Melakukan soft delete pada event tersebut
                    }
                    $report->status = 'handled';  // Menandai laporan telah ditangani
                    $report->save();              // Menyimpan status baru laporan
                });

                return redirect()                                    // Mengalihkan kembali ke daftar laporan
                    ->route('admin.reports.index')                   // Rute daftar laporan admin
                    ->with('flash', ['Laporan diperbarui.', 'ok']);  // Pesan sukses
            }
        }

        return redirect()->route('admin.reports.index');  // Alihkan kembali jika aksi atau laporan tidak valid
    }
}
