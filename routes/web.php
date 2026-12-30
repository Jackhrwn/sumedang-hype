<?php
// Fungsi file: Mendefinisikan seluruh pemetaan URL (routing) aplikasi web SUMEDANG HYPE, baik publik, pengguna login, maupun panel admin.

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;    // Mengimpor controller kategori admin dengan alias
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;  // Mengimpor controller dashboard admin dengan alias
use App\Http\Controllers\Admin\EventController as AdminEventController;          // Mengimpor controller manajemen event admin dengan alias
use App\Http\Controllers\Admin\ReportController as AdminReportController;        // Mengimpor controller laporan admin dengan alias
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;        // Mengimpor controller verifikasi admin dengan alias
use App\Http\Controllers\Admin\UserController as AdminUserController;            // Mengimpor controller pengguna admin dengan alias
use App\Http\Controllers\AuthController;                                         // Mengimpor controller login, daftar, dan logout
use App\Http\Controllers\EventController;                                        // Mengimpor controller event publik dan laporan
use App\Http\Controllers\FavoriteController;                                     // Mengimpor controller event favorit pengguna
use App\Http\Controllers\HomeController;                                         // Mengimpor controller halaman beranda
use App\Http\Controllers\PasswordResetController;                                // Mengimpor controller lupa dan reset password
use App\Http\Controllers\ProfileController;                                      // Mengimpor controller profil pengguna dan admin
use App\Http\Controllers\SubmissionController;                                   // Mengimpor controller pengajuan event pengguna
use Illuminate\Support\Facades\Route;                                            // Mengimpor facade Route Laravel

// Halaman publik
Route::get('/', [HomeController::class, 'index'])->name('home');                                      // Halaman beranda utama
Route::get('/events', [EventController::class, 'index'])->name('events.index');                       // Halaman jelajah dan filter event
Route::get('/events/category', [HomeController::class, 'categoryPartial'])->name('events.category');  // Endpoint partial AJAX kategori di Home
Route::get('/events/calendar', [EventController::class, 'calendar'])->name('events.calendar');        // Halaman kalender jadwal event
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');                  // Halaman detail event berdasarkan slug
Route::post('/events/{event}/report', [EventController::class, 'report'])                             // Endpoint kirim laporan event (harus login)
    ->middleware('auth')                                                                              // Wajib terautentikasi
    ->whereNumber('event')                                                                            // Parameter event harus angka ID
    ->name('events.report');                                                                          // Nama rute laporan event

// Autentikasi
Route::middleware('guest')->group(function () {                                                       // Grup rute yang hanya boleh diakses saat belum login
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');                        // Halaman form login
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');                   // Proses submit login
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');               // Halaman form pendaftaran
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');            // Proses submit pendaftaran
});

Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');    // Halaman form lupa password
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');  // Proses kirim email tautan reset
Route::get('/reset-password', [PasswordResetController::class, 'showReset'])->name('password.reset');        // Halaman form atur ulang password
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');          // Proses simpan password baru

Route::get('/logout', [AuthController::class, 'showLogout'])->name('logout.confirm');                        // Halaman konfirmasi keluar (fallback non-JS)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');                                   // Proses keluar dari sesi login

// Fitur pengguna login
Route::middleware('auth')->group(function () {                                                               // Grup rute yang mewajibkan pengguna sudah login
    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');                 // Halaman daftar event favorit saya
    Route::post('/favorites/toggle', [FavoriteController::class, 'toggle'])->name('favorites.toggle');       // Proses tambah/hapus event favorit

    Route::get('/submissions', [SubmissionController::class, 'index'])->name('submissions.index');           // Halaman daftar pengajuan event saya
    Route::get('/submissions/create', [SubmissionController::class, 'create'])->name('submissions.create');  // Halaman form ajukan event baru
    Route::post('/submissions', [SubmissionController::class, 'store'])->name('submissions.store');          // Proses simpan pengajuan event baru
    Route::get('/submissions/{id}/edit', [SubmissionController::class, 'edit'])                              // Halaman edit pengajuan event milik sendiri
        ->whereNumber('id')                                                                                  // Parameter id harus berupa angka
        ->name('submissions.edit');                                                                          // Nama rute edit pengajuan
    Route::post('/submissions/{id}', [SubmissionController::class, 'update'])                                // Proses simpan revisi pengajuan event
        ->whereNumber('id')                                                                                  // Parameter id harus berupa angka
        ->name('submissions.update');                                                                        // Nama rute update pengajuan

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');               // Halaman profil saya
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');            // Proses simpan perubahan profil saya
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');  // Endpoint unggah foto profil hasil crop (AJAX)
});

// Panel Admin
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {  // Grup rute khusus admin berawalan /admin
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');         // Halaman statistik dashboard admin

    Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');     // Halaman antrean verifikasi pengajuan event
    Route::get('/reviews/{id}', [AdminReviewController::class, 'show'])                         // Halaman pratinjau detail lengkap pengajuan event untuk admin
        ->whereNumber('id')                                                                     // Parameter id harus angka
        ->name('reviews.show');                                                                 // Nama rute detail verifikasi event
    Route::post('/reviews', [AdminReviewController::class, 'decide'])->name('reviews.decide');  // Proses keputusan setujui/revisi/tolak event

    Route::get('/events', [AdminEventController::class, 'index'])->name('events.index');     // Halaman daftar semua event aktif dan arsip
    Route::post('/events', [AdminEventController::class, 'action'])->name('events.action');  // Proses aksi unggulan/arsip/pulihkan event

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');     // Halaman kelola kategori event
    Route::post('/categories', [AdminCategoryController::class, 'handle'])->name('categories.handle');  // Proses tambah/ubah/toggle kategori

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');            // Halaman daftar pengguna
    Route::post('/users/role', [AdminUserController::class, 'changeRole'])->name('users.role');  // Proses ubah role user/admin
    Route::get('/users/{id}/delete', [AdminUserController::class, 'confirmDelete'])              // Halaman konfirmasi hapus akun pengguna
        ->whereNumber('id')                                                                      // Parameter id harus angka
        ->name('users.delete');                                                                  // Nama rute konfirmasi hapus user
    Route::post('/users/{id}/delete', [AdminUserController::class, 'destroy'])                   // Proses hapus akun pengguna
        ->whereNumber('id')                                                                      // Parameter id harus angka
        ->name('users.destroy');                                                                 // Nama rute eksekusi hapus user

    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');       // Halaman daftar laporan pelanggaran event
    Route::post('/reports', [AdminReportController::class, 'resolve'])->name('reports.resolve');  // Proses tandai selesai atau arsipkan event

    Route::get('/profile', [ProfileController::class, 'adminIndex'])->name('profile');           // Halaman profil admin
    Route::post('/profile', [ProfileController::class, 'adminUpdate'])->name('profile.update');  // Proses simpan profil admin
});
