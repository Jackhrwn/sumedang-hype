{{-- Fungsi file: Halaman utama dashboard admin yang menampilkan kartu ringkasan jumlah event per status. --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')                                         {{-- Mengisi area konten admin --}}
<h1>Dashboard</h1>                                                {{-- Judul halaman dashboard --}}
<div class="stats">                                               {{-- Grid kartu statistik --}}
    @foreach ($cards as $label => $n)                             {{-- Iterasi tiap metrik statistik --}}
        <div class="card stat"><b>{{ $n }}</b>{{ $label }}</div>  {{-- Kartu angka dan label metrik --}}
    @endforeach
</div>
@endsection  {{-- Menutup section admin_content --}}
