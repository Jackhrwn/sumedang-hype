{{-- Fungsi file: Halaman formulir pengajuan event baru oleh pengguna. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                                                              {{-- Membuka section konten utama --}}
<form class="panel form" method="post" action="{{ route('submissions.store') }}" enctype="multipart/form-data">  {{-- Form POST buat pengajuan event dengan unggah poster --}}
    <h1>Ajukan Event</h1>                                                                                        {{-- Judul halaman --}}
    @foreach ($errorsList as $x)                                                                                 {{-- Tampilkan setiap pesan error validasi jika ada --}}
        <div class="flash err">{{ $x }}</div>                                                                    {{-- Kotak pesan error --}}
    @endforeach
    @csrf                                    {{-- Token keamanan CSRF --}}
    @include('partials.event-form-fields')   {{-- Menyertakan seluruh field formulir event --}}
    <p><button>Kirim pengajuan</button></p>  {{-- Tombol kirim pengajuan --}}
</form>
@endsection  {{-- Menutup section content --}}
