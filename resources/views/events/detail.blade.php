{{-- Fungsi file: Halaman detail lengkap sebuah event, termasuk poster, jadwal, lokasi, peta Leaflet, kontak penyelenggara, favorit, pelaporan, dan event terkait. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')  {{-- Membuka section konten utama --}}
@php
    $hasCoords = $ev->latitude !== null && $ev->longitude !== null; // Mengecek ketersediaan koordinat peta
    $sameDay = date('Y-m-d', strtotime((string) $ev->start_at)) === date('Y-m-d', strtotime((string) $ev->end_at)); // Mengecek apakah event selesai di hari yang sama
    $timeOf = fn ($t) => date('H:i', strtotime((string) $t)); // Helper format jam HH:MM
    $mapsLink = $ev->maps_url ?: ($hasCoords ? 'https://www.google.com/maps?q=' . (float) $ev->latitude . ',' . (float) $ev->longitude : null); // Tautan Google Maps event
    $hasNewContact = $ev->contact_name || $ev->contact_phone || $ev->contact_email || $ev->contact_instagram || $ev->contact_social || $ev->contact_website; // Cek ketersediaan kontak terstruktur
@endphp

<article class="panel detail">                                                        {{-- Kontainer utama detail event --}}
    <div class="poster-box">                                                          {{-- Kolom tampilan poster event --}}
        <img src="{{ poster_url($ev->poster_path) }}" alt="Poster {{ $ev->title }}">  {{-- Gambar poster ukuran penuh --}}
    </div>

    <div class="detail-main">                                            {{-- Kolom informasi utama event --}}
        <div class="ev-tags">                                            {{-- Baris badge kategori, demo, dan mode --}}
            <span class="badge">{{ $ev->category?->name ?? '' }}</span>  {{-- Badge kategori event --}}
            @if ($ev->is_demo)                                           {{-- Tampilkan badge demo jika event merupakan data contoh --}}
                <span class="badge demo">Data demo</span>                {{-- Badge Data demo --}}
            @endif
            <span class="badge">{{ $ev->mode === 'online' ? 'Online' : 'Offline' }}</span>  {{-- Badge mode acara --}}
        </div>
        <h1>{{ $ev->title }}</h1>  {{-- Judul lengkap event --}}

        <ul class="facts">                            {{-- Daftar fakta ringkas jadwal, lokasi, biaya, penyelenggara, dan publikasi --}}
            <li>                                      {{-- Baris tanggal dan waktu pelaksanaan --}}
                <i class="bi bi-calendar-event"></i>  {{-- Ikon kalender --}}
                <div>                                 {{-- Kontainer teks jadwal --}}
                    <b>Tanggal dan waktu</b>          {{-- Label jadwal --}}
                    @if ($sameDay)                    {{-- Format ringkas jika dimulai dan selesai pada hari yang sama --}}
                        <span>{{ tgl($ev->start_at) }}<br>{{ $timeOf($ev->start_at) }} &ndash; {{ $timeOf($ev->end_at) }} WIB</span>  {{-- Tanggal dan rentang jam --}}
                    @else                             {{-- Format mulai dan selesai terpisah jika lintas hari --}}
                        <span>Mulai: {{ tgl($ev->start_at) }}, {{ $timeOf($ev->start_at) }} WIB<br>  {{-- Keterangan waktu mulai acara lintas hari --}}
                            Selesai: {{ tgl($ev->end_at) }}, {{ $timeOf($ev->end_at) }} WIB</span>   {{-- Waktu mulai dan selesai --}}
                    @endif
                </div>
            </li>
            <li>                                                                                   {{-- Baris lokasi pelaksanaan --}}
                <i class="bi bi-geo-alt"></i>                                                      {{-- Ikon pin lokasi --}}
                <div>                                                                              {{-- Kontainer teks lokasi --}}
                    <b>Lokasi</b>                                                                  {{-- Label lokasi --}}
                    @if ($ev->mode === 'online')                                                   {{-- Keterangan untuk event daring --}}
                        <span>Diselenggarakan secara online</span>                                 {{-- Teks event online --}}
                    @else                                                                          {{-- Alamat lengkap untuk event offline --}}
                        <span>                                                                     {{-- Teks alamat --}}
                            @if ($ev->venue_name)<strong>{{ $ev->venue_name }}</strong><br>@endif  {{-- Nama gedung/tempat dicetak tebal --}}
                            {{ $ev->address }}{{ stripos((string) $ev->address, (string) $ev->district) === false ? ', Kec. ' . $ev->district : '' }}  {{-- Alamat lengkap dan kecamatan --}}
                        </span>
                    @endif
                </div>
            </li>
            <li>                                                                                           {{-- Baris informasi biaya --}}
                <i class="bi bi-cash-coin"></i>                                                            {{-- Ikon koin --}}
                <div><b>Biaya</b><span><span class="price-tag">{{ harga_event($ev) }}</span></span></div>  {{-- Nominal harga atau Gratis --}}
            </li>
            <li>                                                                       {{-- Baris penyelenggara --}}
                <i class="bi bi-people"></i>                                           {{-- Ikon komunitas/orang --}}
                <div><b>Penyelenggara</b><span>{{ $ev->organizer_name }}</span></div>  {{-- Nama penyelenggara --}}
            </li>
            <li>                                                                                                     {{-- Baris tanggal publikasi --}}
                <i class="bi bi-clock-history"></i>                                                                  {{-- Ikon riwayat waktu --}}
                <div><b>Dipublikasikan</b><span>{{ $ev->published_at ? tgl($ev->published_at) : '-' }}</span></div>  {{-- Tanggal tayang --}}
            </li>
        </ul>

        <div class="row">                {{-- Baris tombol aksi utama (Daftar, Favorit, Bagikan) --}}
            @if ($ev->registration_url)  {{-- Tampilkan tombol daftar jika ada tautan pendaftaran --}}
                <a class="btn" href="{{ safe_url($ev->registration_url) }}" rel="noopener" target="_blank">Daftar di situs penyelenggara</a>  {{-- Tautan eksternal pendaftaran --}}
            @endif

            @if (auth()->check())                                                {{-- Jika pengguna sudah login, tampilkan tombol toggle favorit --}}
                <form method="post" action="{{ route('favorites.toggle') }}">    {{-- Form POST simpan/hapus favorit --}}
                    @csrf                                                        {{-- Token keamanan CSRF --}}
                    <input type="hidden" name="event_id" value="{{ $ev->id }}">  {{-- ID event target --}}
                    <button class="btn alt">                                     {{-- Tombol toggle favorit --}}
                        <i class="bi bi-heart{{ $isFavorite ? '-fill' : '' }}"></i> {{ $isFavorite ? 'Hapus favorit' : 'Simpan favorit' }}  {{-- Ikon hati dan label dinamis --}}
                    </button>
                </form>
            @else                                                                                                 {{-- Jika belum login, arahkan ke halaman masuk --}}
                <a class="btn alt" href="{{ route('login', ['info' => 'fav']) }}">Masuk untuk simpan favorit</a>  {{-- Tautan login --}}
            @endif

            <button type="button" class="btn alt" data-share data-share-title="{{ $ev->title }}">  {{-- Tombol bagikan event via Web Share API / salin tautan --}}
                <i class="bi bi-share"></i> Bagikan                                                {{-- Ikon dan label Bagikan --}}
            </button>
        </div>

        <div class="detail-section">                               {{-- Bagian deskripsi lengkap event --}}
            <h2>Tentang event</h2>                                 {{-- Subjudul deskripsi --}}
            <div class="detail-desc">{{ $ev->description }}</div>  {{-- Teks deskripsi lengkap --}}
        </div>

        @if ($ev->mode !== 'online' && ($hasCoords || $mapsLink))                                        {{-- Bagian peta lokasi untuk event offline --}}
            <div class="detail-section">                                                                 {{-- Kontainer peta lokasi --}}
                <h2>Peta lokasi</h2>                                                                     {{-- Subjudul peta --}}
                @if ($hasCoords)                                                                         {{-- Jika koordinat tersedia, render wadah peta Leaflet --}}
                    <div id="map" data-lat="{{ $ev->latitude }}" data-lng="{{ $ev->longitude }}"></div>  {{-- Elemen peta interaktif --}}
                @endif
                @if ($mapsLink)  {{-- Tampilkan tombol buka di Google Maps --}}
                    <a class="btn alt sm" href="{{ safe_url($mapsLink) }}" rel="noopener" target="_blank"><i class="bi bi-map"></i> Buka di Google Maps</a>  {{-- Tautan eksternal Google Maps --}}
                @endif
            </div>
        @endif

        <div class="detail-section">   {{-- Bagian informasi kontak penyelenggara --}}
            <h2>Informasi kontak</h2>  {{-- Subjudul kontak --}}
            @php
                $waText = 'Halo, saya mendapatkan informasi mengenai event "' . $ev->title . '" dari Sumedang-Hype. Saya ingin bertanya lebih lanjut mengenai event tersebut.'; // Template pesan awal WhatsApp/Email
                $mailSubject = 'Pertanyaan tentang event: ' . $ev->title; // Subjek default email pertanyaan
            @endphp
            @if ($hasNewContact)                                                                          {{-- Jika memiliki detail kontak terstruktur --}}
                @if ($ev->contact_name)                                                                   {{-- Nama narahubung jika ada --}}
                    <p class="meta"><i class="bi bi-person"></i> Narahubung: {{ $ev->contact_name }}</p>  {{-- Teks nama narahubung --}}
                @endif
                <div class="contact-actions">  {{-- Daftar tombol aksi kontak langsung --}}
                    @if ($ev->contact_phone)   {{-- Tombol WhatsApp dan Telepon jika ada nomor telepon --}}
                        <a class="contact-btn" href="{{ wa_link($ev->contact_phone, $waText) }}" rel="noopener" target="_blank" aria-label="Hubungi lewat WhatsApp"><i class="bi bi-whatsapp"></i><span>WhatsApp</span></a>  {{-- Tautan chat WhatsApp --}}
                        <a class="contact-btn" href="{{ tel_link($ev->contact_phone) }}" aria-label="Telepon narahubung"><i class="bi bi-telephone"></i><span>Telepon</span></a>  {{-- Tautan panggilan telepon --}}
                    @endif
                    @if ($ev->contact_email)  {{-- Tombol Email jika ada alamat email --}}
                        <a class="contact-btn" href="mailto:{{ $ev->contact_email }}?subject={{ rawurlencode($mailSubject) }}&amp;body={{ rawurlencode($waText) }}" aria-label="Kirim email"><i class="bi bi-envelope"></i><span>Email</span></a>  {{-- Tautan mailto --}}
                    @endif
                    @if ($ev->contact_instagram)  {{-- Tombol Instagram jika ada akun IG --}}
                        <a class="contact-btn" href="https://www.instagram.com/{{ rawurlencode($ev->contact_instagram) }}" rel="noopener" target="_blank" aria-label="Buka Instagram"><i class="bi bi-instagram"></i><span>Instagram</span></a>  {{-- Tautan profil Instagram --}}
                    @endif
                    @if ($ev->contact_website)  {{-- Tombol Website jika ada situs resmi --}}
                        <a class="contact-btn" href="{{ safe_url($ev->contact_website) }}" rel="noopener" target="_blank" aria-label="Buka website resmi"><i class="bi bi-globe"></i><span>Website</span></a>  {{-- Tautan website resmi --}}
                    @endif
                    @if ($ev->contact_social)  {{-- Tombol Media sosial lain jika ada --}}
                        <a class="contact-btn" href="{{ safe_url($ev->contact_social) }}" rel="noopener" target="_blank" aria-label="Buka media sosial"><i class="bi bi-link-45deg"></i><span>Media sosial</span></a>  {{-- Tautan media sosial --}}
                    @endif
                </div>
                @if ($ev->contact_note)                                            {{-- Catatan tambahan kontak jika tersedia --}}
                    <div class="contact-note">                                     {{-- Kotak sorotan informasi kontak tambahan --}}
                        <i class="bi bi-chat-left-text-fill"></i>                  {{-- Ikon catatan kontak --}}
                        <div>                                                      {{-- Kontainer judul dan isi catatan --}}
                            <b>Informasi kontak tambahan</b>                       {{-- Label judul catatan --}}
                            <p>{{ $ev->contact_note }}</p>                         {{-- Teks catatan kontak tambahan --}}
                        </div>
                    </div>
                @endif
            @elseif ($ev->contact_info)                                       {{-- Fallback teks kontak lama --}}
                <p>{{ $ev->contact_info }}</p>                                {{-- Tampilkan teks contact_info --}}
            @else                                                             {{-- Jika penyelenggara tidak mencantumkan kontak --}}
                <p class="meta">Penyelenggara belum mencantumkan kontak.</p>  {{-- Pesan tidak ada kontak --}}
            @endif
        </div>
    </div>
</article>

@if (auth()->check())                                                                                      {{-- Form pelaporan event khusus pengguna yang sudah login --}}
    <details class="panel form" style="margin-top:16px">                                                   {{-- Panel lipat formulir laporan --}}
        <summary><b>Laporkan event ini</b></summary>                                                       {{-- Tombol buka/tutup form laporan --}}
        <form method="post" action="{{ route('events.report', $ev->id) }}" enctype="multipart/form-data">  {{-- Form POST kirim laporan beserta foto bukti --}}
            @csrf                                                                                          {{-- Token keamanan CSRF --}}
            <label for="reason">Alasan</label>                                                             {{-- Label dropdown alasan laporan --}}
            <select id="reason" name="reason">                                                             {{-- Pilihan alasan pelanggaran --}}
                <option>Informasi salah</option>                                                           {{-- Pilihan informasi salah --}}
                <option>Mencurigakan atau penipuan</option>                                                {{-- Pilihan penipuan --}}
                <option>Konten tidak pantas</option>                                                       {{-- Pilihan konten tidak pantas --}}
                <option>Lainnya</option>                                                                   {{-- Pilihan alasan lain --}}
            </select>
            <label for="rdesc">Keterangan</label>                         {{-- Label keterangan laporan --}}
            <textarea id="rdesc" name="description" rows="3"></textarea>  {{-- Input detail keterangan laporan --}}

            <div data-photo-picker data-max="3" data-max-mb="2">                  {{-- Komponen unggah multi-foto bukti dengan pratinjau JS --}}
                <label for="rphotos">Foto bukti {!! req_tag(false) !!}</label>    {{-- Label unggah foto bukti opsional --}}
                <input id="rphotos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-photo-input>  {{-- Input file multi-gambar --}}
                <p class="meta">Maksimal 3 foto (JPG/PNG/WEBP, 2 MB per foto). Foto dapat dihapus sebelum laporan dikirim.</p>  {{-- Petunjuk batas foto --}}
                <div class="photo-list" data-photo-list></div>                    {{-- Kontainer pratinjau foto terpilih --}}
                <p class="photo-error" data-photo-error role="alert" hidden></p>  {{-- Pesan error unggah foto --}}
            </div>
            <p><button>Kirim laporan</button></p>  {{-- Tombol kirim laporan --}}
        </form>
    </details>
@endif

@if ($related->isNotEmpty())                               {{-- Bagian daftar event terkait dalam kategori yang sama --}}
    <h2>Event terkait</h2>                                 {{-- Judul bagian event terkait --}}
    <div class="grid">                                     {{-- Grid kartu event terkait --}}
        @foreach ($related as $r)                          {{-- Iterasi tiap event terkait --}}
            @include('partials.event-card', ['ev' => $r])  {{-- Render komponen kartu event --}}
        @endforeach
    </div>
@endif

@if ($hasCoords && $ev->mode !== 'online')                                                                   {{-- Muat library Leaflet.js hanya jika event offline memiliki koordinat peta --}}
    @push('head')                                                                                            {{-- Sisipkan CSS Leaflet ke bagian head layout --}}
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">  {{-- Stylesheet peta Leaflet --}}
    @endpush
    @push('scripts')                                                                                 {{-- Sisipkan skrip peta Leaflet ke bagian akhir body --}}
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>  {{-- Library peta Leaflet --}}
        <script>
            var mapEl = document.getElementById('map'); // Mengambil elemen wadah peta
            var pos = [parseFloat(mapEl.dataset.lat), parseFloat(mapEl.dataset.lng)]; // Membaca koordinat latitude dan longitude
            var map = L.map('map').setView(pos, 15); // Menginisialisasi peta dengan zoom level 15
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map); // Memuat layer peta OpenStreetMap
            L.marker(pos).addTo(map); // Menambahkan pin penanda lokasi event
        </script>
    @endpush
@endif
@endsection  {{-- Menutup section content --}}
