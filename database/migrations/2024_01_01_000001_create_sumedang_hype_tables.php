<?php
// Fungsi file: Migrasi database utama untuk membuat seluruh tabel SUMEDANG HYPE (users, categories, wilayah, events, favorit, review, laporan, profil, reset password).

use Illuminate\Database\Migrations\Migration;  // Mengimpor kelas dasar Migration Laravel
use Illuminate\Database\Schema\Blueprint;      // Mengimpor pendefinisi skema kolom tabel
use Illuminate\Support\Facades\Schema;         // Mengimpor facade Schema untuk cek dan buat tabel

return new class extends Migration  // Mengembalikan kelas migrasi anonim
{
    public function up(): void  // Membuat tabel-tabel aplikasi secara idempoten (hanya jika belum ada)
    {
        if (!Schema::hasTable('users')) {                                  // Cek keberadaan tabel users
            Schema::create('users', function (Blueprint $table) {          // Membuat tabel users
                $table->id();                                              // Primary key auto-increment
                $table->string('name', 100);                               // Nama lengkap pengguna
                $table->string('email', 190)->unique();                    // Email unik pengguna
                $table->string('password', 255);                           // Hash password pengguna
                $table->enum('role', ['user', 'admin'])->default('user');  // Role akun (user atau admin)
                $table->timestamps();                                      // Kolom created_at dan updated_at
                $table->softDeletes();                                     // Kolom deleted_at untuk soft delete akun
            });
        }

        if (!Schema::hasTable('categories')) {                          // Cek keberadaan tabel categories
            Schema::create('categories', function (Blueprint $table) {  // Membuat tabel categories
                $table->increments('id');                               // Primary key integer
                $table->string('name', 80);                             // Nama kategori
                $table->string('slug', 90)->unique();                   // Slug URL unik kategori
                $table->string('description', 255)->nullable();         // Deskripsi kategori opsional
                $table->string('icon', 40)->nullable();                 // Nama ikon Bootstrap default
                $table->string('logo_path', 255)->nullable();           // Nama file logo unggahan
                $table->boolean('is_active')->default(true);            // Status aktif kategori
                $table->timestamps();                                   // Kolom timestamps
            });
        }

        if (!Schema::hasTable('districts')) {                          // Cek keberadaan tabel districts
            Schema::create('districts', function (Blueprint $table) {  // Membuat tabel kecamatan Sumedang
                $table->unsignedInteger('id')->primary();              // ID wilayah tetap sebagai primary key
                $table->string('kode', 10)->unique();                  // Kode wilayah kecamatan
                $table->string('name', 60)->unique();                  // Nama kecamatan
            });
        }

        if (!Schema::hasTable('villages')) {                                        // Cek keberadaan tabel villages
            Schema::create('villages', function (Blueprint $table) {                // Membuat tabel desa/kelurahan Sumedang
                $table->increments('id');                                           // Primary key auto-increment
                $table->unsignedInteger('district_id');                             // Foreign key ke tabel districts
                $table->string('kode', 15)->nullable()->unique();                   // Kode wilayah desa
                $table->string('name', 80);                                         // Nama desa atau kelurahan
                $table->enum('type', ['desa', 'kelurahan'])->default('desa');       // Jenis wilayah
                $table->unique(['district_id', 'name'], 'uq_village');              // Nama desa unik dalam satu kecamatan
                $table->foreign('district_id')->references('id')->on('districts');  // Relasi ke tabel districts
            });
        }

        if (!Schema::hasTable('events')) {                                                                    // Cek keberadaan tabel events
            Schema::create('events', function (Blueprint $table) {                                            // Membuat tabel events
                $table->id();                                                                                 // Primary key event
                $table->foreignId('user_id')->constrained('users');                                           // ID pengguna pengaju event
                $table->unsignedInteger('category_id');                                                       // ID kategori event
                $table->string('title', 160);                                                                 // Judul event
                $table->string('slug', 190)->unique();                                                        // Slug URL unik event
                $table->text('description');                                                                  // Deskripsi lengkap event
                $table->string('poster_path', 255)->nullable();                                               // Nama file poster event
                $table->dateTime('start_at');                                                                 // Tanggal dan waktu mulai
                $table->dateTime('end_at');                                                                   // Tanggal dan waktu selesai
                $table->string('district', 80);                                                               // Nama kecamatan (atau "Online")
                $table->string('address', 255);                                                               // Alamat ringkas gabungan
                $table->unsignedInteger('district_id')->nullable();                                           // ID kecamatan referensi
                $table->unsignedInteger('village_id')->nullable();                                            // ID desa referensi
                $table->string('venue_name', 150)->nullable();                                                // Nama gedung/tempat
                $table->string('street', 150)->nullable();                                                    // Nama jalan
                $table->string('hamlet', 100)->nullable();                                                    // Nama dusun/kampung
                $table->string('rt_rw', 20)->nullable();                                                      // Nomor RT/RW
                $table->string('postal_code', 10)->nullable();                                                // Kode pos
                $table->string('maps_url', 500)->nullable();                                                  // Tautan Google Maps
                $table->decimal('latitude', 9, 6)->nullable();                                                // Koordinat lintang
                $table->decimal('longitude', 9, 6)->nullable();                                               // Koordinat bujur
                $table->enum('mode', ['offline', 'online'])->default('offline');                              // Mode acara
                $table->enum('price_type', ['free', 'paid'])->default('free');                                // Jenis biaya
                $table->decimal('price_amount', 12, 0)->nullable();                                           // Nominal harga jika berbayar
                $table->string('registration_url', 255)->nullable();                                          // Tautan pendaftaran
                $table->string('organizer_name', 120);                                                        // Nama penyelenggara
                $table->string('contact_info', 500)->nullable();                                              // Ringkasan kontak
                $table->string('contact_name', 100)->nullable();                                              // Nama narahubung
                $table->string('contact_phone', 20)->nullable();                                              // Nomor telepon/WA
                $table->string('contact_email', 190)->nullable();                                             // Email narahubung
                $table->string('contact_instagram', 40)->nullable();                                          // Akun Instagram
                $table->string('contact_social', 200)->nullable();                                            // Media sosial lain
                $table->string('contact_website', 200)->nullable();                                           // Website resmi
                $table->string('contact_note', 500)->nullable();                                              // Catatan kontak tambahan
                $table->enum('status', ['pending', 'revision', 'approved', 'rejected'])->default('pending');  // Status moderasi
                $table->boolean('is_featured')->default(false);                                               // Penanda event unggulan
                $table->boolean('is_demo')->default(false);                                                   // Penanda data demo
                $table->dateTime('published_at')->nullable();                                                 // Tanggal mulai tayang
                $table->timestamps();                                                                         // Kolom created_at dan updated_at
                $table->softDeletes();                                                                        // Kolom deleted_at untuk arsip event

                $table->foreign('category_id')->references('id')->on('categories');  // Relasi ke categories
                $table->foreign('district_id')->references('id')->on('districts');   // Relasi ke districts
                $table->foreign('village_id')->references('id')->on('villages');     // Relasi ke villages
                $table->index(['status', 'start_at']);                               // Indeks komposit status & tanggal mulai
                $table->index('category_id');                                        // Indeks kategori
                $table->index('district');                                           // Indeks nama kecamatan
            });
        }

        if (!Schema::hasTable('event_favorites')) {                                       // Cek keberadaan tabel event_favorites
            Schema::create('event_favorites', function (Blueprint $table) {               // Membuat tabel pivot favorit
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();    // ID pengguna
                $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();  // ID event
                $table->timestamp('created_at')->useCurrent();                            // Waktu difavoritkan
                $table->primary(['user_id', 'event_id']);                                 // Primary key gabungan agar unik per user-event
            });
        }

        if (!Schema::hasTable('event_reviews')) {                          // Cek keberadaan tabel event_reviews
            Schema::create('event_reviews', function (Blueprint $table) {  // Membuat tabel riwayat review admin
                $table->id();                                              // Primary key review
                $table->foreignId('event_id')->constrained('events');      // ID event yang diperiksa
                $table->foreignId('admin_id')->constrained('users');       // ID admin pemeriksa
                $table->string('status', 20);                              // Status keputusan
                $table->text('note')->nullable();                          // Catatan untuk pengaju
                $table->timestamp('created_at')->useCurrent();             // Waktu keputusan dibuat
            });
        }

        if (!Schema::hasTable('event_reports')) {                          // Cek keberadaan tabel event_reports
            Schema::create('event_reports', function (Blueprint $table) {  // Membuat tabel laporan event
                $table->id();                                              // Primary key laporan
                $table->foreignId('event_id')->constrained('events');      // ID event terlapor
                $table->foreignId('user_id')->constrained('users');        // ID pengguna pelapor
                $table->string('reason', 120);                             // Alasan laporan
                $table->text('description')->nullable();                   // Detail laporan
                $table->string('status', 20)->default('open');             // Status penanganan laporan
                $table->timestamps();                                      // Kolom timestamps
            });
        }

        if (!Schema::hasTable('event_report_photos')) {                                           // Cek keberadaan tabel event_report_photos
            Schema::create('event_report_photos', function (Blueprint $table) {                   // Membuat tabel foto bukti laporan
                $table->id();                                                                     // Primary key foto
                $table->foreignId('report_id')->constrained('event_reports')->cascadeOnDelete();  // ID laporan induk
                $table->string('file_path', 255);                                                 // Nama file foto bukti
                $table->timestamp('created_at')->useCurrent();                                    // Waktu unggah
            });
        }

        if (!Schema::hasTable('user_profiles')) {                                                  // Cek keberadaan tabel user_profiles
            Schema::create('user_profiles', function (Blueprint $table) {                          // Membuat tabel profil pengguna
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();  // ID pengguna sebagai primary & foreign key
                $table->string('photo_path', 255)->nullable();                                     // Nama file foto profil
                $table->string('phone', 20)->nullable();                                           // Nomor telepon/WA
                $table->string('birth_place', 80)->nullable();                                     // Tempat lahir
                $table->date('birth_date')->nullable();                                            // Tanggal lahir
                $table->enum('gender', ['L', 'P'])->nullable();                                    // Jenis kelamin
                $table->string('address', 255)->nullable();                                        // Alamat lengkap
                $table->unsignedInteger('district_id')->nullable();                                // ID kecamatan tempat tinggal
                $table->unsignedInteger('village_id')->nullable();                                 // ID desa tempat tinggal
                $table->string('maps_url', 500)->nullable();                                       // Tautan Google Maps
                $table->decimal('latitude', 9, 6)->nullable();                                     // Koordinat lintang
                $table->decimal('longitude', 9, 6)->nullable();                                    // Koordinat bujur
                $table->string('bio', 500)->nullable();                                            // Bio singkat
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();               // Waktu pembaruan terakhir

                $table->foreign('district_id')->references('id')->on('districts')->nullOnDelete();  // Relasi kecamatan
                $table->foreign('village_id')->references('id')->on('villages')->nullOnDelete();    // Relasi desa
            });
        }

        if (!Schema::hasTable('password_resets')) {                                     // Cek keberadaan tabel password_resets
            Schema::create('password_resets', function (Blueprint $table) {             // Membuat tabel token reset password
                $table->id();                                                           // Primary key token
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();  // ID pengguna pemilik token
                $table->char('token_hash', 64)->unique();                               // Hash SHA-256 token reset
                $table->dateTime('expires_at');                                         // Waktu kedaluwarsa token
                $table->dateTime('used_at')->nullable();                                // Waktu token dipakai
                $table->timestamp('created_at')->useCurrent();                          // Waktu pembuatan token
                $table->index('user_id');                                               // Indeks user_id untuk pengecekan batas per jam
            });
        }
    }

    public function down(): void  // Menghapus seluruh tabel dalam urutan terbalik untuk rollback migrasi
    {
        Schema::dropIfExists('password_resets');      // Hapus tabel password_resets
        Schema::dropIfExists('user_profiles');        // Hapus tabel user_profiles
        Schema::dropIfExists('event_report_photos');  // Hapus tabel event_report_photos
        Schema::dropIfExists('event_reports');        // Hapus tabel event_reports
        Schema::dropIfExists('event_reviews');        // Hapus tabel event_reviews
        Schema::dropIfExists('event_favorites');      // Hapus tabel event_favorites
        Schema::dropIfExists('events');               // Hapus tabel events
        Schema::dropIfExists('villages');             // Hapus tabel villages
        Schema::dropIfExists('districts');            // Hapus tabel districts
        Schema::dropIfExists('categories');           // Hapus tabel categories
        Schema::dropIfExists('users');                // Hapus tabel users
    }
};
