<?php
// Fungsi file: Menampilkan ringkasan statistik event pada halaman utama dashboard admin.

namespace App\Http\Controllers\Admin;  // Menentukan namespace controller admin

use App\Http\Controllers\Controller;  // Mengimpor controller dasar aplikasi
use App\Services\EventService;        // Mengimpor layanan statistik event

class DashboardController extends Controller  // Mendefinisikan controller dashboard admin
{
    public function index(EventService $events)  // Menampilkan kartu statistik dashboard admin
    {
        $s = $events->dashboardStats();  // Mengambil angka statistik event dari service

        return view('admin.dashboard', [              // Merender view dashboard admin
            'title' => 'Dashboard Admin',             // Judul halaman
            'cards' => [                              // Daftar kartu metrik yang ditampilkan
                'Total event' => $s['total'],         // Jumlah seluruh event aktif
                'Dipublikasikan' => $s['published'],  // Jumlah event yang sudah disetujui
                'Pending' => $s['pending'],           // Jumlah event menunggu pemeriksaan
                'Perlu revisi' => $s['revision'],     // Jumlah event yang dikembalikan untuk revisi
                'Ditolak' => $s['rejected'],          // Jumlah event yang ditolak
                'Akan datang' => $s['upcoming'],      // Jumlah event terbit yang belum berakhir
            ],
        ]);
    }
}
