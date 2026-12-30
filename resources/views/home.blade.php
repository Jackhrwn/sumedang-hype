{{-- Fungsi file: Halaman beranda utama (Home) yang menampilkan pencarian, pemilih kategori AJAX, bagian Pilihan/Terdekat/Terbaru, dan ajakan ajukan event. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                                                          {{-- Membuka section konten utama --}}
<section class="hero">                                                                                       {{-- Bagian banner hero pencarian di atas beranda --}}
    <h1>Ada acara apa di Sumedang?</h1>                                                                      {{-- Judul utama hero --}}
    <p>Cari keseruan, temukan komunitas, dan buat akhir pekanmu lebih seru.</p>                              {{-- Deskripsi ajakan hero --}}
    <form action="{{ route('events.index') }}" method="get">                                                 {{-- Form pencarian event menuju halaman jelajah --}}
        <input type="search" name="q" placeholder="Cari konser, seminar, bazar..." aria-label="Cari event">  {{-- Input kata kunci pencarian --}}
        <button class="btn alt">Jelajahi Event</button>                                                      {{-- Tombol kirim pencarian --}}
    </form>
</section>

<h2>Kategori</h2>                                                                                    {{-- Judul bagian pemilih kategori --}}
<div class="cats" data-category-picker data-endpoint="{{ route('events.category') }}">               {{-- Daftar kartu kategori dengan pemicu AJAX --}}
    <a class="card" href="{{ route('events.index') }}" data-category="" data-category-name="Semua">  {{-- Kartu filter semua kategori --}}
        <i class="bi bi-grid"></i>Semua                                                              {{-- Ikon grid dan label Semua --}}
    </a>
    @foreach ($categories as $c)  {{-- Iterasi seluruh kategori aktif --}}
        <a class="card" href="{{ route('events.index', ['cat' => $c->slug]) }}"  {{-- Tautan kartu kategori sesuai slug kategori --}}
           data-category="{{ $c->slug }}" data-category-name="{{ $c->name }}">   {{-- Tautan kategori dengan atribut data-category untuk JS --}}
            {!! category_icon_html($c) !!}{{ $c->name }}                        {{-- Logo atau ikon kategori beserta namanya --}}
        </a>
    @endforeach
</div>
<p class="meta cat-hint" data-category-hint>Pilih kategori untuk melihat event terbaru di kategori tersebut.</p>  {{-- Petunjuk penggunaan filter kategori --}}

<section class="cat-results" id="category-results" data-events-url="{{ route('events.index') }}" aria-live="polite" hidden>  {{-- Kontainer hasil event per kategori via AJAX (tersembunyi di awal) --}}
    <div class="cat-results-head">                                                                  {{-- Baris judul kategori terpilih dan tombol Lihat semua --}}
        <h2 data-category-title>Event kategori</h2>                                                 {{-- Judul kategori yang diperbarui oleh JS --}}
        <a class="btn alt sm" data-category-all href="{{ route('events.index') }}">Lihat semua</a>  {{-- Tautan lihat semua event di kategori tersebut --}}
    </div>
    <div data-category-body>  {{-- Kontainer isi kartu event yang diisi hasil AJAX --}}
        <div class="cat-loading" role="status"><span class="spinner" aria-hidden="true"></span><span>Memuat event...</span></div>  {{-- Indikator loading --}}
    </div>
</section>

@foreach ($sections as $heading => $list)  {{-- Iterasi bagian event di Home (Pilihan Event, Event Terdekat, Baru Ditambahkan) --}}
    @php
        $items = $heading === 'Event Terdekat' ? $near['events'] : $list; // Untuk Event Terdekat gunakan hasil pengurutan lokasi pengguna
    @endphp
    <h2>{{ $heading }}</h2>                              {{-- Judul bagian event --}}
    @if ($heading === 'Event Terdekat')                  {{-- Tampilkan kotak keterangan acuan lokasi pada bagian Event Terdekat --}}
        <div class="geo-box">                            {{-- Kotak info status lokasi terdekat --}}
            <span class="grow">                          {{-- Teks keterangan sumber lokasi --}}
                @if ($location['source'] === 'profile')  {{-- Jika lokasi diambil dari profil pengguna --}}
                    <i class="bi bi-house-door"></i> Diurutkan berdasarkan alamat di <a href="{{ route('profile.index') }}">profilmu</a>{{ $near['mode'] === 'district' ? ' (kecamatan yang sama lebih dulu; jarak tampil bila profil dan event memiliki link Google Maps)' : '' }}.  {{-- Info pengurutan berbasis profil --}}
                @elseif (auth()->check())                {{-- Jika sudah login tapi belum melengkapi alamat profil --}}
                    <i class="bi bi-info-circle"></i> Lengkapi kecamatan atau link Google Maps di <a href="{{ route('profile.index') }}">profilmu</a> agar event diurutkan dari yang terdekat.  {{-- Ajakan melengkapi profil --}}
                @else                                    {{-- Jika pengunjung belum login --}}
                    <i class="bi bi-info-circle"></i> <a href="{{ route('login') }}">Masuk</a> dan lengkapi alamat profil agar event diurutkan dari yang terdekat. Untuk saat ini tampil event mendatang terbaru.  {{-- Ajakan masuk --}}
                @endif
            </span>
        </div>
    @endif

    @if (empty($items) || (is_object($items) && $items->isEmpty()))  {{-- Jika bagian ini belum memiliki event --}}
        <p class="meta">Belum ada event.</p>                         {{-- Pesan kosong --}}
    @else                                                            {{-- Jika terdapat event untuk ditampilkan --}}
        <div class="grid">                                           {{-- Grid daftar kartu event --}}
            @foreach ($items as $ev)                                 {{-- Render tiap kartu event --}}
                @include('partials.event-card', ['ev' => $ev])       {{-- Menyertakan komponen event-card --}}
            @endforeach
        </div>
    @endif
@endforeach

<section class="hero" style="margin-top:32px">                                               {{-- Banner ajakan di bagian bawah beranda untuk mengajukan event --}}
    <h2 style="margin:0">Punya acara sendiri?</h2>                                           {{-- Judul ajakan --}}
    <p>Bagikan event komunitas, kampus, atau organisasimu agar lebih banyak orang tahu.</p>  {{-- Deskripsi ajakan --}}
    <a class="btn alt" href="{{ route('submissions.create') }}">Ajukan Event</a>             {{-- Tombol menuju form pengajuan event --}}
</section>
@endsection  {{-- Menutup section content --}}
