{{-- Fungsi file: Halaman pratinjau detail lengkap pengajuan event bagi admin sebelum menyetujui, meminta revisi, atau menolak. --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')  {{-- Mengisi area konten admin --}}
@php
    $hasCoords = $ev->latitude !== null && $ev->longitude !== null;  // Mengecek ketersediaan koordinat peta
    $sameDay = date('Y-m-d', strtotime((string) $ev->start_at)) === date('Y-m-d', strtotime((string) $ev->end_at));  // Mengecek apakah dimulai dan selesai di hari sama
    $timeOf = fn ($t) => date('H:i', strtotime((string) $t));       // Helper format jam HH:MM
    $mapsLink = $ev->maps_url ?: ($hasCoords ? 'https://www.google.com/maps?q=' . (float) $ev->latitude . ',' . (float) $ev->longitude : null);  // Tautan Google Maps event
@endphp

<p class="row" style="margin-bottom:14px">  {{-- Baris navigasi kembali ke daftar verifikasi --}}
    <a class="btn alt sm" href="{{ route('admin.reviews.index', ['status' => $ev->status]) }}"><i class="bi bi-arrow-left"></i> Kembali ke Verifikasi Event</a>  {{-- Tautan kembali sesuai tab status --}}
    @if ($ev->status === 'approved')  {{-- Tautan ke halaman publik jika sudah disetujui --}}
        <a class="btn alt sm" href="{{ route('events.show', $ev->slug) }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Halaman publik</a>  {{-- Tautan publik --}}
    @endif
</p>

<article class="panel detail">  {{-- Kontainer detail lengkap pengajuan event --}}
    <div class="poster-box">    {{-- Kolom gambar poster --}}
        <img src="{{ poster_url($ev->poster_path) }}" alt="Poster {{ $ev->title }}">  {{-- Poster event --}}
    </div>

    <div class="detail-main">  {{-- Kolom informasi utama pengajuan --}}
        <div class="ev-tags">  {{-- Baris badge status, kategori, dan mode --}}
            {!! status_badge_html($ev->status) !!}                                          {{-- Badge status verifikasi --}}
            <span class="badge">{{ $ev->category?->name ?? '-' }}</span>                    {{-- Badge kategori event --}}
            <span class="badge">{{ $ev->mode === 'online' ? 'Online' : 'Offline' }}</span>  {{-- Badge mode acara --}}
            @if ($ev->is_demo)                                                              {{-- Penanda jika event demo --}}
                <span class="badge demo">Data demo</span>                                   {{-- Badge data demo --}}
            @endif
        </div>
        <h1>{{ $ev->title }}</h1>  {{-- Judul lengkap event --}}

        <ul class="facts">  {{-- Daftar rincian lengkap pengajuan untuk diperiksa admin --}}
            <li>            {{-- Rincian jadwal mulai dan selesai --}}
                <i class="bi bi-calendar-event"></i>  {{-- Ikon kalender --}}
                <div>                                 {{-- Kontainer teks jadwal --}}
                    <b>Waktu pelaksanaan</b>          {{-- Label jadwal --}}
                    @if ($sameDay)                    {{-- Jika satu hari --}}
                        <span>{{ tgl($ev->start_at) }}, {{ $timeOf($ev->start_at) }} &ndash; {{ $timeOf($ev->end_at) }} WIB</span>  {{-- Tanggal dan jam --}}
                    @else                             {{-- Jika lintas hari --}}
                        <span>Mulai: {{ tgl($ev->start_at) }}, {{ $timeOf($ev->start_at) }} WIB<br>  {{-- Waktu mulai --}}
                            Selesai: {{ tgl($ev->end_at) }}, {{ $timeOf($ev->end_at) }} WIB</span>    {{-- Waktu selesai --}}
                    @endif
                </div>
            </li>
            <li>  {{-- Rincian lokasi lengkap --}}
                <i class="bi bi-geo-alt"></i>  {{-- Ikon lokasi --}}
                <div>                          {{-- Kontainer teks lokasi --}}
                    <b>Lokasi</b>              {{-- Label lokasi --}}
                    @if ($ev->mode === 'online')  {{-- Jika acara daring --}}
                        <span>Online (acara daring)</span>  {{-- Keterangan acara online --}}
                    @else                      {{-- Jika acara tatap muka --}}
                        <span>                 {{-- Detail alamat lengkap per komponen --}}
                            @if ($ev->venue_name)<strong>{{ $ev->venue_name }}</strong><br>@endif  {{-- Nama tempat/gedung --}}
                            {{ $ev->address ?: '-' }}<br>                                          {{-- Alamat gabungan --}}
                            <small class="meta">                                                   {{-- Rincian komponen wilayah --}}
                                Kecamatan: {{ $ev->district ?: '-' }}                              {{-- Nama kecamatan --}}
                                @if ($ev->village) &bull; {{ ucfirst($ev->village->type) }}: {{ $ev->village->name }}@endif  {{-- Nama desa/kelurahan --}}
                                @if ($ev->rt_rw) &bull; RT/RW: {{ $ev->rt_rw }}@endif              {{-- RT/RW --}}
                                @if ($ev->postal_code) &bull; Kode Pos: {{ $ev->postal_code }}@endif  {{-- Kode pos --}}
                            </small>
                        </span>
                    @endif
                </div>
            </li>
            <li>  {{-- Rincian biaya dan tautan pendaftaran --}}
                <i class="bi bi-cash-coin"></i>  {{-- Ikon biaya --}}
                <div>                            {{-- Kontainer teks biaya --}}
                    <b>Biaya &amp; Pendaftaran</b>  {{-- Label biaya --}}
                    <span>                       {{-- Nominal biaya dan link daftar --}}
                        <span class="price-tag">{{ harga_event($ev) }}</span>  {{-- Harga event --}}
                        @if ($ev->registration_url)                            {{-- Tautan pendaftaran jika diisi --}}
                            <br><a href="{{ safe_url($ev->registration_url) }}" target="_blank" rel="noopener">{{ $ev->registration_url }}</a>  {{-- URL pendaftaran --}}
                        @endif
                    </span>
                </div>
            </li>
            <li>  {{-- Rincian penyelenggara --}}
                <i class="bi bi-people"></i>  {{-- Ikon penyelenggara --}}
                <div><b>Penyelenggara</b><span>{{ $ev->organizer_name }}</span></div>  {{-- Nama penyelenggara --}}
            </li>
            <li>  {{-- Rincian identitas pengaju dan waktu pengajuan --}}
                <i class="bi bi-person-badge"></i>  {{-- Ikon pengaju --}}
                <div>                               {{-- Kontainer identitas pengaju --}}
                    <b>Pengaju</b>                  {{-- Label pengaju --}}
                    <span>                          {{-- Nama, email, dan waktu --}}
                        {{ $ev->user?->name ?? '-' }} ({{ $ev->user?->email ?? '-' }})<br>  {{-- Identitas akun pengaju --}}
                        <small class="meta">Diajukan: {{ tgl($ev->created_at) }} &bull; Diperbarui: {{ tgl($ev->updated_at) }}</small>  {{-- Tanggal buat dan update --}}
                    </span>
                </div>
            </li>
        </ul>

        <div class="detail-section">  {{-- Bagian deskripsi lengkap event --}}
            <h2>Deskripsi lengkap</h2>  {{-- Subjudul deskripsi --}}
            <div class="detail-desc">{{ $ev->description }}</div>  {{-- Isi lengkap deskripsi --}}
        </div>

        @if ($ev->mode !== 'online' && ($hasCoords || $mapsLink))  {{-- Bagian peta dan tautan Google Maps --}}
            <div class="detail-section">                           {{-- Kontainer peta lokasi --}}
                <h2>Peta &amp; Google Maps</h2>                    {{-- Subjudul peta --}}
                @if ($hasCoords)                                   {{-- Tampilkan peta Leaflet jika koordinat tersedia --}}
                    <div id="map" data-lat="{{ $ev->latitude }}" data-lng="{{ $ev->longitude }}"></div>  {{-- Elemen peta --}}
                @endif
                @if ($mapsLink)  {{-- Tampilkan tautan Google Maps asli --}}
                    <p><a class="btn alt sm" href="{{ safe_url($mapsLink) }}" rel="noopener" target="_blank"><i class="bi bi-map"></i> Buka di Google Maps</a></p>  {{-- Tombol buka Google Maps --}}
                @endif
            </div>
        @endif

        <div class="detail-section">  {{-- Bagian seluruh kontak yang dicantumkan pengaju --}}
            <h2>Kontak narahubung</h2>  {{-- Subjudul kontak --}}
            <dl class="rv-meta">        {{-- Daftar seluruh kolom kontak --}}
                <div><dt>Narahubung</dt><dd>{{ $ev->contact_name ?: '-' }}</dd></div>       {{-- Nama narahubung --}}
                <div><dt>Telepon/WA</dt><dd>{{ $ev->contact_phone ?: '-' }}</dd></div>      {{-- Nomor telepon/WA --}}
                <div><dt>Email</dt><dd>{{ $ev->contact_email ?: '-' }}</dd></div>           {{-- Email narahubung --}}
                <div><dt>Instagram</dt><dd>{{ $ev->contact_instagram ? '@' . $ev->contact_instagram : '-' }}</dd></div>  {{-- Akun Instagram --}}
                <div><dt>Website</dt><dd>{{ $ev->contact_website ?: '-' }}</dd></div>       {{-- Website resmi --}}
                <div><dt>Media sosial</dt><dd>{{ $ev->contact_social ?: '-' }}</dd></div>   {{-- Media sosial lain --}}
            </dl>
            @if ($ev->contact_note)  {{-- Catatan kontak tambahan jika ada --}}
                <p class="meta">Catatan kontak: {{ $ev->contact_note }}</p>  {{-- Isi catatan kontak --}}
            @endif
        </div>

        @if ($ev->reviews->isNotEmpty())  {{-- Riwayat pemeriksaan dan catatan admin sebelumnya --}}
            <div class="detail-section">  {{-- Kontainer riwayat pemeriksaan --}}
                <h2>Riwayat pemeriksaan admin</h2>  {{-- Subjudul riwayat --}}
                @foreach ($ev->reviews->sortByDesc('id') as $rev)  {{-- Iterasi dari catatan terbaru --}}
                    <div class="rv-note" style="margin-bottom:8px">  {{-- Kotak satu riwayat keputusan --}}
                        {!! status_badge_html($rev->status) !!}      {{-- Status keputusan --}}
                        <small class="meta">oleh {{ $rev->admin?->name ?? 'Admin' }} &bull; {{ tgl($rev->created_at) }}</small>  {{-- Nama admin dan tanggal --}}
                        @if ($rev->note)                             {{-- Isi catatan jika ada --}}
                            <p style="margin:6px 0 0">{{ $rev->note }}</p>  {{-- Teks catatan --}}
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($actions)  {{-- Form keputusan moderasi admin langsung di halaman detail --}}
            <div class="detail-section">  {{-- Bagian aksi verifikasi --}}
                <h2>Keputusan verifikasi</h2>  {{-- Subjudul keputusan --}}
                <form method="post" action="{{ route('admin.reviews.decide') }}" class="rv-actions" onsubmit="return confirm('Simpan keputusan ini?')">  {{-- Form POST keputusan --}}
                    @csrf                                                    {{-- Token keamanan CSRF --}}
                    <input type="hidden" name="id" value="{{ $ev->id }}">    {{-- ID event target --}}
                    <input type="hidden" name="back" value="{{ $ev->status }}">  {{-- Tab status asal --}}
                    <input name="note" placeholder="Catatan admin (wajib untuk revisi/tolak)" aria-label="Catatan admin">  {{-- Input catatan admin --}}
                    @foreach ($actions as $a)                                {{-- Render tombol sesuai transisi yang diizinkan --}}
                        <button class="btn {{ $buttons[$a][1] }}" name="act" value="{{ $a }}">{{ $buttons[$a][0] }}</button>  {{-- Tombol keputusan --}}
                    @endforeach
                </form>
            </div>
        @endif
    </div>
</article>

@if ($hasCoords && $ev->mode !== 'online')  {{-- Muat library Leaflet jika event memiliki koordinat peta --}}
    @push('head')                           {{-- Sisipkan CSS Leaflet ke head --}}
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">  {{-- Stylesheet Leaflet --}}
    @endpush
    @push('scripts')  {{-- Sisipkan skrip peta ke akhir body --}}
        <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>  {{-- Library Leaflet JS --}}
        <script>
            var mapEl = document.getElementById('map'); // Mengambil elemen wadah peta
            var pos = [parseFloat(mapEl.dataset.lat), parseFloat(mapEl.dataset.lng)]; // Membaca koordinat latitude dan longitude
            var map = L.map('map').setView(pos, 15); // Menginisialisasi peta dengan zoom level 15
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map); // Memuat layer peta OpenStreetMap
            L.marker(pos).addTo(map); // Menambahkan pin penanda lokasi event
        </script>
    @endpush
@endif
@endsection  {{-- Menutup section admin_content --}}
