{{-- Fungsi file: Halaman profil pengguna biasa dengan formulir edit profil dan tautan cepat ke pengajuan, favorit, serta keluar. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                 {{-- Membuka section konten utama --}}
@foreach ($errorsList as $x)                                        {{-- Tampilkan setiap error validasi profil --}}
    @include('partials.alert', ['message' => $x, 'type' => 'err'])  {{-- Komponen alert error --}}
@endforeach

@include('partials.profile-form', ['action' => route('profile.update')])  {{-- Menyertakan komponen form profil --}}

<p class="row">                                                                                          {{-- Baris tombol pintasan akun di bawah form profil --}}
    <a class="btn alt sm" href="{{ route('submissions.index') }}"><i class="bi bi-card-checklist"></i> Pengajuan Saya</a>  {{-- Tautan pengajuan saya --}}
    <a class="btn alt sm" href="{{ route('favorites.index') }}"><i class="bi bi-heart"></i> Favorit</a>  {{-- Tautan event favorit --}}
    <a class="btn alt sm" href="{{ route('logout.confirm') }}" data-logout-open><i class="bi bi-box-arrow-right"></i> Keluar</a>  {{-- Tombol keluar dengan modal --}}
</p>
@endsection  {{-- Menutup section content --}}
