<?php
// Fungsi file: Mengelola daftar pengguna, perubahan role (user/admin), konfirmasi hapus akun, dan penghapusan akun oleh admin.

namespace App\Http\Controllers\Admin;  // Menentukan namespace controller admin

use App\Http\Controllers\Controller;  // Mengimpor controller dasar aplikasi
use App\Models\Event;                 // Mengimpor model Event
use App\Models\EventReport;           // Mengimpor model EventReport
use App\Models\User;                  // Mengimpor model User
use App\Models\UserProfile;           // Mengimpor model UserProfile
use App\Services\UploadService;       // Mengimpor layanan hapus file upload
use Illuminate\Http\Request;          // Mengimpor kelas Request HTTP
use Illuminate\Support\Facades\DB;    // Mengimpor facade DB untuk transaksi

class UserController extends Controller  // Mendefinisikan controller manajemen pengguna admin
{
    public function index()  // Menampilkan daftar pengguna terbaru
    {
        return view('admin.users', [                                                        // Merender view daftar pengguna
            'title' => 'Pengguna',                                                          // Judul halaman
            'rows' => User::with('profile')->orderByDesc('created_at')->limit(200)->get(),  // Mengambil maksimal 200 user beserta profilnya
            'primaryAdmin' => User::where('role', 'admin')->min('id'),                      // Mengambil ID admin utama (ID terkecil) untuk proteksi
        ]);
    }

    public function changeRole(Request $request)  // Mengubah role pengguna antara user dan admin
    {
        $actor = $request->user();                     // Mengambil admin yang sedang melakukan aksi
        $targetId = (int) $request->input('id', 0);    // Mengambil ID pengguna target
        $role = (string) $request->input('role', '');  // Mengambil role baru yang diminta
        $target = User::find($targetId);               // Mencari pengguna target

        if (!$target || !in_array($role, ['user', 'admin'], true)) {      // Memastikan target ada dan role valid
            return redirect()->route('admin.users.index')                 // Alihkan kembali ke daftar pengguna
                ->with('flash', ['Perubahan role tidak valid.', 'err']);  // Dengan pesan error
        }

        if ($actor->id === $target->id) {                                                  // Mencegah admin mengubah role akunnya sendiri
            return redirect()->route('admin.users.index')                                  // Alihkan kembali
                ->with('flash', ['Anda tidak dapat mengubah role akun sendiri.', 'err']);  // Pesan error proteksi diri
        }

        if ($target->role === 'admin' && $role === 'user') {                                         // Jika menurunkan role admin menjadi user biasa
            $primaryId = User::where('role', 'admin')->min('id');                                    // Mengambil ID admin utama
            if ($target->id === (int) $primaryId) {                                                  // Melindungi admin utama agar tidak bisa diturunkan
                return redirect()->route('admin.users.index')                                        // Alihkan kembali
                    ->with('flash', ['Admin utama dilindungi dan tidak dapat diturunkan.', 'err']);  // Pesan error proteksi
            }
            if (User::where('role', 'admin')->count() <= 1) {                   // Memastikan selalu tersisa minimal 1 admin
                return redirect()->route('admin.users.index')                   // Alihkan kembali
                    ->with('flash', ['Minimal harus ada satu admin.', 'err']);  // Pesan error minimal admin
            }
        }

        $target->role = $role;  // Menetapkan role baru
        $target->save();        // Menyimpan perubahan ke database

        return redirect()->route('admin.users.index')                                   // Mengalihkan kembali ke daftar pengguna
            ->with('flash', ['Role ' . $target->name . ' kini ' . $role . '.', 'ok']);  // Dengan pesan sukses
    }

    public function confirmDelete(Request $request, int $id)  // Menampilkan halaman konfirmasi penghapusan akun pengguna
    {
        $target = User::with('profile')->find($id);                 // Mencari pengguna target beserta profilnya
        if (!$target) {                                             // Jika pengguna tidak ditemukan
            return redirect()->route('admin.users.index')           // Alihkan kembali
                ->with('flash', ['Akun tidak ditemukan.', 'err']);  // Dengan pesan error
        }

        $blocked = $target->isAdmin() || $target->id === $request->user()->id;  // Memblokir penghapusan jika target admin atau diri sendiri

        return view('admin.user-delete', [                                                  // Merender view konfirmasi hapus akun
            'title' => 'Hapus Pengguna',                                                    // Judul halaman
            'target' => $target,                                                            // Data pengguna yang akan dihapus
            'eventsCount' => Event::withTrashed()->where('user_id', $target->id)->count(),  // Jumlah event milik user
            'reportsCount' => EventReport::where('user_id', $target->id)->count(),          // Jumlah laporan yang dibuat user
            'blocked' => $blocked,                                                          // Status apakah penghapusan diblokir
        ]);
    }

    public function destroy(Request $request, int $id, UploadService $uploads)  // Mengeksekusi penghapusan (soft delete + anonimisasi) akun pengguna
    {
        $actor = $request->user();                   // Mengambil admin yang melakukan aksi
        $target = User::with('profile')->find($id);  // Mencari pengguna target

        if (!$target) {                                                                                 // Jika pengguna tidak ditemukan
            return redirect()->route('admin.users.index')                                               // Alihkan kembali
                ->with('flash', ['Akun tidak ditemukan atau Anda tidak berhak menghapusnya.', 'err']);  // Pesan error
        }
        if ($actor->id === $target->id) {                                              // Mencegah hapus akun sendiri
            return redirect()->route('admin.users.index')                              // Alihkan kembali
                ->with('flash', ['Anda tidak dapat menghapus akun sendiri.', 'err']);  // Pesan error
        }
        if ($target->isAdmin()) {                          // Mencegah penghapusan langsung akun admin
            return redirect()->route('admin.users.index')  // Alihkan kembali
                ->with('flash', ['Akun admin tidak dapat dihapus langsung. Turunkan role menjadi user terlebih dahulu.', 'err']);  // Pesan error
        }

        $photo = $target->profile?->photo_path;  // Mengambil nama file foto profil sebelum profil dihapus

        DB::transaction(function () use ($target) {                          // Menjalankan penghapusan akun dan profil dalam transaksi
            $target->email = 'deleted-' . $target->id . '@deleted.invalid';  // Menganonimkan email agar email lama bisa didaftar ulang
            $target->password = '!';                                         // Mengunci password agar tidak bisa dipakai login
            $target->save();                                                 // Menyimpan perubahan akun
            $target->delete();                                               // Melakukan soft delete pada record user

            UserProfile::where('user_id', $target->id)->delete();  // Menghapus data profil pengguna
        });

        $uploads->delete('profiles', $photo);  // Menghapus file foto profil dari disk jika ada

        return redirect()->route('admin.users.index')                                 // Mengalihkan kembali ke daftar pengguna
            ->with('flash', ['Akun ' . $target->name . ' berhasil dihapus.', 'ok']);  // Dengan pesan sukses
    }
}
