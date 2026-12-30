{{-- Fungsi file: Halaman konfirmasi keluar dari akun (digunakan sebagai fallback saat JavaScript modal tidak aktif). --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                                  {{-- Membuka section konten utama --}}
<form class="panel form confirm-card" method="post" action="{{ route('logout') }}">  {{-- Form POST konfirmasi logout --}}
    @csrf                                                                            {{-- Token keamanan CSRF --}}
    <h1>Keluar dari akun?</h1>                                                       {{-- Judul konfirmasi --}}
    <p>Apakah Anda yakin ingin keluar dari akun?</p>                                 {{-- Pesan konfirmasi --}}
    <div class="row">                                                                {{-- Baris tombol aksi --}}
        <a class="btn alt" href="{{ route('home') }}">Batal</a>                      {{-- Tombol batal kembali ke Home --}}
        <button class="btn danger">Ya, Keluar</button>                               {{-- Tombol konfirmasi keluar --}}
    </div>
</form>
@endsection  {{-- Menutup section content --}}
