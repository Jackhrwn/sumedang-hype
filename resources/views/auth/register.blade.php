{{-- Fungsi file: Halaman formulir pendaftaran akun baru pengguna dengan nama, email, password, dan konfirmasi password. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                             {{-- Membuka section konten utama --}}
<form class="panel form" method="post" action="{{ route('register.store') }}">  {{-- Form pendaftaran metode POST --}}
    <div class="auth-logo">{!! logo_html('logo') !!}</div>                      {{-- Menampilkan logo aplikasi --}}
    <h1>Daftar</h1>                                                             {{-- Judul halaman daftar --}}
    <div class="hint">                                                          {{-- Kotak petunjuk pendaftaran --}}
        <i class="bi bi-info-circle"></i>                                       {{-- Ikon informasi --}}
        <span>Akun yang sudah terdaftar bisa dipakai untuk masuk kembali kapan saja. Tidak perlu mendaftar dua kali.</span>  {{-- Informasi akun permanen --}}
    </div>
    @foreach ($errorsList as $x)                                        {{-- Tampilkan setiap pesan error validasi pendaftaran --}}
        @include('partials.alert', ['message' => $x, 'type' => 'err'])  {{-- Komponen alert error --}}
    @endforeach
    @csrf                                                                                                  {{-- Token keamanan CSRF --}}
    <label for="n">Nama lengkap</label>                                                                    {{-- Label input nama --}}
    <input id="n" name="name" value="{{ old('name') }}" autocomplete="name" required>                      {{-- Input nama lengkap --}}
    <label for="m">Email</label>                                                                           {{-- Label input email --}}
    <input id="m" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>      {{-- Input alamat email --}}
    <label for="p">Password</label>                                                                        {{-- Label input password --}}
    <div class="pw">                                                                                       {{-- Pembungkus input password dan tombol intip sandi --}}
        <input id="p" type="password" name="password" minlength="8" autocomplete="new-password" required>  {{-- Input password minimal 8 karakter --}}
        <button type="button" class="pw-toggle" data-toggle-password="p" aria-label="Tampilkan password" aria-pressed="false">  {{-- Tombol toggle sandi --}}
            <i class="bi bi-eye"></i>                                                                      {{-- Ikon mata --}}
        </button>
    </div>
    <label for="c">Konfirmasi password</label>                                              {{-- Label konfirmasi password --}}
    <div class="pw">                                                                        {{-- Pembungkus input konfirmasi password --}}
        <input id="c" type="password" name="confirm" autocomplete="new-password" required>  {{-- Input ulangi password --}}
        <button type="button" class="pw-toggle" data-toggle-password="c" aria-label="Tampilkan password" aria-pressed="false">  {{-- Tombol toggle konfirmasi sandi --}}
            <i class="bi bi-eye"></i>                                                       {{-- Ikon mata --}}
        </button>
    </div>
    <p><button>Daftar</button></p>  {{-- Tombol kirim pendaftaran --}}
    <a class="switch-link" href="{{ route('login') }}"><span>Sudah punya akun? <b>Masuk</b></span><i class="bi bi-arrow-right"></i></a>  {{-- Tautan pindah ke halaman masuk --}}
</form>
@endsection  {{-- Menutup section content --}}
