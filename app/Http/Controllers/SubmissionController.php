<?php
// Fungsi file: Menangani daftar pengajuan event milik pengguna, pembuatan pengajuan baru, dan revisi pengajuan.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use App\Services\EventService;  // Mengimpor layanan pengelolaan event dan pengajuan
use Illuminate\Http\Request;    // Mengimpor kelas Request HTTP

class SubmissionController extends Controller  // Mendefinisikan controller pengajuan event pengguna
{
    public function index(Request $request, EventService $events)  // Menampilkan daftar pengajuan event milik pengguna
    {
        return view('submissions.index', [                           // Merender view daftar pengajuan
            'title' => 'Pengajuan Saya',                             // Judul halaman
            'rows' => $events->mySubmissions($request->user()->id),  // Mengambil riwayat pengajuan pengguna
        ]);
    }

    public function create(EventService $events)  // Menampilkan formulir pengajuan event baru
    {
        return view('submissions.create', [         // Merender view form buat pengajuan
            'title' => 'Ajukan Event',              // Judul halaman
            'values' => old(),                      // Memulihkan input lama jika ada
            'errorsList' => [],                     // Daftar error awal kosong
            'categories' => $events->categories(),  // Daftar kategori aktif
            'regions' => $events->regionTree(),     // Data kecamatan dan desa untuk dropdown wilayah
        ]);
    }

    public function store(Request $request, EventService $events)  // Menyimpan pengajuan event baru dari formulir
    {
        [$values, $errors] = $events->submit(        // Memvalidasi dan menyimpan pengajuan melalui service
            $request->user()->id,                    // ID pengguna pengaju
            $request->except(['_token', 'poster']),  // Seluruh input form kecuali token CSRF dan file poster
            $request->file('poster')                 // File poster yang diunggah
        );

        if (!$errors) {                                                                         // Jika tidak ada error validasi
            return redirect()                                                                   // Alihkan ke halaman daftar pengajuan
                ->route('submissions.index')                                                    // Rute daftar pengajuan saya
                ->with('flash', ['Pengajuan terkirim dan menunggu pemeriksaan admin.', 'ok']);  // Dengan pesan sukses
        }

        return view('submissions.create', [         // Jika ada error, tampilkan kembali form beserta pesan error
            'title' => 'Ajukan Event',              // Judul halaman
            'values' => $values,                    // Nilai input yang sudah diisi pengguna
            'errorsList' => $errors,                // Daftar error validasi
            'categories' => $events->categories(),  // Daftar kategori aktif
            'regions' => $events->regionTree(),     // Data wilayah Sumedang
        ]);
    }

    public function edit(Request $request, int $id, EventService $events)  // Menampilkan formulir edit pengajuan milik pengguna
    {
        $ev = $events->ownedEditable($id, $request->user()->id);               // Mengambil event jika milik pengguna dan boleh diedit
        if (!$ev) {                                                            // Jika tidak ditemukan atau status tidak mengizinkan edit
            abort(403, 'Pengajuan tidak ditemukan atau tidak dapat diedit.');  // Hentikan dengan error 403
        }

        return view('submissions.edit', [               // Merender view form edit pengajuan
            'title' => 'Edit Pengajuan',                // Judul halaman
            'ev' => $ev,                                // Data model event yang diedit
            'notice' => $this->noticeFor($ev->status),  // Pesan informasi sesuai status pengajuan saat ini
            'values' => $events->prefill($ev),          // Mengisi nilai awal form dari data database
            'errorsList' => [],                         // Daftar error awal kosong
            'categories' => $events->categories(),      // Daftar kategori aktif
            'regions' => $events->regionTree(),         // Data wilayah Sumedang
        ]);
    }

    public function update(Request $request, int $id, EventService $events)  // Menyimpan perubahan atau revisi pengajuan event
    {
        $ev = $events->ownedEditable($id, $request->user()->id);               // Memverifikasi kepemilikan dan status edit event
        if (!$ev) {                                                            // Jika tidak berhak mengedit
            abort(403, 'Pengajuan tidak ditemukan atau tidak dapat diedit.');  // Hentikan dengan error 403
        }

        $oldStatus = $ev->status;                    // Menyimpan status sebelum diubah
        [$values, $errors] = $events->revise(        // Memvalidasi dan memperbarui data pengajuan
            $id,                                     // ID event
            $request->user()->id,                    // ID pemilik event
            $request->except(['_token', 'poster']),  // Input form kecuali token dan file poster
            $request->file('poster')                 // File poster baru jika ada
        );

        if (!$errors) {                                      // Jika berhasil disimpan tanpa error
            $msg = $oldStatus === 'approved'                 // Menentukan pesan sesuai status sebelumnya
                ? 'Perubahan disimpan. Event dikirim ulang untuk ditinjau admin dan sementara tidak tampil di publik.'  // Pesan jika sebelumnya sudah tayang
                : 'Perubahan pengajuan berhasil disimpan.';  // Pesan untuk status pending/revision

            return redirect()                   // Alihkan ke halaman daftar pengajuan
                ->route('submissions.index')    // Rute daftar pengajuan saya
                ->with('flash', [$msg, 'ok']);  // Dengan notifikasi sukses
        }

        return view('submissions.edit', [                               // Jika gagal validasi, tampilkan kembali form edit
            'title' => 'Edit Pengajuan',                                // Judul halaman
            'ev' => $ev,                                                // Data model event
            'notice' => $this->noticeFor($ev->status),                  // Catatan status pengajuan
            'values' => $values + ['poster_path' => $ev->poster_path],  // Nilai input plus path poster lama
            'errorsList' => $errors,                                    // Daftar error validasi
            'categories' => $events->categories(),                      // Daftar kategori aktif
            'regions' => $events->regionTree(),                         // Data wilayah Sumedang
        ]);
    }

    private function noticeFor(string $status): string  // Mengembalikan teks informasi dampak edit sesuai status event
    {
        return [                                                                                     // Peta pesan berdasarkan status
            'pending' => 'Perubahan akan disimpan dan pengajuan tetap menunggu pemeriksaan admin.',  // Pesan status pending
            'revision' => 'Setelah dikirim ulang, pengajuan kembali ke antrean pemeriksaan admin.',  // Pesan status revisi
            'approved' => 'Event ini sudah disetujui. Jika diubah, event akan ditinjau ulang admin dan disembunyikan dari publik sampai disetujui kembali.',  // Pesan status disetujui
        ][$status] ?? '';                                                                            // Kembalikan string kosong jika status lain
    }
}
