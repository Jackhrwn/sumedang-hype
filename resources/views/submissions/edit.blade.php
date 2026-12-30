{{-- Fungsi file: Halaman formulir pengeditan atau revisi pengajuan event milik pengguna. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                                         {{-- Membuka section konten utama --}}
<form class="panel form" method="post" action="{{ route('submissions.update', $ev->id) }}" enctype="multipart/form-data">  {{-- Form POST simpan perubahan pengajuan --}}
    <h1>Edit Pengajuan</h1>                                                                 {{-- Judul halaman --}}
    <div class="infobox"><i class="bi bi-info-circle"></i><span>{{ $notice }}</span></div>  {{-- Informasi dampak pengeditan sesuai status --}}
    @if ($ev->status === 'revision' && $ev->latestReview?->note)                            {{-- Tampilkan catatan revisi admin jika statusnya perlu revisi --}}
        <div class="rv-note"><b>Catatan admin:</b> {{ $ev->latestReview->note }}</div>      {{-- Kotak catatan admin --}}
    @endif
    @foreach ($errorsList as $x)                                        {{-- Tampilkan setiap pesan error validasi --}}
        @include('partials.alert', ['message' => $x, 'type' => 'err'])  {{-- Komponen alert error --}}
    @endforeach
    @csrf                                                                                                {{-- Token keamanan CSRF --}}
    @include('partials.event-form-fields', ['values' => $values + ['poster_path' => $ev->poster_path]])  {{-- Field form terisi data lama --}}
    <p><button>Simpan perubahan</button></p>                                                             {{-- Tombol simpan perubahan --}}
</form>
@endsection  {{-- Menutup section content --}}
