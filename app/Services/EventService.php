<?php
// Fungsi file: Layanan inti pengelolaan event (query publik, filter jelajah, kalender, event terdekat, pengajuan, revisi, statistik, dan moderasi admin).

namespace App\Services;  // Menentukan namespace layanan aplikasi

use App\Models\Category;                      // Mengimpor model Category
use App\Models\Event;                         // Mengimpor model Event
use App\Models\EventReview;                   // Mengimpor model EventReview
use Illuminate\Database\Eloquent\Builder;     // Mengimpor query builder Eloquent
use Illuminate\Database\Eloquent\Collection;  // Mengimpor koleksi Eloquent
use Illuminate\Http\UploadedFile;             // Mengimpor kelas file unggahan HTTP
use Illuminate\Support\Facades\DB;            // Mengimpor facade DB untuk transaksi

class EventService  // Mendefinisikan service pengelolaan event
{
    public const PER_PAGE = 12;               // Jumlah event yang ditampilkan per halaman jelajah
    public const MAX_POSTER_BYTES = 2097152;  // Batas ukuran maksimal file poster (2 MB)

    public const TRANSITIONS = [                         // Peta transisi status moderasi yang diizinkan untuk admin
        'pending' => ['approve', 'revision', 'reject'],  // Dari pending dapat disetujui, diminta revisi, atau ditolak
        'revision' => ['reject'],                        // Dari revisi dapat ditolak oleh admin
        'rejected' => ['reopen'],                        // Dari ditolak dapat dibuka ulang ke antrean pending
        'approved' => [],                                // Status disetujui tidak punya transisi moderasi langsung
    ];

    public function __construct(         // Menyuntikkan service wilayah, parser Google Maps, dan upload gambar
        private RegionService $regions,  // Service wilayah Sumedang
        private MapsLinkParser $maps,    // Service pengurai link Google Maps
        private UploadService $uploads   // Service penyimpanan gambar
    ) {
    }

    public function publishedQuery(array $f = [], string $order = 'start'): Builder  // Menyusun query dasar event yang sudah terbit beserta filternya
    {
        $query = Event::query()               // Memulai query pada model Event
            ->published()                     // Hanya event berstatus approved dan sudah waktunya tayang
            ->with(['category', 'village']);  // Memuat relasi kategori dan desa untuk efisiensi tampilan

        $equals = [                          // Peta filter pencocokan nilai persis (kolom = nilai)
            'id' => 'id',                    // Filter ID event
            'slug' => 'slug',                // Filter slug URL event
            'district' => 'district',        // Filter nama kecamatan
            'district_id' => 'district_id',  // Filter ID kecamatan
            'price' => 'price_type',         // Filter jenis biaya (free/paid)
            'mode' => 'mode',                // Filter mode acara (online/offline)
            'category_id' => 'category_id',  // Filter ID kategori
        ];
        foreach ($equals as $key => $column) {     // Menerapkan setiap filter kesamaan jika nilainya tidak kosong
            if (($f[$key] ?? '') !== '') {         // Cek keberadaan nilai filter
                $query->where($column, $f[$key]);  // Tambahkan klausa WHERE
            }
        }

        if (!empty($f['cat'])) {                                                        // Filter berdasarkan slug kategori
            $slug = (string) $f['cat'];                                                 // Ambil slug kategori
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $slug));  // Saring melalui relasi category
        }
        if (!empty($f['q'])) {                                 // Filter pencarian kata kunci teks
            $like = '%' . $f['q'] . '%';                       // Pola LIKE untuk pencarian parsial
            $query->where(function (Builder $q) use ($like) {  // Kelompokkan kondisi OR dalam tanda kurung
                $q->where('title', 'like', $like)              // Cari pada judul event
                    ->orWhere('description', 'like', $like);   // Atau pada deskripsi event
            });
        }
        if (!empty($f['date'])) {                       // Filter event yang berlangsung pada tanggal tertentu
            $date = $f['date'];                         // Tanggal target (YYYY-MM-DD)
            $query->whereDate('start_at', '<=', $date)  // Mulai pada atau sebelum tanggal tersebut
                ->whereDate('end_at', '>=', $date);     // Dan berakhir pada atau setelah tanggal tersebut
        }
        if (!empty($f['featured'])) {            // Filter khusus event unggulan
            $query->where('is_featured', true);  // Hanya is_featured = true
        }
        if (!empty($f['upcoming'])) {              // Filter event yang belum berakhir
            $query->where('end_at', '>=', now());  // Waktu selesai >= waktu sekarang
        }
        if (!empty($f['exclude_id'])) {                         // Mengecualikan ID event tertentu (misal pada event terkait)
            $query->where('id', '<>', (int) $f['exclude_id']);  // Tidak sama dengan ID tersebut
        }
        if (!empty($f['favorite_of'])) {                                                      // Filter event yang difavoritkan oleh pengguna tertentu
            $uid = (int) $f['favorite_of'];                                                   // ID pengguna
            $query->whereHas('favoritedBy', fn (Builder $q) => $q->where('users.id', $uid));  // Saring lewat relasi pivot favorit
        }
        if (!empty($f['overlap'])) {              // Filter event yang beririsan dengan rentang tanggal kalender
            [$from, $to] = $f['overlap'];         // Batas awal dan akhir rentang
            $query->where('start_at', '<=', $to)  // Mulai sebelum akhir rentang
                ->where('end_at', '>=', $from);   // Dan selesai setelah awal rentang
        }

        if ($order === 'new') {                   // Mengatur urutan hasil query
            $query->orderByDesc('published_at');  // Urutkan dari yang paling baru dipublikasikan
        } else {                                  // Selain 'new', urutkan berdasarkan waktu mulai terdekat
            $query->orderBy('start_at');          // Default urutkan berdasarkan waktu mulai terdekat
        }

        return $query;  // Mengembalikan query builder siap dieksekusi
    }

    public function home(): array  // Mengambil data kategori aktif dan bagian event untuk halaman Home
    {
        return [                                                                                            // Mengembalikan array data beranda
            'categories' => Category::active()->get(),                                                      // Semua kategori aktif
            'sections' => [                                                                                 // Kelompok event yang ditampilkan di Home
                'Pilihan Event' => $this->publishedQuery(['featured' => true], 'start')->limit(3)->get(),   // Maksimal 3 event unggulan
                'Event Terdekat' => $this->publishedQuery(['upcoming' => true], 'start')->limit(3)->get(),  // Cadangan 3 event mendatang
                'Baru Ditambahkan' => $this->publishedQuery([], 'new')->limit(3)->get(),                    // Maksimal 3 event terbaru terbit
            ],
        ];
    }

    public function browse(array $query, int $page): Collection  // Mengambil daftar event terfilter dengan paginasi halaman jelajah
    {
        $pick = fn (string $key, array $allowed) => in_array($query[$key] ?? '', $allowed, true) ? $query[$key] : '';  // Helper whitelist nilai filter
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $query['date'] ?? '') ? $query['date'] : '';  // Validasi format tanggal YYYY-MM-DD

        $filters = [                                                  // Susun parameter filter yang aman
            'q' => trim((string) ($query['q'] ?? '')),                // Kata kunci pencarian
            'cat' => (string) ($query['cat'] ?? ''),                  // Slug kategori
            'district' => trim((string) ($query['district'] ?? '')),  // Nama kecamatan
            'price' => $pick('price', ['free', 'paid']),              // Jenis biaya
            'mode' => $pick('mode', ['online', 'offline']),           // Mode acara
            'date' => $date,                                          // Tanggal pelaksanaan
        ];
        $order = ($query['sort'] ?? '') === 'new' ? 'new' : 'start';  // Pilihan pengurutan
        $offset = (max(1, $page) - 1) * self::PER_PAGE;               // Hitung offset data berdasarkan halaman

        return $this->publishedQuery($filters, $order)  // Bangun query terfilter
            ->offset($offset)                           // Lewati data halaman sebelumnya
            ->limit(self::PER_PAGE)                     // Ambil sebanyak PER_PAGE
            ->get();                                    // Eksekusi dan kembalikan koleksi
    }

    public function categories(): Collection  // Mengambil seluruh kategori aktif
    {
        return Category::active()->get();  // Query melalui scopeActive
    }

    public function districts()  // Mengambil seluruh daftar kecamatan Sumedang
    {
        return $this->regions->districts();  // Mendelegasikan ke RegionService
    }

    public function regionTree(): array  // Mengambil pohon kecamatan dan desa untuk dropdown form
    {
        return $this->regions->tree();  // Mendelegasikan ke RegionService
    }

    public function detail(string $slug): ?array  // Mengambil detail satu event beserta maksimal 3 event terkait
    {
        $ev = $this->publishedQuery(['slug' => $slug], 'start')->first();  // Mencari event terbit berdasarkan slug
        if (!$ev) {                                                        // Jika tidak ditemukan
            return null;                                                   // Kembalikan null untuk memicu halaman 404
        }

        $related = $this->publishedQuery([      // Mencari event lain dalam kategori yang sama dan masih akan datang
            'category_id' => $ev->category_id,  // Kategori sama
            'exclude_id' => $ev->id,            // Kecualikan event yang sedang dibuka
            'upcoming' => true,                 // Hanya yang belum berakhir
        ], 'start')->limit(3)->get();           // Ambil maksimal 3 event

        return ['event' => $ev, 'related' => $related];  // Kembalikan data event dan relasinya
    }

    public function calendar(string $monthParam, string $dayParam): array  // Menyusun data kalender bulanan dan event pada tanggal terpilih
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam) ? $monthParam : date('Y-m');  // Validasi format bulan YYYY-MM atau bulan berjalan
        $first = strtotime($month . '-01');                                                         // Timestamp tanggal 1 pada bulan tersebut
        $days = (int) date('t', $first);                                                            // Jumlah total hari dalam bulan tersebut
        $last = strtotime($month . '-' . $days);                                                    // Timestamp hari terakhir bulan tersebut

        $sel = $dayParam;                                                                   // Tanggal yang dipilih pengguna
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sel) || substr($sel, 0, 7) !== $month) {  // Validasi tanggal berada di bulan aktif
            $sel = date('Y-m') === $month ? date('Y-m-d') : '';                             // Default hari ini jika membuka bulan berjalan
        }

        $inMonth = $this->publishedQuery([                                                 // Mengambil semua event yang berlangsung di rentang bulan ini
            'overlap' => [date('Y-m-d 00:00:00', $first), date('Y-m-d 23:59:59', $last)],  // Rentang awal hingga akhir bulan
        ], 'start')->limit(500)->get();                                                    // Batas maksimal 500 event

        $has = [];                                                                    // Peta tanggal yang memiliki minimal satu event
        foreach ($inMonth as $ev) {                                                   // Menandai setiap tanggal selama rentang event berlangsung
            $from = max(strtotime(date('Y-m-d', strtotime($ev->start_at))), $first);  // Tanggal mulai di dalam bulan
            $to = min(strtotime(date('Y-m-d', strtotime($ev->end_at))), $last);       // Tanggal selesai di dalam bulan
            for ($t = $from; $t <= $to; $t += 86400) {                                // Iterasi per hari (86400 detik)
                $has[date('Y-m-d', $t)] = true;                                       // Tandai tanggal memiliki event
            }
        }

        return [                                                                                                   // Mengembalikan data lengkap untuk view kalender
            'month' => $month,                                                                                     // Bulan aktif (YYYY-MM)
            'first' => $first,                                                                                     // Timestamp hari pertama
            'days' => $days,                                                                                       // Jumlah hari dalam bulan
            'offset' => (int) date('N', $first) - 1,                                                               // Jumlah sel kosong awal minggu (Senin = 0)
            'prev' => date('Y-m', strtotime('-1 month', $first)),                                                  // Bulan sebelumnya
            'next' => date('Y-m', strtotime('+1 month', $first)),                                                  // Bulan berikutnya
            'sel' => $sel,                                                                                         // Tanggal terpilih
            'has' => $has,                                                                                         // Peta tanggal yang ada event-nya
            'dayEvents' => $sel ? $this->publishedQuery(['date' => $sel], 'start')->limit(50)->get() : collect(),  // Daftar event di tanggal terpilih
        ];
    }

    public function nearby(array $loc, int $limit = 6): array  // Mengurutkan event mendatang berdasarkan jarak koordinat Haversine atau kesamaan kecamatan
    {
        $events = $this->publishedQuery(['upcoming' => true], 'start')->limit(300)->get()->all();  // Mengambil maksimal 300 event mendatang
        $hasCoord = ($loc['lat'] ?? null) !== null && ($loc['lng'] ?? null) !== null;              // Mengecek apakah profil user punya koordinat
        $hasDistrict = !empty($loc['district_id']) || !empty($loc['district']);                    // Mengecek apakah profil user punya kecamatan

        if (!$hasCoord && !$hasDistrict) {                                           // Jika user belum melengkapi lokasi
            return ['events' => array_slice($events, 0, $limit), 'mode' => 'none'];  // Kembalikan event terbaru tanpa peringkat jarak
        }

        $anyDistance = false;                                                      // Penanda apakah ada event yang berhasil dihitung jaraknya
        $ranked = [];                                                              // Array penampung event beserta skor peringkatnya
        foreach ($events as $ev) {                                                 // Menghitung jarak dan kecocokan kecamatan tiap event
            $distanceKm = null;                                                    // Jarak awal null
            if ($hasCoord && $ev->latitude !== null && $ev->longitude !== null) {  // Jika user dan event sama-sama memiliki koordinat
                $distanceKm = $this->haversine((float) $loc['lat'], (float) $loc['lng'], (float) $ev->latitude, (float) $ev->longitude);  // Hitung jarak km
                $anyDistance = true;                                               // Tandai bahwa mode jarak aktif
            }
            $ev->setAttribute('distance_km', $distanceKm);  // Menyimpan atribut jarak sementara pada objek model

            $sameDistrict = (!empty($loc['district_id']) && (int) $ev->district_id === (int) $loc['district_id'])  // Cocok berdasarkan district_id
                || (!empty($loc['district']) && strcasecmp((string) $ev->district, (string) $loc['district']) === 0);  // Atau cocok berdasarkan nama kecamatan

            $rank = $distanceKm !== null ? 0 : ($sameDistrict ? 1 : 2);                // Prioritas: 0 punya jarak, 1 kecamatan sama, 2 lainnya
            $ranked[] = ['event' => $ev, 'rank' => $rank, 'distance' => $distanceKm];  // Simpan ke daftar untuk diurutkan
        }

        usort($ranked, function ($a, $b) {         // Mengurutkan daftar berdasarkan prioritas, jarak terdekat, lalu waktu mulai
            if ($a['rank'] !== $b['rank']) {       // Bandingkan kelompok prioritas
                return $a['rank'] <=> $b['rank'];  // Prioritas lebih kecil didahulukan
            }
            return $a['rank'] === 0                                                        // Jika sama-sama memiliki jarak
                ? $a['distance'] <=> $b['distance']                                        // Urutkan jarak paling dekat
                : strcmp((string) $a['event']->start_at, (string) $b['event']->start_at);  // Atau urutkan waktu mulai paling dekat
        });

        return [                                                                             // Mengembalikan hasil event terdekat beserta mode perhitungannya
            'events' => array_map(fn ($r) => $r['event'], array_slice($ranked, 0, $limit)),  // Ambil sejumlah batas limit
            'mode' => $anyDistance ? 'distance' : 'district',                                // Mode 'distance' atau 'district'
        ];
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float  // Menghitung jarak garis lurus dua titik koordinat bumi dalam kilometer
    {
        $dLat = deg2rad($lat2 - $lat1);                                                              // Selisih lintang dalam radian
        $dLng = deg2rad($lng2 - $lng1);                                                              // Selisih bujur dalam radian
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;  // Rumus Haversine bagian dalam
        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));                                             // Kalikan dengan jari-jari rata-rata bumi (6371 km)
    }

    public function submit(int $userId, array $input, ?UploadedFile $posterFile): array  // Memvalidasi dan menyimpan pengajuan event baru
    {
        [$d, $errors, $ext] = $this->validate($input, $posterFile);                                        // Validasi seluruh field dan poster
        if (!$errors) {                                                                                    // Jika validasi lolos
            $poster = ($posterFile && $ext) ? $this->uploads->store($posterFile, 'posters', $ext) : null;  // Simpan file poster jika ada
            Event::create($this->attributes($d, $poster) + [                                               // Buat record event baru berstatus pending
                'user_id' => $userId,                                                                      // ID pengaju
                'slug' => $this->slugify($d['title']),                                                     // Slug unik dari judul
                'status' => 'pending',                                                                     // Status awal menunggu pemeriksaan admin
            ]);
        }
        return [$d, $errors];  // Kembalikan input bersih dan daftar error
    }

    public function ownedEditable(int $id, int $userId): ?Event  // Mengambil pengajuan milik pengguna yang masih boleh diedit
    {
        return Event::with('latestReview')                            // Muat catatan review terakhir admin
            ->where('id', $id)                                        // Cocokkan ID event
            ->where('user_id', $userId)                               // Pastikan milik pengguna tersebut
            ->whereIn('status', ['pending', 'revision', 'approved'])  // Event rejected tidak dapat diedit langsung
            ->first();                                                // Kembalikan model atau null
    }

    public function revise(int $id, int $userId, array $input, ?UploadedFile $posterFile): array  // Memvalidasi dan menyimpan revisi pengajuan event
    {
        [$d, $errors, $ext] = $this->validate($input, $posterFile);  // Validasi input revisi
        $ev = !$errors ? $this->ownedEditable($id, $userId) : null;  // Ambil event jika valid dan dimiliki user

        if (!$errors && $ev) {                                                                                // Jika valid dan diizinkan edit
            $oldPoster = $ev->poster_path;                                                                    // Simpan nama poster lama
            $newPoster = ($posterFile && $ext) ? $this->uploads->store($posterFile, 'posters', $ext) : null;  // Simpan poster baru jika diunggah

            $attrs = $this->attributes($d, $newPoster ?? $oldPoster);  // Susun atribut pembaruan
            $attrs['status'] = 'pending';                              // Kembalikan ke antrean pending agar diperiksa ulang admin
            $attrs['published_at'] = null;                             // Sembunyikan dari publik sampai disetujui kembali
            $ev->update($attrs);                                       // Perbarui record di database

            if ($newPoster && $oldPoster) {                     // Jika ada poster pengganti
                $this->uploads->delete('posters', $oldPoster);  // Hapus poster lama dari disk
            }
        } elseif (!$errors) {                             // Jika pengajuan tidak ditemukan atau tidak berhak edit
            $errors[] = 'Pengajuan tidak dapat diedit.';  // Tambahkan pesan error
        }

        return [$d, $errors];  // Kembalikan data dan daftar error
    }

    public function prefill(Event $ev): array  // Menyiapkan array nilai awal form edit dari model Event
    {
        $d = $ev->toArray() + [                                                // Pecah start_at dan end_at menjadi input tanggal dan jam terpisah
            'start_date' => date('Y-m-d', strtotime((string) $ev->start_at)),  // Tanggal mulai
            'start_time' => date('H:i', strtotime((string) $ev->start_at)),    // Jam mulai
            'end_date' => date('Y-m-d', strtotime((string) $ev->end_at)),      // Tanggal selesai
            'end_time' => date('H:i', strtotime((string) $ev->end_at)),        // Jam selesai
        ];

        if (empty($d['maps_url']) && $ev->latitude !== null && $ev->longitude !== null) {              // Jika hanya punya koordinat, bentuk link Google Maps
            $d['maps_url'] = 'https://www.google.com/maps?q=' . $ev->latitude . ',' . $ev->longitude;  // Format URL koordinat
        }
        if (empty($d['district_id'])) {                                           // Fallback pencocokan district_id dari nama kecamatan untuk data lama
            foreach ($this->regions->districts() as $district) {                  // Iterasi semua kecamatan
                if (strcasecmp($district->name, (string) $ev->district) === 0) {  // Cocokkan tanpa peka huruf besar/kecil
                    $d['district_id'] = $district->id;                            // Isi district_id
                }
            }
        }
        if (!empty($d['rt_rw']) && str_contains((string) $d['rt_rw'], '/')) {  // Pecah string "RT/RW" menjadi input terpisah
            [$d['rt'], $d['rw']] = explode('/', (string) $d['rt_rw'], 2);      // Isi rt dan rw
        }

        return $d;  // Kembalikan data prefill lengkap
    }

    public function mySubmissions(int $userId): Collection  // Mengambil semua riwayat pengajuan milik pengguna urut terbaru
    {
        return Event::with('latestReview')  // Sertakan catatan review admin terbaru
            ->where('user_id', $userId)     // Milik pengguna ini
            ->orderByDesc('created_at')     // Urutkan dari yang terbaru diajukan
            ->get();                        // Eksekusi query
    }

    public function dashboardStats(): array  // Menghitung ringkasan jumlah event per status untuk dashboard admin
    {
        $row = Event::query()                                                                       // Query agregasi sekali jalan pada tabel events
            ->selectRaw(                                                                            // Hitung berbagai metrik sekaligus
                "COUNT(*) AS total, "                                                               // Total event aktif
                . "COALESCE(SUM(status = 'approved' AND published_at <= NOW()), 0) AS published, "  // Event terbit
                . "COALESCE(SUM(status = 'pending'), 0) AS pending, "                               // Event menunggu review
                . "COALESCE(SUM(status = 'revision'), 0) AS revision, "                             // Event perlu revisi
                . "COALESCE(SUM(status = 'rejected'), 0) AS rejected, "                             // Event ditolak
                . "COALESCE(SUM(status = 'approved' AND start_at > NOW()), 0) AS upcoming"          // Event akan datang
            )
            ->first();  // Ambil satu baris hasil agregasi

        return $row ? array_map('intval', $row->toArray()) : [  // Konversi hasil ke integer atau kembalikan nol semua
            'total' => 0,                                       // Total default
            'published' => 0,                                   // Dipublikasikan default
            'pending' => 0,                                     // Pending default
            'revision' => 0,                                    // Revisi default
            'rejected' => 0,                                    // Ditolak default
            'upcoming' => 0,                                    // Akan datang default
        ];
    }

    public function reviewQueue(string $status): array  // Mengambil daftar pengajuan berdasarkan tab status dan jumlah tiap status
    {
        $statuses = ['pending', 'revision', 'approved', 'rejected'];         // Daftar status yang valid
        $status = in_array($status, $statuses, true) ? $status : 'pending';  // Default ke pending jika parameter tidak valid

        $counts = Event::query()                    // Menghitung jumlah event di masing-masing status
            ->selectRaw('status, COUNT(*) as cnt')  // Pilih kolom status dan jumlahnya
            ->groupBy('status')                     // Kelompokkan berdasarkan status
            ->pluck('cnt', 'status')                // Ambil pasangan [status => jumlah]
            ->all();                                // Konversi ke array biasa

        $rows = Event::with(['user', 'category', 'latestReview'])            // Mengambil daftar event untuk tab terpilih
            ->where('status', $status)                                       // Saring sesuai status tab
            ->orderBy('created_at', $status === 'pending' ? 'asc' : 'desc')  // Pending urut terlama dulu (FIFO), lainnya terbaru dulu
            ->get();                                                         // Eksekusi query

        return [                      // Kembalikan paket data antrean review
            'status' => $status,      // Status aktif
            'statuses' => $statuses,  // Semua daftar tab status
            'counts' => $counts,      // Jumlah tiap status
            'rows' => $rows,          // Daftar event dalam tab aktif
        ];
    }

    public function allowedActions(string $status): array  // Mengembalikan daftar tombol aksi moderasi yang valid untuk status tertentu
    {
        return self::TRANSITIONS[$status] ?? [];  // Ambil dari konstanta TRANSITIONS
    }

    public function decide(int $adminId, int $eventId, string $action, string $note): array  // Mengeksekusi keputusan admin dan mencatatnya ke event_reviews
    {
        $map = ['approve' => 'approved', 'revision' => 'revision', 'reject' => 'rejected', 'reopen' => 'pending'];  // Peta aksi ke status database
        $status = $map[$action] ?? null;                                                                            // Status target
        $ev = Event::find($eventId);                                                                                // Cari event target
        $note = trim($note);                                                                                        // Bersihkan spasi catatan

        if (!$status || !$ev) {                   // Validasi aksi dan keberadaan event
            return ['Aksi tidak valid.', 'err'];  // Kembalikan pesan error
        }
        if (!in_array($action, self::TRANSITIONS[$ev->status] ?? [], true)) {   // Pastikan transisi status diizinkan
            return ['Aksi tidak sesuai dengan status event saat ini.', 'err'];  // Tolak transisi tidak sah
        }
        if (in_array($status, ['revision', 'rejected'], true) && $note === '') {  // Wajibkan catatan saat meminta revisi atau menolak
            return ['Catatan wajib diisi untuk revisi atau penolakan.', 'err'];   // Kembalikan pesan wajib catatan
        }

        DB::transaction(function () use ($ev, $adminId, $status, $note) {  // Simpan status baru dan log review secara atomik
            $ev->status = $status;                                         // Tetapkan status baru
            $ev->published_at = $status === 'approved' ? now() : null;     // Isi published_at jika disetujui
            $ev->save();                                                   // Simpan perubahan event

            EventReview::create([         // Catat riwayat moderasi admin
                'event_id' => $ev->id,    // ID event
                'admin_id' => $adminId,   // ID admin pemutus
                'status' => $status,      // Status keputusan
                'note' => $note ?: null,  // Catatan opsional/wajib
            ]);
        });

        $done = [                                                                        // Pesan sukses sesuai keputusan
            'approved' => 'Event disetujui dan kini tampil di sisi pengguna.',           // Pesan disetujui
            'revision' => 'Permintaan revisi dikirim ke pengaju.',                       // Pesan revisi
            'rejected' => 'Event ditolak.',                                              // Pesan ditolak
            'pending' => 'Event dikembalikan ke antrean pending untuk ditinjau ulang.',  // Pesan tinjau ulang
        ];

        return [$done[$status], 'ok'];  // Kembalikan pesan sukses
    }

    public function searchAll(string $q, bool $archived = false): Collection  // Mencari semua event aktif atau yang diarsipkan untuk tabel admin
    {
        $query = $archived ? Event::onlyTrashed() : Event::query();  // Pilih event terhapus (arsip) atau aktif

        return $query->with('category')               // Muat relasi kategori
            ->where('title', 'like', '%' . $q . '%')  // Filter judul sesuai kata kunci
            ->orderByDesc('created_at')               // Urutkan dari yang terbaru
            ->limit(100)                              // Batasi maksimal 100 baris
            ->get();                                  // Eksekusi query
    }

    public function archiveCounts(): array  // Menghitung jumlah event aktif dan jumlah event yang diarsipkan
    {
        $active = Event::count();                   // Hitung event aktif
        $archived = Event::onlyTrashed()->count();  // Hitung event dalam arsip (soft deleted)

        return ['active' => $active, 'archived' => $archived];  // Kembalikan pasangan jumlah
    }

    private function validate(array $in, ?UploadedFile $posterFile): array  // Memvalidasi seluruh input form pengajuan/revisi event
    {
        $d = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $in);  // Trim seluruh input string
        $errors = [];                                                   // Menampung pesan error validasi

        $required = [                             // Daftar kolom dasar yang wajib diisi
            'title' => 'Judul',                   // Judul event
            'category_id' => 'Kategori',          // Kategori
            'description' => 'Deskripsi',         // Deskripsi
            'start_date' => 'Tanggal mulai',      // Tanggal mulai
            'start_time' => 'Waktu mulai',        // Jam mulai
            'end_date' => 'Tanggal selesai',      // Tanggal selesai
            'end_time' => 'Waktu selesai',        // Jam selesai
            'organizer_name' => 'Penyelenggara',  // Nama penyelenggara
        ];
        foreach ($required as $key => $label) {     // Memeriksa setiap kolom wajib
            if (($d[$key] ?? '') === '') {          // Jika kosong
                $errors[] = "$label wajib diisi.";  // Tambahkan pesan wajib isi
            }
        }

        $d['start_at'] = ($d['start_date'] ?? '') . ' ' . ($d['start_time'] ?? '');  // Gabungkan tanggal & jam mulai
        $d['end_at'] = ($d['end_date'] ?? '') . ' ' . ($d['end_time'] ?? '');        // Gabungkan tanggal & jam selesai
        if (strtotime($d['end_at']) < strtotime($d['start_at'])) {                   // Pastikan waktu selesai tidak lebih awal dari waktu mulai
            $errors[] = 'Waktu selesai tidak boleh sebelum waktu mulai.';            // Pesan error rentang waktu
        }

        $paid = ($d['price_type'] ?? '') === 'paid';                                                      // Cek apakah event berbayar
        $d['price_type'] = $paid ? 'paid' : 'free';                                                       // Normalisasi jenis biaya
        $d['price_amount'] = null;                                                                        // Default nominal kosong
        if ($paid) {                                                                                      // Jika event berbayar, validasi nominal harga
            $raw = preg_replace('/[.\s]/', '', (string) ($in['price_amount'] ?? ''));                     // Hapus titik ribuan atau spasi
            if ($raw === '' || !ctype_digit($raw) || (int) $raw <= 0) {                                   // Wajib angka bulat > 0
                $errors[] = 'Nominal harga wajib diisi dengan angka lebih dari 0 untuk event berbayar.';  // Pesan error nominal
            } elseif ((int) $raw > 100000000) {                                                           // Batas wajar maksimal 100 juta
                $errors[] = 'Nominal harga terlalu besar.';                                               // Pesan error terlalu besar
            } else {                                                                                      // Nominal valid dan tidak melebihi batas
                $d['price_amount'] = (int) $raw;  // Simpan nominal integer
            }
        }

        $d['mode'] = ($d['mode'] ?? '') === 'online' ? 'online' : 'offline';                     // Normalisasi mode offline/online
        if (($d['registration_url'] ?? '') !== '' && !self::validUrl($d['registration_url'])) {  // Validasi URL pendaftaran jika diisi
            $errors[] = 'Tautan pendaftaran tidak valid.';                                       // Pesan error URL pendaftaran
        }
        $d['registration_url'] = ($d['registration_url'] ?? '') !== '' ? $d['registration_url'] : null;  // Null jika kosong

        [$d, $locationErrors] = $this->validateLocation($d);              // Validasi detail lokasi acara
        [$d, $contactErrors] = $this->validateContact($d);                // Validasi detail narahubung dan kontak
        $errors = array_merge($errors, $locationErrors, $contactErrors);  // Gabungkan semua error

        $rawMaps = trim((string) ($d['maps_url'] ?? ''));   // Ambil input link Google Maps
        if ($d['mode'] === 'offline' && $rawMaps === '') {  // Untuk event offline, link Google Maps wajib diisi
            $errors[] = 'Link Google Maps wajib diisi.';    // Pesan error wajib Maps
        }
        $maps = $this->maps->parse($d['mode'] === 'online' ? '' : $rawMaps);  // Parse koordinat (abaikan jika mode online)
        if (!$maps['ok']) {                                                   // Jika format link Maps tidak valid
            $errors[] = $maps['error'];                                       // Tambahkan pesan error parser
        }
        $d['maps_url'] = $maps['url'];   // Simpan URL Maps bersih
        $d['latitude'] = $maps['lat'];   // Simpan koordinat lintang
        $d['longitude'] = $maps['lng'];  // Simpan koordinat bujur

        if (empty($in['agree'])) {                                  // Pastikan kotak persetujuan kebenaran data dicentang
            $errors[] = 'Centang pernyataan kebenaran informasi.';  // Pesan error persetujuan
        }

        $ext = null;                                                                                    // Ekstensi file poster
        if ($posterFile) {                                                                              // Validasi file poster jika diunggah
            [$ext, $posterError] = $this->uploads->validateImage($posterFile, self::MAX_POSTER_BYTES);  // Cek MIME dan ukuran 2 MB
            if ($posterError) {                                                                         // Jika poster tidak valid
                $errors[] = 'Poster harus JPG/PNG/WEBP, maksimal 2 MB.';                                // Pesan error poster
            }
        }

        return [$d, $errors, $ext];  // Kembalikan data bersih, daftar error, dan ekstensi poster
    }

    private function validateLocation(array $d): array  // Memvalidasi wilayah Sumedang, alamat rinci, dan kode pos untuk event offline
    {
        $errors = [];                                                                        // Menampung error lokasi
        foreach (['venue_name' => 150, 'street' => 150, 'hamlet' => 100] as $key => $max) {  // Cek batas panjang teks lokasi
            $d[$key] = (string) ($d[$key] ?? '');                                            // Pastikan bertipe string
            if (mb_strlen($d[$key]) > $max) {                                                // Jika melebihi batas karakter
                $errors[] = "Kolom $key terlalu panjang (maksimal $max karakter).";          // Tambah pesan error
            }
        }

        if ($d['mode'] === 'online') {   // Jika mode acara online, kosongkan semua kolom alamat fisik
            return [array_merge($d, [    // Set nilai khusus acara online
                'district' => 'Online',  // Isi kecamatan dengan "Online"
                'address' => 'Online',   // Isi alamat dengan "Online"
                'district_id' => null,   // Kosongkan district_id
                'village_id' => null,    // Kosongkan village_id
                'venue_name' => null,    // Kosongkan nama tempat
                'street' => null,        // Kosongkan jalan
                'hamlet' => null,        // Kosongkan dusun
                'rt_rw' => null,         // Kosongkan RT/RW
                'postal_code' => null,   // Kosongkan kode pos
            ]), $errors];                // Kembalikan data acara online beserta daftar error
        }

        if ($d['venue_name'] === '') {                      // Untuk acara offline, nama tempat/gedung wajib diisi
            $errors[] = 'Nama tempat/gedung wajib diisi.';  // Pesan error nama tempat
        }

        [$district, $village, $regionError] = $this->regions->resolve(  // Validasi kecamatan dan desa harus ada di Kabupaten Sumedang
            (int) ($d['district_id'] ?? 0) ?: null,                     // ID kecamatan
            (int) ($d['village_id'] ?? 0) ?: null,                      // ID desa
            true                                                        // Wajib diisi untuk acara offline
        );
        if ($regionError) {            // Jika wilayah tidak valid
            $errors[] = $regionError;  // Tambahkan pesan error wilayah
        }

        $rt = (string) ($d['rt'] ?? '');                                                                           // Ambil input RT
        $rw = (string) ($d['rw'] ?? '');                                                                           // Ambil input RW
        if (($rt !== '' || $rw !== '') && (!preg_match('/^\d{1,3}$/', $rt) || !preg_match('/^\d{1,3}$/', $rw))) {  // Jika salah satu diisi, keduanya wajib angka maks 3 digit
            $errors[] = 'RT dan RW harus diisi bersamaan dan berupa angka (maksimal 3 digit).';                    // Pesan error RT/RW
        }
        $postal = (string) ($d['postal_code'] ?? '');               // Ambil input kode pos
        if ($postal !== '' && !preg_match('/^\d{5}$/', $postal)) {  // Kode pos opsional namun jika diisi harus 5 digit angka
            $errors[] = 'Kode pos harus 5 digit angka.';            // Pesan error kode pos
        }

        $d['district_id'] = $district?->id;                                 // Simpan ID kecamatan tervalidasi
        $d['village_id'] = $village?->id;                                   // Simpan ID desa tervalidasi
        $d['district'] = $district?->name ?? '';                            // Simpan nama kecamatan
        $d['rt_rw'] = ($rt !== '' && $rw !== '') ? $rt . '/' . $rw : null;  // Gabungkan RT/RW
        $d['postal_code'] = $postal !== '' ? $postal : null;                // Simpan kode pos atau null
        $d['venue_name'] = $d['venue_name'] ?: null;                        // Null jika kosong
        $d['street'] = $d['street'] ?: null;                                // Null jika kosong
        $d['hamlet'] = $d['hamlet'] ?: null;                                // Null jika kosong

        $parts = array_filter([                                                // Menyusun string alamat lengkap gabungan yang rapi
            $d['venue_name'],                                                  // Nama tempat
            $d['street'],                                                      // Nama jalan
            $d['hamlet'] ? 'Dusun/Kampung ' . $d['hamlet'] : null,             // Dusun/kampung
            $d['rt_rw'] ? 'RT ' . $rt . '/RW ' . $rw : null,                   // RT/RW
            $village ? ucfirst($village->type) . ' ' . $village->name : null,  // Desa/Kelurahan
            $district ? 'Kec. ' . $district->name : null,                      // Kecamatan
            'Kab. Sumedang',                                                   // Nama kabupaten tetap
            'Jawa Barat',                                                      // Nama provinsi tetap
            $d['postal_code'],                                                 // Kode pos
        ]);
        $d['address'] = mb_substr(implode(', ', $parts), 0, 255);  // Gabungkan dengan koma dan batasi 255 karakter

        return [$d, $errors];  // Kembalikan data lokasi bersih dan error
    }

    private function validateContact(array $d): array  // Memvalidasi narahubung, nomor WA, email, Instagram, media sosial, dan website
    {
        $errors = [];                                                            // Menampung error kontak
        $name = (string) ($d['contact_name'] ?? '');                             // Ambil nama narahubung
        if ($name === '' || mb_strlen($name) > 100) {                            // Wajib diisi maks 100 karakter
            $errors[] = 'Nama narahubung wajib diisi (maksimal 100 karakter).';  // Pesan error narahubung
        }
        $phone = ProfileService::normalizePhone((string) ($d['contact_phone'] ?? ''));                        // Normalisasi nomor telepon ke format 08...
        if (!$phone) {                                                                                        // Jika format nomor tidak valid
            $errors[] = 'Nomor telepon/WhatsApp narahubung wajib diisi dengan benar (contoh: 08123456789).';  // Pesan error telepon
        }
        $email = (string) ($d['contact_email'] ?? '');                                                // Ambil email narahubung opsional
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) {  // Validasi format email jika diisi
            $errors[] = 'Alamat email narahubung tidak valid.';                                       // Pesan error email
            $email = '';                                                                              // Kosongkan nilai tidak valid
        }
        $instagram = ltrim((string) ($d['contact_instagram'] ?? ''), '@');      // Hapus awalan @ dari username Instagram
        if ($instagram !== '') {                                                // Jika Instagram diisi
            if (preg_match('#^https?://(?:www\.)?instagram\.com/([A-Za-z0-9._]{1,30})/?(?:\?.*)?$#i', $instagram, $m)) {  // Ekstrak username jika user menempel URL profil IG
                $instagram = $m[1];                                             // Ambil username-nya saja
            } elseif (!preg_match('/^[A-Za-z0-9._]{1,30}$/', $instagram)) {     // Validasi karakter username IG
                $errors[] = 'Akun Instagram tidak valid (contoh: @namaakun).';  // Pesan error Instagram
                $instagram = '';                                                // Kosongkan nilai tidak valid
            }
        }
        $social = (string) ($d['contact_social'] ?? '');                             // Ambil tautan media sosial lain
        if ($social !== '' && !self::validUrl($social)) {                            // Validasi format URL https://
            $errors[] = 'Tautan media sosial lain harus berupa URL (https://...).';  // Pesan error tautan sosial
            $social = '';                                                            // Kosongkan
        }
        $website = (string) ($d['contact_website'] ?? '');                // Ambil website resmi
        if ($website !== '' && !self::validUrl($website)) {               // Validasi format URL https://
            $errors[] = 'Website resmi harus berupa URL (https://...).';  // Pesan error website
            $website = '';                                                // Kosongkan
        }
        $note = (string) ($d['contact_note'] ?? '');                         // Ambil catatan kontak tambahan
        if (mb_strlen($note) > 500) {                                        // Batas maksimal 500 karakter
            $errors[] = 'Informasi kontak tambahan maksimal 500 karakter.';  // Pesan error catatan
        }

        $d['contact_name'] = $name ?: null;                           // Simpan nama narahubung
        $d['contact_phone'] = $phone;                                 // Simpan nomor telepon bersih
        $d['contact_email'] = $email ?: null;                         // Simpan email atau null
        $d['contact_instagram'] = $instagram ?: null;                 // Simpan username IG atau null
        $d['contact_social'] = $social ?: null;                       // Simpan tautan sosial atau null
        $d['contact_website'] = $website ?: null;                     // Simpan website atau null
        $d['contact_note'] = $note ?: null;                           // Simpan catatan atau null
        $d['contact_info'] = mb_substr(implode(' | ', array_filter([  // Buat ringkasan teks kontak satu baris
            $name,                                                    // Nama narahubung
            $phone ? 'WA/Telp: ' . $phone : null,                     // Nomor WA/Telp
            $email ?: null,                                           // Email
            $instagram ? '@' . $instagram : null,                     // Username Instagram
        ])), 0, 500);                                                 // Batasi maksimal 500 karakter

        return [$d, $errors];  // Kembalikan data kontak bersih dan error
    }

    private static function validUrl(string $url): bool  // Memastikan URL valid, diawali http/https, dan panjang <= 255
    {
        return strlen($url) <= 255 && filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url);  // Kembalikan hasil cek URL
    }

    private function attributes(array $d, ?string $poster): array  // Memetakan array data bersih menjadi daftar kolom tabel events
    {
        return [                                             // Mengembalikan pasangan kolom => nilai
            'category_id' => (int) $d['category_id'],        // ID kategori
            'title' => $d['title'],                          // Judul event
            'description' => $d['description'],              // Deskripsi event
            'poster_path' => $poster,                        // Nama file poster
            'start_at' => $d['start_at'],                    // Waktu mulai
            'end_at' => $d['end_at'],                        // Waktu selesai
            'district' => $d['district'],                    // Nama kecamatan
            'address' => $d['address'],                      // Alamat gabungan
            'district_id' => $d['district_id'],              // ID kecamatan
            'village_id' => $d['village_id'],                // ID desa
            'venue_name' => $d['venue_name'],                // Nama tempat
            'street' => $d['street'],                        // Nama jalan
            'hamlet' => $d['hamlet'],                        // Nama dusun
            'rt_rw' => $d['rt_rw'],                          // Nomor RT/RW
            'postal_code' => $d['postal_code'],              // Kode pos
            'maps_url' => $d['maps_url'],                    // Link Google Maps
            'latitude' => $d['latitude'],                    // Koordinat lintang
            'longitude' => $d['longitude'],                  // Koordinat bujur
            'mode' => $d['mode'],                            // Mode acara
            'price_type' => $d['price_type'],                // Jenis biaya
            'price_amount' => $d['price_amount'],            // Nominal biaya
            'registration_url' => $d['registration_url'],    // Link pendaftaran
            'organizer_name' => $d['organizer_name'],        // Nama penyelenggara
            'contact_info' => $d['contact_info'] ?? '',      // Ringkasan kontak
            'contact_name' => $d['contact_name'],            // Nama narahubung
            'contact_phone' => $d['contact_phone'],          // Telepon narahubung
            'contact_email' => $d['contact_email'],          // Email narahubung
            'contact_instagram' => $d['contact_instagram'],  // Instagram narahubung
            'contact_social' => $d['contact_social'],        // Media sosial lain
            'contact_website' => $d['contact_website'],      // Website resmi
            'contact_note' => $d['contact_note'],            // Catatan kontak
        ];
    }

    private function slugify(string $text): string  // Membuat slug URL unik dari judul event dengan akhiran 5 karakter acak
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-');  // Ubah judul ke huruf kecil berpemisah strip
        return $slug . '-' . substr(bin2hex(random_bytes(3)), 0, 5);              // Tambahkan akhiran acak agar tidak bentrok
    }
}
