<?php
// Fungsi file: Mengelola penambahan, pembaruan, pengaktifan/penonaktifan, dan unggah logo kategori event oleh admin.

namespace App\Http\Controllers\Admin;  // Menentukan namespace controller admin

use App\Http\Controllers\Controller;     // Mengimpor controller dasar aplikasi
use App\Models\Category;                 // Mengimpor model Category
use App\Services\UploadService;          // Mengimpor layanan validasi dan simpan gambar
use Illuminate\Database\QueryException;  // Mengimpor exception database untuk deteksi duplikasi
use Illuminate\Http\Request;             // Mengimpor kelas Request HTTP

class CategoryController extends Controller  // Mendefinisikan controller kategori admin
{
    private const MAX_LOGO_BYTES = 1048576;                                     // Batas ukuran maksimal file logo kategori (1 MB)
    private const LOGO_TYPES = UploadService::IMAGES + ['image/gif' => 'gif'];  // Tipe MIME yang diizinkan untuk logo (termasuk GIF)

    public function index()  // Menampilkan daftar semua kategori beserta formulir kelolanya
    {
        return view('admin.categories', [                    // Merender view kategori admin
            'title' => 'Kategori',                           // Judul halaman
            'categories' => Category::orderBy('id')->get(),  // Mengambil semua kategori diurutkan berdasarkan ID
        ]);
    }

    public function handle(Request $request, UploadService $uploads)  // Memproses aksi tambah, ubah, atau toggle aktif kategori
    {
        $act = (string) $request->input('act', '');  // Mengambil jenis aksi dari form
        $id = (int) $request->input('id', 0);        // Mengambil ID kategori (jika edit/toggle)

        if ($act === 'toggle') {                     // Jika aksi mengubah status aktif/nonaktif kategori
            $cat = Category::find($id);              // Mencari kategori berdasarkan ID
            if ($cat) {                              // Jika ditemukan
                $cat->is_active = !$cat->is_active;  // Membalikkan status aktif
                $cat->save();                        // Menyimpan perubahan
            }
            return redirect()                                        // Mengalihkan kembali ke halaman kategori
                ->route('admin.categories.index')                    // Rute daftar kategori
                ->with('flash', ['Status kategori diubah.', 'ok']);  // Pesan sukses
        }

        if (!in_array($act, ['add', 'save'], true)) {             // Memastikan aksi termasuk tambah atau simpan perubahan
            return redirect()                                     // Jika tidak valid, alihkan kembali
                ->route('admin.categories.index')                 // Rute daftar kategori
                ->with('flash', ['Aksi tidak dikenal.', 'err']);  // Pesan error
        }

        $name = trim((string) $request->input('name', ''));                                                        // Membersihkan spasi nama kategori
        $description = trim((string) $request->input('description', ''));                                          // Membersihkan spasi deskripsi kategori
        $slugInput = trim((string) $request->input('slug', ''));                                                   // Mengambil input slug (atau tersembunyi saat edit)
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($slugInput !== '' ? $slugInput : $name)), '-');  // Membentuk slug URL yang aman

        if ($name === '' || mb_strlen($name) > 80 || $slug === '') {                            // Memvalidasi nama wajib dan panjangnya
            return redirect()                                                                   // Alihkan kembali dengan error
                ->route('admin.categories.index')                                               // Rute daftar kategori
                ->with('flash', ['Nama kategori wajib diisi (maksimal 80 karakter).', 'err']);  // Pesan error nama
        }
        if (mb_strlen($description) > 255) {                                   // Memvalidasi panjang maksimal deskripsi
            return redirect()                                                  // Alihkan kembali dengan error
                ->route('admin.categories.index')                              // Rute daftar kategori
                ->with('flash', ['Deskripsi maksimal 255 karakter.', 'err']);  // Pesan error deskripsi
        }

        $logo = $request->file('logo');                                                               // Mengambil file logo yang diunggah jika ada
        $ext = null;                                                                                  // Variabel penampung ekstensi file logo
        if ($logo) {                                                                                  // Jika ada file logo baru
            [$ext, $error] = $uploads->validateImage($logo, self::MAX_LOGO_BYTES, self::LOGO_TYPES);  // Validasi MIME dan ukuran logo
            if ($error) {                                                                             // Jika file logo tidak valid
                return redirect()                                                                     // Alihkan kembali dengan pesan error
                    ->route('admin.categories.index')                                                 // Rute daftar kategori
                    ->with('flash', ['Logo: ' . $error, 'err']);                                      // Pesan error logo
            }
        }

        try {                                                                         // Mencoba menyimpan kategori baru atau perubahan kategori
            if ($act === 'add') {                                                     // Jika aksi adalah menambah kategori baru
                $stored = $logo ? $uploads->store($logo, 'categories', $ext) : null;  // Simpan logo baru jika ada
                try {                                                                 // Mencoba menyisipkan baris kategori ke database
                    Category::create([                                                // Membuat record kategori baru
                        'name' => $name,                                              // Nama kategori
                        'slug' => $slug,                                              // Slug URL kategori
                        'description' => $description ?: null,                        // Deskripsi opsional
                        'icon' => 'tag',                                              // Ikon Bootstrap default
                        'logo_path' => $stored,                                       // Nama file logo tersimpan
                    ]);
                } catch (\Throwable $e) {                     // Jika gagal insert ke database
                    $uploads->delete('categories', $stored);  // Hapus file logo yang sudah terunggah
                    throw $e;                                 // Lempar ulang exception
                }
                return redirect()                                      // Alihkan kembali jika sukses
                    ->route('admin.categories.index')                  // Rute daftar kategori
                    ->with('flash', ['Kategori ditambahkan.', 'ok']);  // Pesan sukses tambah
            }

            $current = Category::find($id);                                 // Mencari kategori yang akan diperbarui
            if (!$current) {                                                // Jika kategori tidak ditemukan
                return redirect()                                           // Alihkan kembali dengan pesan error
                    ->route('admin.categories.index')                       // Rute daftar kategori
                    ->with('flash', ['Kategori tidak ditemukan.', 'err']);  // Pesan error tidak ditemukan
            }

            $oldLogo = $current->logo_path;                // Menyimpan nama logo lama sebelum diubah
            $current->name = $name;                        // Memperbarui nama kategori
            $current->slug = $slug;                        // Memperbarui slug kategori
            $current->description = $description ?: null;  // Memperbarui deskripsi kategori
            $current->save();                              // Menyimpan perubahan ke database

            if ($logo) {                                               // Jika ada logo baru yang diunggah
                $stored = $uploads->store($logo, 'categories', $ext);  // Simpan file logo baru
                if ($stored) {                                         // Jika penyimpanan berhasil
                    $current->logo_path = $stored;                     // Perbarui path logo di database
                    $current->save();                                  // Simpan ke database
                    $uploads->delete('categories', $oldLogo);          // Hapus file logo lama
                }
            } elseif ($request->boolean('remove_logo') && $oldLogo) {  // Jika admin mencentang hapus logo
                $current->logo_path = null;                            // Kosongkan kolom logo_path
                $current->save();                                      // Simpan ke database
                $uploads->delete('categories', $oldLogo);              // Hapus file logo lama dari disk
            }

            return redirect()                                                             // Alihkan kembali setelah selesai
                ->route('admin.categories.index')                                         // Rute daftar kategori
                ->with('flash', ['Kategori disimpan.', 'ok']);                            // Pesan sukses simpan
        } catch (QueryException $e) {                                                     // Menangkap error duplikasi nama atau slug unik di database
            return redirect()                                                             // Alihkan kembali dengan pesan error
                ->route('admin.categories.index')                                         // Rute daftar kategori
                ->with('flash', ['Nama atau slug sudah dipakai kategori lain.', 'err']);  // Pesan error duplikasi
        }
    }
}
