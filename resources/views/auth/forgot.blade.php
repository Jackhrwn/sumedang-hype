{{-- Fungsi file: Halaman permintaan reset password untuk mengirimkan tautan ubah password ke email pengguna yang terdaftar. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                             {{-- Membuka section konten utama --}}
<form class="panel form" method="post" action="{{ route('password.email') }}">  {{-- Form kirim tautan reset password --}}
    <div class="auth-logo">{!! logo_html('logo') !!}</div>                      {{-- Menampilkan logo aplikasi --}}
    <h1>Lupa Password</h1>                                                      {{-- Judul halaman --}}
    @if ($sent)                                                                 {{-- Jika permintaan reset sudah diproses --}}
        @include('partials.alert', ['message' => 'Jika email tersebut terdaftar, tautan untuk mengatur ulang password sudah dikirim. Periksa kotak masuk atau folder spam. Tautan berlaku 60 menit.', 'type' => 'ok'])  {{-- Pesan konfirmasi pengiriman --}}
        @if ($mailDriver === 'log')                                             {{-- Peringatan khusus jika mailer masih mode pengembangan log --}}
            <div class="hint"><i class="bi bi-tools"></i><span>Mode pengembangan: email tidak dikirim sungguhan, melainkan ditulis ke <b>storage/logs/laravel.log</b>. Atur SMTP di <b>.env</b> untuk pengiriman nyata.</span></div>  {{-- Info mode log --}}
        @endif
    @else                                                                       {{-- Jika belum mengirim permintaan --}}
        <div class="hint"><i class="bi bi-info-circle"></i><span>Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.</span></div>  {{-- Petunjuk pengisian email --}}
        @if (!empty($error))                                                    {{-- Tampilkan pesan error jika format salah atau terkena batas permintaan --}}
            @include('partials.alert', ['message' => $error, 'type' => 'err'])  {{-- Komponen alert error --}}
        @endif
        @csrf                                                                                              {{-- Token keamanan CSRF --}}
        <label for="m">Email terdaftar</label>                                                             {{-- Label input email --}}
        <input id="m" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>  {{-- Input email tujuan --}}
        <p><button>Kirim tautan reset</button></p>                                                         {{-- Tombol kirim tautan reset --}}
    @endif
    <a class="switch-link" href="{{ route('login') }}"><span>Ingat password? <b>Masuk</b></span><i class="bi bi-arrow-right"></i></a>  {{-- Tautan kembali ke halaman masuk --}}
</form>
@endsection  {{-- Menutup section content --}}
