# SUMEDANG HYPE

> **Your City, Your Events.** — Platform informasi event Kabupaten Sumedang yang terorganisasi dan terverifikasi oleh admin.

![Dokumentasi Website SUMEDANG HYPE](docs/demo.gif)

---

## 1. Penjelasan Awal Website

**SUMEDANG HYPE** adalah aplikasi web berbasis **Laravel 10** (PHP `^8.1`) dan **MySQL** (`db_smdhype`) yang berfungsi sebagai pusat informasi acara/event di Kabupaten Sumedang. Website ini mempertemukan penyelenggara acara (komunitas, kampus, organisasi, UMKM, maupun instansi) dengan masyarakat Sumedang yang ingin mencari konser, seminar, bazar, kegiatan olahraga, acara budaya, hingga kegiatan sosial.

Seluruh event yang tampil di halaman publik melewati proses kurasi dan verifikasi oleh admin, dilengkapi dengan dukungan data wilayah resmi Kabupaten Sumedang (kecamatan dan desa/kelurahan), pemetaan lokasi via tautan Google Maps, serta fitur kalender jadwal event.

---

## 2. Janji Layanan (Komitmen Platform)

Berdasarkan implementasi kode program, SUMEDANG HYPE berkomitmen memberikan pengalaman berikut:

1. **Informasi Terverifikasi & Terorganisasi**
   - Setiap pengajuan event berstatus awal `pending` dan hanya tayang ke publik (`published`) setelah disetujui (`approved`) oleh admin melalui antrean verifikasi.
   - Jika event yang sudah tayang (`approved`) diubah oleh pengaju, event otomatis disembunyikan sementara dari publik untuk ditinjau ulang oleh admin.
2. **Pencarian & Penjelajahan Cepat**
   - Filter kategori langsung di beranda secara dinamis (AJAX via `/events/category`) maupun di halaman **Jelajahi Event** (`/events`).
   - Penyaringan lengkap berdasarkan kata kunci (judul/deskripsi), kategori, tanggal pelaksanaan, kecamatan di Kabupaten Sumedang, harga (`Gratis`/`Berbayar`), mode acara (`Online`/`Offline`), serta pengurutan (`Terdekat` atau `Terbaru`).
   - Tampilan **Kalender Event** (`/events/calendar`) untuk melihat jadwal acara per bulan dan per tanggal.
3. **Rekomendasi Event Terdekat Berbasis Profil**
   - Pengguna yang login dan melengkapi kecamatan atau tautan Google Maps pada halaman **Profil** (`/profile`) akan mendapatkan urutan **Event Terdekat** di beranda berdasarkan kecocokan kecamatan maupun perhitungan koordinat (`ProfileService`, `MapsLinkParser`, dan `EventService::nearby`).
4. **Ruang Partisipasi Komunitas**
   - Pengguna terdaftar dapat mengajukan event sendiri, memantau status verifikasi, melakukan revisi bila diminta admin, menyimpan event ke daftar **Favorit**, dan melaporkan event bermasalah beserta maksimal 3 foto bukti (maksimal 2 MB/foto, dibatasi 3 laporan per jam per pengguna).
5. **Keamanan Akun & Data**
   - Proteksi brute-force pada login (penguncian sementara selama 5 menit setelah 5 kali percobaan gagal), regenerasi sesi, proteksi CSRF, serta validasi berkas gambar unggahan melalui `UploadService`.

---

## 3. Penjelasan Alur Aplikasi

### A. Alur Pengunjung Publik
1. Pengunjung membuka **Beranda** (`/`) yang menampilkan banner pencarian, pemilih kategori AJAX, **Pilihan Event** (unggulan), **Event Terdekat**, **Baru Ditambahkan**, dan ajakan mengajukan event.
2. Pengunjung dapat mencari event atau membuka **Jelajahi Event** (`/events`) untuk menyaring acara, atau membuka **Kalender** (`/events/calendar`) untuk melihat jadwal bulanan.
3. Mengklik salah satu kartu event akan membuka **Detail Event** (`/events/{slug}`) yang memuat poster, jadwal, lokasi lengkap (kecamatan, desa, gedung, alamat, tautan Google Maps), biaya, penyelenggara, kontak, serta event terkait.

### B. Alur Pengguna Terdaftar (`auth`)
1. Pengunjung mendaftar di `/register` atau masuk di `/login` (tersedia juga fitur lupa/reset password di `/forgot-password` dan `/reset-password`).
2. Di halaman **Profil Saya** (`/profile`), pengguna dapat memperbarui data diri, alamat wilayah Sumedang, tautan Google Maps, serta mengunggah foto profil dengan fitur crop (`POST /profile/photo`).
3. Pada halaman detail event, pengguna dapat menandai event sebagai **Favorit** (`POST /favorites/toggle`) yang tersimpan di `/favorites`, atau mengirim **Laporan Event** (`POST /events/{event}/report`).
4. Untuk mempublikasikan acara, pengguna membuka **Ajukan Event** (`/submissions/create`), mengisi formulir lengkap (judul, kategori, jadwal, wilayah/mode, biaya, poster, penyelenggara, kontak), lalu mengirim pengajuan (`POST /submissions`).
5. Status pengajuan dapat dipantau di **Pengajuan Saya** (`/submissions`) dan dapat diubah/direvisi melalui `/submissions/{id}/edit`:
   - `pending` → menunggu pemeriksaan admin.
   - `revision` → dikembalikan admin dengan catatan revisi untuk diperbaiki pengaju.
   - `approved` → disetujui dan tayang di publik.
   - `rejected` → ditolak oleh admin.

### C. Alur Panel Admin (`auth` + `admin`)
1. Admin yang masuk otomatis diarahkan ke **Dashboard Admin** (`/admin`) yang menampilkan ringkasan statistik: *Total event*, *Dipublikasikan*, *Pending*, *Perlu revisi*, *Ditolak*, dan *Akan datang*.
2. **Verifikasi Event** (`/admin/reviews` & `/admin/reviews/{id}`): admin memeriksa detail pengajuan dan mengambil keputusan sesuai transisi status di `EventService::TRANSITIONS`:
   - Dari `pending`: **Setujui** (`approve`), **Minta Revisi** (`revision`), atau **Tolak** (`reject`).
   - Dari `revision`: **Tolak** (`reject`).
   - Dari `rejected`: **Tinjau Ulang** (`reopen`) untuk dikembalikan ke antrean `pending`.
3. **Semua Event** (`/admin/events`): menandai event sebagai unggulan (`is_featured`), mengarsipkan (soft delete), atau memulihkan event.
4. **Kategori** (`/admin/categories`): menambah, mengubah, mengunggah logo kategori, dan mengaktifkan/menonaktifkan kategori.
5. **Pengguna** (`/admin/users`): mengubah peran pengguna (`user` / `admin`) serta menghapus akun pengguna dengan halaman konfirmasi.
6. **Laporan Event** (`/admin/reports`): meninjau laporan dari pengguna beserta foto bukti, lalu menandai laporan selesai (`done`) atau langsung mengarsipkan event terlapor (`archive`).

---

## 4. Struktur Folder

```text
sumedang-hype/
├── app/
│   ├── Console/
│   │   └── Kernel.php
│   ├── Exceptions/
│   │   └── Handler.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── CategoryController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── EventController.php
│   │   │   │   ├── ReportController.php
│   │   │   │   ├── ReviewController.php
│   │   │   │   └── UserController.php
│   │   │   ├── AuthController.php
│   │   │   ├── Controller.php
│   │   │   ├── EventController.php
│   │   │   ├── FavoriteController.php
│   │   │   ├── HomeController.php
│   │   │   ├── PasswordResetController.php
│   │   │   ├── ProfileController.php
│   │   │   └── SubmissionController.php
│   │   ├── Middleware/
│   │   │   ├── EnsureAdmin.php
│   │   │   ├── SecurityHeaders.php
│   │   │   └── ... (middleware standar Laravel)
│   │   └── Kernel.php
│   ├── Mail/
│   │   └── PasswordResetMail.php
│   ├── Models/
│   │   ├── Category.php
│   │   ├── District.php
│   │   ├── Event.php
│   │   ├── EventReport.php
│   │   ├── EventReportPhoto.php
│   │   ├── EventReview.php
│   │   ├── PasswordReset.php
│   │   ├── User.php
│   │   ├── UserProfile.php
│   │   └── Village.php
│   ├── Providers/
│   ├── Services/
│   │   ├── EventService.php
│   │   ├── MapsLinkParser.php
│   │   ├── ProfileService.php
│   │   ├── RegionService.php
│   │   └── UploadService.php
│   └── Support/
│       └── helpers.php
├── bootstrap/
├── config/
├── database/
│   ├── migrations/
│   │   └── 2024_01_01_000001_create_sumedang_hype_tables.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── wilayah_sumedang.sql
├── docs/
│   └── demo.gif                  # Dokumentasi visual alur website dalam bentuk GIF
├── public/
│   ├── css/
│   │   ├── features.css
│   │   └── style.css
│   ├── images/
│   │   ├── logo.gif
│   │   └── placeholder.svg
│   ├── js/
│   │   ├── app.js
│   │   ├── cropper.js
│   │   └── features.js
│   └── uploads/
│       ├── categories/
│       ├── posters/
│       ├── profiles/
│       └── reports/
├── resources/
│   └── views/
│       ├── admin/                # Tampilan panel admin (dashboard, reviews, events, categories, users, reports, profile)
│       ├── auth/                 # Tampilan login, register, logout, forgot & reset password
│       ├── emails/               # Template email reset password
│       ├── events/               # Tampilan jelajah event, detail event, kalender, dan 404 event
│       ├── favorites/            # Tampilan daftar event favorit
│       ├── layouts/              # Layout utama (app.blade.php) & layout admin (admin.blade.php)
│       ├── partials/             # Komponen reusable (alert, event-card, category-results, event-form-fields, profile-form)
│       ├── profile/              # Tampilan profil pengguna
│       ├── submissions/          # Tampilan daftar, buat, dan edit pengajuan event
│       └── home.blade.php        # Halaman beranda utama
├── routes/
│   ├── console.php
│   └── web.php                   # Seluruh definisi rute publik, auth, dan panel admin
├── storage/
├── .env.example
├── artisan
└── composer.json
```

---

## 5. Cara Menjalankan Proyek Secara Lokal

1. Pastikan **PHP >= 8.1**, **Composer**, dan **MySQL** sudah terpasang.
2. Instal dependensi PHP:
   ```bash
   composer install
   ```
3. Salin file `.env.example` menjadi `.env`, sesuaikan konfigurasi database (`DB_DATABASE=db_smdhype`, `DB_USERNAME`, `DB_PASSWORD`), lalu generate app key:
   ```bash
   php artisan key:generate
   ```
4. Jalankan migrasi dan seeder (untuk mengisi 8 kategori awal dan data wilayah Kecamatan/Desa Kabupaten Sumedang):
   ```bash
   php artisan migrate --seed
   ```
5. Jalankan server pengembangan lokal:
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.
