{{-- Fungsi file: Halaman formulir masuk (login) pengguna dengan email, password, tombol lihat sandi, dan tautan lupa password. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                            {{-- Membuka section konten utama --}}
<form class="panel form" method="post" action="{{ route('login.attempt') }}">  {{-- Form login metode POST --}}
    <div class="auth-logo">{!! logo_html('logo') !!}</div>                     {{-- Menampilkan logo SUMEDANG HYPE --}}
    <h1>Masuk</h1>                                                             {{-- Judul halaman masuk --}}
    <div class="hint">                                                         {{-- Kotak petunjuk akun --}}
        <i class="bi bi-info-circle"></i>                                      {{-- Ikon informasi --}}
        <span>Sudah pernah mendaftar? Akun yang kamu buat sebelumnya tetap tersimpan, jadi cukup masuk lagi dengan email dan password yang sama.</span>  {{-- Penjelasan akun tersimpan --}}
    </div>
    @if (!empty($info))                                                                  {{-- Tampilkan pesan ajakan login jika berasal dari fitur favorit --}}
        <div class="flash"><span>Masuk dulu untuk menyimpan event favorit.</span></div>  {{-- Pesan info --}}
    @endif
    @if (!empty($error))                                                    {{-- Tampilkan pesan error jika login gagal --}}
        @include('partials.alert', ['message' => $error, 'type' => 'err'])  {{-- Komponen alert error --}}
    @endif
    @csrf                                                                                              {{-- Token keamanan CSRF --}}
    <label for="m">Email</label>                                                                       {{-- Label input email --}}
    <input id="m" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>  {{-- Input email dengan nilai lama --}}
    <label for="p">Password</label>                                                                    {{-- Label input password --}}
    <div class="pw">                                                                                   {{-- Pembungkus input password dan tombol intip sandi --}}
        <input id="p" type="password" name="password" autocomplete="current-password" required>        {{-- Input password --}}
        <button type="button" class="pw-toggle" data-toggle-password="p" aria-label="Tampilkan password" aria-pressed="false">  {{-- Tombol toggle tampilkan sandi --}}
            <i class="bi bi-eye"></i>                                                                  {{-- Ikon mata --}}
        </button>
    </div>
    <a class="forgot-link" href="{{ route('password.request') }}">Lupa password?</a>  {{-- Tautan ke halaman lupa password --}}
    <p><button>Masuk</button></p>                                                     {{-- Tombol submit login --}}
    <a class="switch-link" href="{{ route('register') }}"><span>Belum punya akun? <b>Daftar</b></span><i class="bi bi-arrow-right"></i></a>  {{-- Tautan pindah ke halaman daftar --}}
</form>
@endsection  {{-- Menutup section content --}}
