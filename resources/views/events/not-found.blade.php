{{-- Fungsi file: Halaman error 404 khusus ketika event dengan slug tertentu tidak ditemukan atau belum dipublikasikan. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                          {{-- Membuka section konten utama --}}
<div class="panel form">                                                     {{-- Kartu pesan tidak ditemukan --}}
    <h1>404</h1>                                                             {{-- Kode status halaman --}}
    <p>Event tidak ditemukan.</p>                                            {{-- Pesan keterangan --}}
    <a class="btn" href="{{ route('events.index') }}">Lihat semua event</a>  {{-- Tombol kembali ke daftar event --}}
</div>
@endsection  {{-- Menutup section content --}}
