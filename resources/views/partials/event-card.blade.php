{{-- Fungsi file: Komponen partial kartu event yang menampilkan poster, kategori, jadwal, alamat (Nama Tempat, Kec.), harga, jarak, dan ringkasan. --}}
@php
    $excerpt = \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', (string) $ev->description)), 110, '…'); // Memotong deskripsi menjadi ringkasan maks 110 karakter
    $districtLabel = $ev->district // Menyiapkan label kecamatan dengan awalan "Kec."
        ? (preg_match('/^kec\.?\s+/i', $ev->district) ? $ev->district : 'Kec. ' . $ev->district) // Hindari duplikasi awalan "Kec."
        : ''; // Kosong jika tidak ada kecamatan
    $where = $ev->mode === 'online' // Menentukan teks lokasi yang tampil di kartu
        ? 'Online' // Tampilkan "Online" untuk acara daring
        : implode(', ', array_filter([$ev->venue_name, $districtLabel])); // Gabungkan Nama Tempat dan Kec. Kecamatan untuk acara offline
    $free = $ev->price_type === 'free'; // Mengecek apakah event gratis
    $catName = $ev->category?->name ?? ''; // Mengambil nama kategori event
@endphp
<a class="card ev" href="{{ route('events.show', $ev->slug) }}">                                     {{-- Kartu tautan menuju halaman detail event --}}
    <div class="ev-media">                                                                           {{-- Pembungkus gambar poster dan badge overlay --}}
        <img src="{{ poster_url($ev->poster_path) }}" alt="Poster {{ $ev->title }}" loading="lazy">  {{-- Gambar poster event (lazy load) --}}
        <span class="ev-cat">{{ $catName }}</span>                                                   {{-- Label kategori di sudut poster --}}
        @if ($ev->is_demo)                                                                           {{-- Penanda jika event berstatus data demo --}}
            <span class="ev-demo">Data demo</span>                                                   {{-- Badge Data demo --}}
        @endif
    </div>
    <div class="pad">                                                        {{-- Kontainer teks informasi event --}}
        <h3>{{ $ev->title }}</h3>                                            {{-- Judul event --}}
        <ul class="ev-info">                                                 {{-- Daftar ringkas waktu, lokasi, dan biaya --}}
            <li><i class="bi bi-calendar-event"></i><span>{{ tgl($ev->start_at) }} &bull; {{ date('H:i', strtotime((string) $ev->start_at)) }} WIB</span></li>  {{-- Tanggal dan jam mulai --}}
            <li><i class="bi bi-geo-alt"></i><span>{{ $where }}</span></li>  {{-- Lokasi (Nama Tempat, Kec. ... atau Online) --}}
            <li><i class="bi bi-cash-coin"></i><span class="price-chip {{ $free ? 'free' : 'paid' }}">{{ harga_event($ev) }}</span></li>  {{-- Chip harga tiket --}}
        </ul>
        @if ($ev->distance_km !== null)  {{-- Tampilkan jarak jika dihitung dari lokasi profil pengguna --}}
            <span class="distance"><i class="bi bi-geo-alt-fill"></i> {{ format_km((float) $ev->distance_km) }} dari lokasimu</span>  {{-- Jarak dalam km --}}
        @endif
        <p class="desc">{{ $excerpt }}</p>        {{-- Cuplikan deskripsi singkat --}}
        <span class="btn sm">Lihat Detail</span>  {{-- Label tombol lihat detail --}}
    </div>
</a>
