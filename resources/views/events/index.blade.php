{{-- Fungsi file: Halaman jelajah semua event dengan formulir filter pencarian, kategori, tanggal, kecamatan, harga, mode, dan paginasi. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')  {{-- Membuka section konten utama --}}
@php
    $g = fn (string $k) => $query[$k] ?? ''; // Helper singkat mengambil nilai filter query string
@endphp
<div class="page-head">                                             {{-- Bagian kepala halaman --}}
    <h1>Jelajahi Event</h1>                                         {{-- Judul halaman --}}
    <p class="meta">Semua event yang sudah diverifikasi admin.</p>  {{-- Subjudul keterangan --}}
</div>

<form class="panel form filter-panel" method="get" action="{{ route('events.index') }}">  {{-- Form filter event metode GET --}}
    <div class="search-row">                                                              {{-- Baris input pencarian kata kunci --}}
        <input type="search" name="q" value="{{ $g('q') }}" placeholder="Cari judul atau deskripsi" aria-label="Cari judul event">  {{-- Input teks pencarian --}}
        <button>Cari</button>                                                             {{-- Tombol kirim pencarian --}}
    </div>
    <div class="grid">                                                                                        {{-- Grid kolom dropdown filter --}}
        <div>                                                                                                 {{-- Kolom filter kategori --}}
            <label for="f-cat">Kategori</label>                                                               {{-- Label kategori --}}
            <select id="f-cat" name="cat">                                                                    {{-- Dropdown pilihan kategori --}}
                <option value="">Semua</option>                                                               {{-- Opsi semua kategori --}}
                @foreach ($categories as $c)                                                                  {{-- Iterasi daftar kategori aktif --}}
                    <option value="{{ $c->slug }}" @selected($g('cat') === $c->slug)>{{ $c->name }}</option>  {{-- Opsi kategori dengan status terpilih --}}
                @endforeach
            </select>
        </div>
        <div>                                                                     {{-- Kolom filter tanggal --}}
            <label for="f-date">Tanggal</label>                                   {{-- Label tanggal --}}
            <input id="f-date" type="date" name="date" value="{{ $g('date') }}">  {{-- Input pemilih tanggal --}}
        </div>
        <div>                                                                                                      {{-- Kolom filter kecamatan --}}
            <label for="f-dist">Kecamatan</label>                                                                  {{-- Label kecamatan --}}
            <select id="f-dist" name="district">                                                                   {{-- Dropdown daftar kecamatan Sumedang --}}
                <option value="">Semua kecamatan</option>                                                          {{-- Opsi semua kecamatan --}}
                @foreach ($districts as $d)                                                                        {{-- Iterasi daftar kecamatan --}}
                    <option value="{{ $d->name }}" @selected($g('district') === $d->name)>{{ $d->name }}</option>  {{-- Opsi kecamatan --}}
                @endforeach
            </select>
        </div>
        <div>                                                                             {{-- Kolom filter harga --}}
            <label for="f-price">Harga</label>                                            {{-- Label harga --}}
            <select id="f-price" name="price">                                            {{-- Dropdown gratis/berbayar --}}
                <option value="">Semua</option>                                           {{-- Opsi semua harga --}}
                <option value="free" @selected($g('price') === 'free')>Gratis</option>    {{-- Opsi gratis --}}
                <option value="paid" @selected($g('price') === 'paid')>Berbayar</option>  {{-- Opsi berbayar --}}
            </select>
        </div>
        <div>                                                                                 {{-- Kolom filter mode acara --}}
            <label for="f-mode">Mode</label>                                                  {{-- Label mode --}}
            <select id="f-mode" name="mode">                                                  {{-- Dropdown offline/online --}}
                <option value="">Semua</option>                                               {{-- Opsi semua mode --}}
                <option value="offline" @selected($g('mode') === 'offline')>Offline</option>  {{-- Opsi tatap muka --}}
                <option value="online" @selected($g('mode') === 'online')>Online</option>     {{-- Opsi daring --}}
            </select>
        </div>
        <div>                                                                         {{-- Kolom filter urutan hasil --}}
            <label for="f-sort">Urutkan</label>                                       {{-- Label urutkan --}}
            <select id="f-sort" name="sort">                                          {{-- Dropdown pilihan urutan --}}
                <option value="">Terdekat</option>                                    {{-- Urut berdasarkan jadwal terdekat --}}
                <option value="new" @selected($g('sort') === 'new')>Terbaru</option>  {{-- Urut berdasarkan tanggal publikasi terbaru --}}
            </select>
        </div>
    </div>
    <div class="filter-actions">                                                {{-- Baris tombol terapkan dan reset filter --}}
        <button>Terapkan filter</button>                                        {{-- Tombol submit filter --}}
        <a class="btn alt" href="{{ route('events.index') }}">Reset filter</a>  {{-- Tautan hapus semua filter --}}
    </div>
</form>

@if ($events->isEmpty())                                                    {{-- Jika tidak ada event yang sesuai filter --}}
    <div class="panel form">                                                {{-- Kotak pesan hasil kosong --}}
        <b>Belum ada event yang cocok.</b>                                  {{-- Judul pesan kosong --}}
        <p>Coba kata kunci lain atau hapus filter.</p>                      {{-- Saran untuk pengguna --}}
        <a class="btn" href="{{ route('events.index') }}">Hapus filter</a>  {{-- Tombol reset filter --}}
    </div>
@else                                                                                               {{-- Jika terdapat event hasil filter --}}
    <p class="results-info">Menampilkan {{ $events->count() }} event pada halaman {{ $page }}.</p>  {{-- Info jumlah hasil halaman ini --}}
    <div class="grid">                                                                              {{-- Grid kartu event --}}
        @foreach ($events as $ev)                                                                   {{-- Iterasi tiap event --}}
            @include('partials.event-card', ['ev' => $ev])                                          {{-- Render komponen kartu event --}}
        @endforeach
    </div>
    <p class="row pager">  {{-- Navigasi paginasi halaman sebelumnya/berikutnya --}}
        @if ($page > 1)    {{-- Tampilkan tombol Sebelumnya jika bukan halaman 1 --}}
            <a class="btn alt sm" href="{{ route('events.index', array_merge($query, ['page' => $page - 1])) }}">Sebelumnya</a>  {{-- Tautan halaman sebelumnya --}}
        @endif
        @if ($events->count() === $perPage)  {{-- Tampilkan tombol Berikutnya jika jumlah item mencapai batas per halaman --}}
            <a class="btn alt sm" href="{{ route('events.index', array_merge($query, ['page' => $page + 1])) }}">Berikutnya</a>  {{-- Tautan halaman berikutnya --}}
        @endif
    </p>
@endif
@endsection  {{-- Menutup section content --}}
