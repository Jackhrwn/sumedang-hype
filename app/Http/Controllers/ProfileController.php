<?php
// Fungsi file: Mengelola halaman profil pengguna dan admin serta pembaruan foto profil via cropper AJAX.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use App\Services\ProfileService;  // Mengimpor layanan pengelolaan data profil
use Illuminate\Http\Request;      // Mengimpor kelas Request HTTP

class ProfileController extends Controller  // Mendefinisikan controller halaman profil
{
    public function index(Request $request, ProfileService $profiles)  // Menampilkan halaman profil pengguna biasa
    {
        $user = $request->user();  // Mengambil data pengguna yang login

        return view('profile.index', [                               // Merender view profil pengguna
            'title' => 'Profil Saya',                                // Judul halaman
            'values' => $profiles->get($user),                       // Mengambil gabungan data akun dan profil
            'errorsList' => [],                                      // Daftar error awal kosong
            'regions' => $profiles->regionTree(),                    // Data kecamatan dan desa Sumedang
            'roleLabel' => $user->isAdmin() ? 'Admin' : 'Pengguna',  // Label peran akun
        ]);
    }

    public function update(Request $request, ProfileService $profiles)  // Memproses pembaruan profil pengguna biasa
    {
        $user = $request->user();  // Mengambil data pengguna yang login
        [$values, $errors] = $profiles->update($user, $request->except(['_token', 'photo']), $request->file('photo'));  // Validasi dan simpan profil

        if (!$errors) {                                                // Jika tidak ada error validasi
            return redirect()                                          // Alihkan kembali ke halaman profil
                ->route('profile.index')                               // Rute profil pengguna
                ->with('flash', ['Profil berhasil disimpan.', 'ok']);  // Dengan pesan sukses
        }

        return view('profile.index', [                               // Jika ada error, tampilkan kembali form profil
            'title' => 'Profil Saya',                                // Judul halaman
            'values' => $values + $profiles->get($user),             // Menggabungkan input terbaru dan data lama
            'errorsList' => $errors,                                 // Daftar pesan error
            'regions' => $profiles->regionTree(),                    // Data wilayah Sumedang
            'roleLabel' => $user->isAdmin() ? 'Admin' : 'Pengguna',  // Label peran akun
        ]);
    }

    public function adminIndex(Request $request, ProfileService $profiles)  // Menampilkan halaman profil di panel admin
    {
        $user = $request->user();  // Mengambil data admin yang login

        return view('admin.profile', [             // Merender view profil admin
            'title' => 'Profil Admin',             // Judul halaman
            'values' => $profiles->get($user),     // Data profil admin saat ini
            'errorsList' => [],                    // Daftar error awal kosong
            'regions' => $profiles->regionTree(),  // Data wilayah Sumedang
            'roleLabel' => 'Admin',                // Label peran admin
        ]);
    }

    public function adminUpdate(Request $request, ProfileService $profiles)  // Memproses pembaruan profil admin
    {
        $user = $request->user();  // Mengambil data admin yang login
        [$values, $errors] = $profiles->update($user, $request->except(['_token', 'photo']), $request->file('photo'));  // Validasi dan simpan profil admin

        if (!$errors) {                                                // Jika tidak ada error
            return redirect()                                          // Alihkan kembali ke halaman profil admin
                ->route('admin.profile')                               // Rute profil admin
                ->with('flash', ['Profil berhasil disimpan.', 'ok']);  // Dengan pesan sukses
        }

        return view('admin.profile', [                    // Jika ada error, tampilkan kembali form profil admin
            'title' => 'Profil Admin',                    // Judul halaman
            'values' => $values + $profiles->get($user),  // Menggabungkan input dengan data tersimpan
            'errorsList' => $errors,                      // Daftar error validasi
            'regions' => $profiles->regionTree(),         // Data wilayah Sumedang
            'roleLabel' => 'Admin',                       // Label peran admin
        ]);
    }

    public function updatePhoto(Request $request, ProfileService $profiles)  // Memproses unggah foto profil hasil crop (AJAX JSON)
    {
        [$ok, $message] = $profiles->updatePhoto($request->user(), $request->file('photo'));  // Memvalidasi dan menyimpan foto profil baru

        return response()                                                  // Mengembalikan respons JSON
            ->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422)  // Status 200 jika berhasil, 422 jika gagal validasi
            ->header('Cache-Control', 'no-store');                         // Mencegah caching respons JSON
    }
}
