<?php
// Fungsi file: Mengisi data awal database (8 kategori default dan seluruh kecamatan/desa Kabupaten Sumedang dari wilayah_sumedang.sql).

namespace Database\Seeders;  // Menentukan namespace seeder database

use App\Models\Category;            // Mengimpor model Category
use Illuminate\Database\Seeder;     // Mengimpor kelas dasar Seeder Laravel
use Illuminate\Support\Facades\DB;  // Mengimpor facade DB untuk menjalankan SQL mentah

class DatabaseSeeder extends Seeder  // Mendefinisikan seeder utama aplikasi
{
    public function run(): void  // Menjalankan pengisian data awal secara idempoten
    {
        $categories = [                                                                               // Daftar 8 kategori event awal SUMEDANG HYPE
            ['name' => 'Musik & Hiburan', 'slug' => 'musik-hiburan', 'icon' => 'music-note-beamed'],  // Kategori musik
            ['name' => 'Kampus & Edukasi', 'slug' => 'kampus-edukasi', 'icon' => 'mortarboard'],      // Kategori edukasi
            ['name' => 'Komunitas', 'slug' => 'komunitas', 'icon' => 'people'],                       // Kategori komunitas
            ['name' => 'Olahraga', 'slug' => 'olahraga', 'icon' => 'trophy'],                         // Kategori olahraga
            ['name' => 'Budaya', 'slug' => 'budaya', 'icon' => 'flower1'],                            // Kategori budaya
            ['name' => 'Lifestyle & UMKM', 'slug' => 'lifestyle-umkm', 'icon' => 'shop'],             // Kategori UMKM
            ['name' => 'Pariwisata', 'slug' => 'pariwisata', 'icon' => 'geo-alt'],                    // Kategori pariwisata
            ['name' => 'Sosial & Relawan', 'slug' => 'sosial-relawan', 'icon' => 'heart'],            // Kategori sosial
        ];

        foreach ($categories as $cat) {                               // Menyisipkan kategori jika slug-nya belum ada
            Category::firstOrCreate(['slug' => $cat['slug']], $cat);  // Mencegah duplikasi saat seeder dijalankan ulang
        }

        $sqlFile = database_path('seeders/wilayah_sumedang.sql');                         // Lokasi berkas SQL data kecamatan dan desa Sumedang
        if (is_file($sqlFile)) {                                                          // Jika berkas SQL tersedia
            $sql = preg_replace('/--[^\n]*/', '', (string) file_get_contents($sqlFile));  // Menghapus komentar SQL satu baris
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {      // Memecah per pernyataan SQL yang dipisah titik koma
                if (!preg_match('/^USE\b/i', $stmt)) {                                    // Melewati perintah USE database agar memakai koneksi aktif
                    DB::unprepared($stmt);                                                // Menjalankan pernyataan SQL INSERT/CREATE
                }
            }
        }
    }
}
