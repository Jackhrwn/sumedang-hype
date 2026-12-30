{{-- Fungsi file: Layout turunan untuk seluruh halaman panel admin dengan sidebar menu navigasi admin di sisi kiri. --}}
@extends('layouts.app')  {{-- Mewarisi kerangka layout utama aplikasi --}}

@section('content')  {{-- Mengisi bagian konten layout utama --}}
@php
    $adminLinks = [ // Daftar tautan menu sidebar panel admin [nama rute, label]
        ['admin.dashboard', 'Dashboard'], // Halaman ringkasan statistik
        ['admin.reviews.index', 'Verifikasi Event'], // Halaman moderasi pengajuan event
        ['admin.events.index', 'Semua Event'], // Halaman manajemen semua event dan arsip
        ['admin.categories.index', 'Kategori'], // Halaman pengelolaan kategori
        ['admin.users.index', 'Pengguna'], // Halaman manajemen pengguna dan role
        ['admin.reports.index', 'Laporan Event'], // Halaman penanganan laporan event
    ];
@endphp
<div class="adm">                                       {{-- Tata letak grid dua kolom (sidebar + konten admin) --}}
    <aside class="panel">                               {{-- Sidebar navigasi admin --}}
        @foreach ($adminLinks as [$routeName, $label])  {{-- Render setiap link menu admin --}}
            <a class="{{ request()->routeIs($routeName) ? 'on' : '' }}" href="{{ route($routeName) }}">{{ $label }}</a>  {{-- Tandai aktif jika rute sedang dibuka --}}
        @endforeach
    </aside>
    <section>                    {{-- Area konten utama halaman admin --}}
        @yield('admin_content')  {{-- Menyisipkan konten spesifik halaman admin --}}
    </section>
</div>
@endsection  {{-- Menutup section content --}}
