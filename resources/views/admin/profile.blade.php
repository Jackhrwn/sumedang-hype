{{-- Fungsi file: Halaman profil akun admin di dalam layout panel admin. --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')                                           {{-- Mengisi area konten admin --}}
@foreach ($errorsList as $x)                                        {{-- Tampilkan setiap pesan error validasi profil --}}
    @include('partials.alert', ['message' => $x, 'type' => 'err'])  {{-- Komponen alert error --}}
@endforeach

@include('partials.profile-form', ['action' => route('admin.profile.update')])  {{-- Menyertakan komponen form profil dengan rute update admin --}}
@endsection                                                                     {{-- Menutup section admin_content --}}
