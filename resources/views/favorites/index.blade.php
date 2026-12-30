{{-- Fungsi file: Halaman daftar event yang disimpan sebagai favorit oleh pengguna. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                           {{-- Membuka section konten utama --}}
<h1>Favorit Saya</h1>                                                         {{-- Judul halaman --}}
@if ($events->isEmpty())                                                      {{-- Jika pengguna belum menyimpan event favorit --}}
    <div class="panel form">                                                  {{-- Kotak pesan kosong --}}
        <p>Belum ada event favorit.</p>                                       {{-- Keterangan kosong --}}
        <a class="btn" href="{{ route('events.index') }}">Jelajahi Event</a>  {{-- Tombol ajakan mencari event --}}
    </div>
@else                                                       {{-- Jika ada event favorit --}}
    <div class="grid">                                      {{-- Grid daftar kartu event favorit --}}
        @foreach ($events as $ev)                           {{-- Iterasi tiap event favorit --}}
            @include('partials.event-card', ['ev' => $ev])  {{-- Render komponen kartu event --}}
        @endforeach
    </div>
@endif
@endsection  {{-- Menutup section content --}}
