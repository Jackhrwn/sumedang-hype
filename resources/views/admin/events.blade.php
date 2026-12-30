{{-- Fungsi file: Halaman manajemen semua event di panel admin (tab aktif & arsip, pencarian judul, toggle unggulan, arsip, dan pulihkan). --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')  {{-- Mengisi area konten admin --}}
<h1>Semua Event</h1>       {{-- Judul halaman --}}
<div class="tabs">         {{-- Tab switch antara event Aktif dan Arsip --}}
    <a class="tab {{ $archived ? '' : 'on' }}" href="{{ route('admin.events.index') }}">Aktif ({{ $counts['active'] }})</a>  {{-- Tab event aktif --}}
    <a class="tab {{ $archived ? 'on' : '' }}" href="{{ route('admin.events.index', ['view' => 'archive']) }}">Arsip ({{ $counts['archived'] }})</a>  {{-- Tab event diarsipkan --}}
</div>

@if ($archived)  {{-- Keterangan khusus tab Arsip --}}
    <div class="infobox"><i class="bi bi-archive"></i><span>Event di tab ini diarsipkan: disembunyikan dari publik dan dari antrean verifikasi, tetapi datanya tetap aman. Tekan Kembalikan untuk memulihkannya.</span></div>  {{-- Info arsip --}}
@else            {{-- Keterangan khusus tab Aktif --}}
    <div class="infobox"><i class="bi bi-star"></i><span><b>Unggulan</b> menampilkan event di bagian Pilihan Event pada beranda (hanya event berstatus disetujui yang tampil di publik). <b>Arsipkan</b> memindahkan event ke tab Arsip.</span></div>  {{-- Info unggulan dan arsip --}}
@endif

<form class="row" method="get" action="{{ route('admin.events.index') }}" style="margin-bottom:14px">  {{-- Form pencarian judul event --}}
    @if ($archived)                                                                                    {{-- Pertahankan parameter view=archive saat mencari di tab arsip --}}
        <input type="hidden" name="view" value="archive">                                              {{-- Input tersembunyi tab arsip --}}
    @endif
    <input type="search" name="q" value="{{ $q }}" placeholder="Cari judul" aria-label="Cari judul" style="max-width:320px">  {{-- Input kata kunci judul --}}
    <button>Cari</button>  {{-- Tombol cari --}}
</form>

@if ($rows->isEmpty())              {{-- Jika hasil pencarian atau daftar kosong --}}
    <div class="panel form">{{ $archived ? 'Belum ada event yang diarsipkan.' : 'Tidak ada event ditemukan.' }}</div>  {{-- Pesan kosong --}}
@else                               {{-- Jika ada daftar event untuk ditampilkan --}}
<div class="tbl-wrap">              {{-- Pembungkus tabel agar responsif di layar kecil --}}
    <table class="tbl tbl-events">  {{-- Tabel daftar semua event --}}
        <colgroup>                  {{-- Pengaturan lebar proporsional kolom tabel --}}
            <col style="width:34%"><col style="width:14%"><col style="width:22%"><col style="width:12%"><col style="width:18%">  {{-- Lebar kolom tabel: Event, Jadwal, Lokasi dan biaya, Status, Aksi --}}
        </colgroup>
        <thead>                                                                                          {{-- Kepala tabel --}}
            <tr><th>Event</th><th>Jadwal</th><th>Lokasi dan biaya</th><th>Status</th><th>Aksi</th></tr>  {{-- Nama kolom --}}
        </thead>
        <tbody>                                        {{-- Isi baris tabel --}}
            @foreach ($rows as $r)                     {{-- Iterasi tiap event --}}
                <tr>                                   {{-- Baris data event --}}
                    <td>                               {{-- Kolom poster, judul, unggulan, dan kategori --}}
                        <div class="ev-row">           {{-- Tata letak thumbnail dan teks --}}
                            <img class="ev-thumb" src="{{ poster_url($r->poster_path) }}" alt="Poster {{ $r->title }}" loading="lazy">  {{-- Thumbnail poster --}}
                            <div class="ev-row-text">  {{-- Informasi teks event --}}
                                @if ($r->is_featured)  {{-- Tampilkan badge bintang jika termasuk event unggulan --}}
                                    <span class="star" title="Event unggulan"><i class="bi bi-star-fill"></i> Unggulan</span><br>  {{-- Badge unggulan --}}
                                @endif
                                <b>{{ $r->title }}</b>  {{-- Judul event --}}
                                <small class="meta">{{ $r->category?->name ?? '-' }} &bull; {{ $r->organizer_name }}</small>  {{-- Kategori dan penyelenggara --}}
                            </div>
                        </div>
                    </td>
                    <td>                                                                                     {{-- Kolom jadwal mulai --}}
                        {{ date('d/m/Y', strtotime((string) $r->start_at)) }}<br>                            {{-- Tanggal mulai --}}
                        <small class="meta">{{ date('H:i', strtotime((string) $r->start_at)) }} WIB</small>  {{-- Jam mulai --}}
                    </td>
                    <td>                        {{-- Kolom lokasi dan harga --}}
                        <div class="ev-facts">  {{-- Daftar ringkas lokasi dan biaya --}}
                            <span><i class="bi bi-geo-alt"></i> {{ $r->mode === 'online' ? 'Online' : ($r->venue_name ? $r->venue_name . ', ' . $r->district : $r->district) }}</span>  {{-- Lokasi acara --}}
                            <span class="price-chip {{ $r->price_type === 'free' ? 'free' : 'paid' }}"><i class="bi bi-cash-coin"></i> {{ harga_event($r) }}</span>  {{-- Biaya acara --}}
                        </div>
                    </td>
                    <td>{!! status_badge_html($r->status) !!}</td>                                            {{-- Kolom badge status moderasi --}}
                    <td>                                                                                      {{-- Kolom tombol aksi --}}
                        <form method="post" action="{{ route('admin.events.action') }}" class="acts">         {{-- Form POST aksi event --}}
                            @csrf                                                                             {{-- Token keamanan CSRF --}}
                            <input type="hidden" name="id" value="{{ $r->id }}">                              {{-- ID event target --}}
                            <input type="hidden" name="view" value="{{ $archived ? 'archive' : 'active' }}">  {{-- Penanda tab asal --}}
                            @if ($archived)                                                                   {{-- Aksi di tab Arsip: pulihkan event --}}
                                <button class="btn sm" name="act" value="restore"><i class="bi bi-arrow-counterclockwise"></i> Kembalikan</button>  {{-- Tombol kembalikan --}}
                            @else                                                                             {{-- Aksi di tab Aktif: toggle unggulan dan arsipkan --}}
                                <button class="btn alt sm" name="act" value="feature"                                {{-- Tombol toggle unggulan (mulai tag) --}}
                                        title="Tandai atau lepas sebagai event unggulan (tampil di Pilihan Event)">  {{-- Tombol toggle unggulan --}}
                                    <i class="bi bi-star{{ $r->is_featured ? '-fill' : '' }}"></i>                   {{-- Ikon bintang --}}
                                    {{ $r->is_featured ? 'Lepas' : 'Unggulkan' }}                                    {{-- Label dinamis --}}
                                </button>
                                <button class="btn sm" name="act" value="archive"                                                        {{-- Tombol arsipkan event (mulai tag) --}}
                                        onclick="return confirm('Arsipkan event ini?')"><i class="bi bi-archive"></i> Arsipkan</button>  {{-- Tombol arsipkan --}}
                            @endif
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection  {{-- Menutup section admin_content --}}
