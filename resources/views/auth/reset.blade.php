{{-- Fungsi file: Halaman formulir pembuatan password baru yang diakses melalui tautan token reset password dari email. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                              {{-- Membuka section konten utama --}}
<form class="panel form" method="post" action="{{ route('password.update') }}">  {{-- Form simpan password baru --}}
    <div class="auth-logo">{!! logo_html('logo') !!}</div>                       {{-- Menampilkan logo aplikasi --}}
    <h1>Atur Ulang Password</h1>                                                 {{-- Judul halaman --}}
    @foreach ($errorsList as $x)                                                 {{-- Tampilkan daftar pesan error validasi --}}
        @include('partials.alert', ['message' => $x, 'type' => 'err'])           {{-- Komponen alert error --}}
    @endforeach
    @if (!$valid)                                                                                              {{-- Jika token tidak valid, sudah dipakai, atau kedaluwarsa --}}
        <div class="hint"><i class="bi bi-exclamation-triangle"></i><span>Tautan tidak valid, sudah dipakai, atau sudah kedaluwarsa. Silakan minta tautan baru.</span></div>  {{-- Pesan token tidak berlaku --}}
        <a class="btn" href="{{ route('password.request') }}">Minta tautan baru</a>                            {{-- Tombol menuju halaman lupa password --}}
    @else                                                                                                      {{-- Jika token valid --}}
        @csrf                                                                                                  {{-- Token keamanan CSRF --}}
        <input type="hidden" name="token" value="{{ $token }}">                                                {{-- Menyimpan token reset secara tersembunyi --}}
        <label for="p">Password baru</label>                                                                   {{-- Label input password baru --}}
        <div class="pw">                                                                                       {{-- Pembungkus input password dan tombol intip sandi --}}
            <input id="p" type="password" name="password" minlength="8" autocomplete="new-password" required>  {{-- Input password baru minimal 8 karakter --}}
            <button type="button" class="pw-toggle" data-toggle-password="p" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>  {{-- Tombol toggle sandi --}}
        </div>
        <label for="c">Konfirmasi password baru</label>                                                       {{-- Label konfirmasi password baru --}}
        <div class="pw">                                                                                      {{-- Pembungkus input konfirmasi password --}}
            <input id="c" type="password" name="confirm" minlength="8" autocomplete="new-password" required>  {{-- Input ulangi password baru --}}
            <button type="button" class="pw-toggle" data-toggle-password="c" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>  {{-- Tombol toggle konfirmasi --}}
        </div>
        <p><button>Simpan password baru</button></p>  {{-- Tombol simpan password baru --}}
    @endif
</form>
@endsection  {{-- Menutup section content --}}
