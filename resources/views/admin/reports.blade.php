{{-- Fungsi file: Halaman daftar laporan pelanggaran event dari pengguna yang masih terbuka beserta foto bukti dan aksi penyelesaian admin. --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')                                  {{-- Mengisi area konten admin --}}
<h1>Laporan Event</h1>                                     {{-- Judul halaman --}}
@if ($rows->isEmpty())                                     {{-- Jika tidak ada laporan yang berstatus terbuka --}}
    <div class="panel form">Tidak ada laporan baru.</div>  {{-- Pesan kosong --}}
@endif

@foreach ($rows as $r)                                                                                              {{-- Iterasi setiap laporan terbuka --}}
    <form method="post" action="{{ route('admin.reports.resolve') }}" class="card pad" style="margin-bottom:12px">  {{-- Form penyelesaian satu laporan --}}
        @csrf                                                                                                       {{-- Token keamanan CSRF --}}
        <input type="hidden" name="id" value="{{ $r->id }}">                                                        {{-- ID laporan target --}}
        <b>{{ $r->event?->title ?? 'Event (telah diarsipkan)' }}</b>                                                {{-- Judul event yang dilaporkan --}}
        <p class="meta">Pelapor: {{ $r->user?->name ?? '-' }} &bull; Alasan: {{ $r->reason }} &bull; {{ tgl($r->created_at) }}</p>  {{-- Info pelapor, alasan, dan tanggal --}}
        <p>{!! nl2br(e($r->description)) !!}</p>                                                                    {{-- Deskripsi laporan dengan pemeliharaan baris baru yang aman --}}

        @if ($r->photos->isNotEmpty())                                                       {{-- Tampilkan galeri foto bukti jika dilampirkan --}}
            <b class="meta">Foto bukti (klik untuk memperbesar)</b>                          {{-- Label galeri foto --}}
            <div class="report-photos">                                                      {{-- Kontainer thumbnail foto bukti --}}
                @foreach ($r->photos as $i => $photo)                                        {{-- Iterasi setiap foto bukti --}}
                    <a href="{{ upload_url('reports', $photo->file_path) }}" data-lightbox>  {{-- Tautan lightbox perbesar gambar --}}
                        <img src="{{ upload_url('reports', $photo->file_path) }}" alt="Foto bukti {{ $i + 1 }} untuk laporan {{ $r->event?->title ?? '' }}" loading="lazy">  {{-- Thumbnail foto bukti --}}
                    </a>
                @endforeach
            </div>
        @else                                                          {{-- Jika pelapor tidak melampirkan foto --}}
            <p class="meta">Pelapor tidak melampirkan foto bukti.</p>  {{-- Keterangan tanpa foto --}}
        @endif

        <p class="row">                                                                                     {{-- Baris tombol aksi admin atas laporan --}}
            @if ($r->event)                                                                                 {{-- Jika event masih aktif, tampilkan tautan periksa halaman event --}}
                <a class="btn alt sm" href="{{ route('events.show', $r->event->slug) }}">Periksa event</a>  {{-- Tautan detail event --}}
            @endif
            <button class="btn sm" name="act" value="done">Tandai ditangani</button>  {{-- Tombol tandai selesai tanpa arsip --}}
            <button class="btn alt sm" name="act" value="archive"                            {{-- Tombol arsipkan event (mulai tag) --}}
                    onclick="return confirm('Arsipkan event ini?')">Arsipkan event</button>  {{-- Tombol arsipkan event sekaligus tutup laporan --}}
        </p>
    </form>
@endforeach
@endsection  {{-- Menutup section admin_content --}}
