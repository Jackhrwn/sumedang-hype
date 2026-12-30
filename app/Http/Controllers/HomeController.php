<?php
// Fungsi file: Mengelola tampilan halaman utama (Home) beserta pemuatan partial event berdasarkan kategori.

namespace App\Http\Controllers;  // Menentukan namespace controller aplikasi

use App\Services\EventService;    // Mengimpor layanan pengelolaan data event
use App\Services\ProfileService;  // Mengimpor layanan lokasi dan profil pengguna
use Illuminate\Http\Request;      // Mengimpor kelas Request HTTP Laravel

class HomeController extends Controller  // Mendefinisikan controller halaman Home
{
    public function index(Request $request, EventService $events, ProfileService $profiles)  // Menampilkan halaman beranda
    {
        $home = $events->home();                               // Mengambil daftar kategori dan bagian event beranda
        $location = $profiles->locationFor($request->user());  // Mengambil lokasi acuan dari profil pengguna yang login
        $near = $events->nearby($location, 6);                 // Mengambil maksimal 6 event terdekat berdasarkan lokasi pengguna

        return view('home', [                     // Mengembalikan view halaman beranda
            'title' => 'Home',                    // Judul halaman
            'categories' => $home['categories'],  // Daftar kategori aktif
            'sections' => $home['sections'],      // Bagian-bagian event (unggulan, terdekat, terbaru)
            'location' => $location,              // Data lokasi pengguna
            'near' => $near,                      // Daftar event terdekat dan mode pengurutan
        ]);
    }

    public function categoryPartial(Request $request, EventService $events)  // Mengembalikan HTML partial event berdasarkan filter kategori (AJAX)
    {
        $slug = trim((string) $request->query('cat', ''));  // Mengambil slug kategori dari query string
        $list = $events->browse(['cat' => $slug], 1);       // Mengambil daftar event halaman pertama sesuai kategori

        return response()                                             // Membuat respons HTTP
            ->view('partials.category-results', ['events' => $list])  // Merender view partial hasil kategori
            ->header('Cache-Control', 'no-store');                    // Mencegah browser menyimpan cache hasil AJAX
    }
}
