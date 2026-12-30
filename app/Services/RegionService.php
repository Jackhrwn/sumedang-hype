<?php
// Fungsi file: Mengambil dan memvalidasi data wilayah administrasi (kecamatan dan desa/kelurahan) di Kabupaten Sumedang.

namespace App\Services;  // Menentukan namespace layanan aplikasi

use App\Models\District;  // Mengimpor model kecamatan
use App\Models\Village;   // Mengimpor model desa/kelurahan

class RegionService  // Mendefinisikan service wilayah Sumedang
{
    public function districts()  // Mengambil seluruh daftar kecamatan urut abjad
    {
        return District::orderBy('name')->get();  // Query semua kecamatan urut nama
    }

    public function tree(): array  // Menyusun struktur pohon kecamatan beserta daftar desa di dalamnya untuk dropdown bertingkat
    {
        return District::with(['villages' => fn ($q) => $q->orderBy('name')])  // Eager-load desa yang sudah diurutkan abjad
            ->orderBy('name')                                                  // Urutkan kecamatan berdasarkan nama
            ->get()                                                            // Eksekusi query
            ->map(fn (District $d) => [                                        // Petakan tiap kecamatan ke array ringkas
                'id' => (int) $d->id,                                          // ID kecamatan
                'name' => $d->name,                                            // Nama kecamatan
                'villages' => $d->villages->map(fn (Village $v) => [           // Petakan daftar desa di kecamatan tersebut
                    'id' => (int) $v->id,                                      // ID desa
                    'name' => $v->name,                                        // Nama desa/kelurahan
                    'type' => $v->type,                                        // Tipe wilayah (desa/kelurahan)
                ])->values()->all(),                                           // Reset indeks array desa
            ])->values()->all();                                               // Reset indeks array kecamatan
    }

    /**
     * Memastikan kecamatan ada di data Kabupaten Sumedang dan desa milik kecamatan tersebut.
     * Hasil: [District|null, Village|null, string|null].
     */
    public function resolve(?int $districtId, ?int $villageId, bool $required): array  // Memvalidasi kecocokan ID kecamatan dan desa Sumedang
    {
        if (!$districtId && !$villageId) {                                                                        // Jika keduanya tidak diisi
            return [null, null, $required ? 'Pilih kecamatan dan desa/kelurahan di Kabupaten Sumedang.' : null];  // Wajib jika parameter $required bernilai true
        }

        $district = $districtId ? District::find($districtId) : null;                                        // Mencari kecamatan di database
        if (!$district) {                                                                                    // Jika kecamatan tidak ditemukan di data Sumedang
            return [null, null, 'Lokasi harus berada di Kabupaten Sumedang: pilih kecamatan dari daftar.'];  // Tolak lokasi luar Sumedang
        }

        $village = $villageId ? Village::find($villageId) : null;                                      // Mencari desa/kelurahan di database
        if ($villageId && !$village) {                                                                 // Jika ID desa dikirim tetapi tidak ditemukan
            return [$district, null, 'Desa/kelurahan tidak ditemukan pada data Kabupaten Sumedang.'];  // Pesan error desa tidak ditemukan
        }
        if ($village && (int) $village->district_id !== (int) $district->id) {                       // Jika desa bukan bagian dari kecamatan terpilih
            return [$district, null, 'Desa/kelurahan tidak sesuai dengan kecamatan yang dipilih.'];  // Pesan error ketidaksesuaian wilayah
        }
        if (!$village && $required) {                                                                  // Jika desa wajib dipilih tetapi masih kosong
            return [$district, null, 'Pilih desa/kelurahan pada kecamatan ' . $district->name . '.'];  // Pesan error wajib pilih desa
        }

        return [$district, $village, null];  // Kembalikan model kecamatan, desa, dan tanpa error
    }
}
