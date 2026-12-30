{{-- Fungsi file: Halaman daftar riwayat pengajuan event milik pengguna beserta status moderasi, catatan admin, dan tombol edit. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')                                                               {{-- Membuka section konten utama --}}
<h1>Pengajuan Saya</h1>                                                           {{-- Judul halaman --}}
@if ($rows->isEmpty())                                                            {{-- Jika pengguna belum pernah mengajukan event --}}
    <div class="panel form">                                                      {{-- Kotak pesan kosong --}}
        <p>Belum ada pengajuan.</p>                                               {{-- Keterangan kosong --}}
        <a class="btn" href="{{ route('submissions.create') }}">Ajukan Event</a>  {{-- Tombol ajakan ajukan event baru --}}
    </div>
@endif

<div class="grid">                                   {{-- Grid kartu daftar pengajuan --}}
    @foreach ($rows as $r)                           {{-- Iterasi setiap pengajuan event milik pengguna --}}
        <div class="card pad">                       {{-- Kartu ringkasan pengajuan --}}
            <b>{{ $r->title }}</b>                   {{-- Judul event yang diajukan --}}
            <p class="meta">                         {{-- Informasi tanggal acara dan tanggal pengajuan --}}
                Acara: {{ tgl($r->start_at) }}<br>   {{-- Tanggal mulai acara --}}
                Diajukan: {{ tgl($r->created_at) }}  {{-- Tanggal pengajuan dikirim --}}
            </p>
            <span class="badge s-{{ $r->status }}">Status: {{ status_label($r->status) }}</span>  {{-- Badge status moderasi --}}
            @if ($r->latestReview?->note)                                                         {{-- Tampilkan catatan admin terbaru jika ada --}}
                <p>Catatan admin: {{ $r->latestReview->note }}</p>                                {{-- Isi catatan pemeriksaan admin --}}
            @endif
            <p class="row">                                                                             {{-- Baris tombol aksi pengajuan --}}
                @if ($r->status === 'approved')                                                         {{-- Jika sudah disetujui, tampilkan tombol lihat halaman publik --}}
                    <a class="btn alt sm" href="{{ route('events.show', $r->slug) }}">Lihat detail</a>  {{-- Tautan detail publik --}}
                @endif
                @if (in_array($r->status, ['pending', 'revision', 'approved'], true))     {{-- Jika status mengizinkan pengeditan --}}
                    <a class="btn sm" href="{{ route('submissions.edit', $r->id) }}"><i class="bi bi-pencil"></i> Edit</a>  {{-- Tombol edit pengajuan --}}
                @else                                                                     {{-- Jika status ditolak --}}
                    <span class="meta">Pengajuan yang ditolak tidak dapat diedit.</span>  {{-- Keterangan tidak dapat diedit --}}
                @endif
            </p>
        </div>
    @endforeach
</div>
@endsection  {{-- Menutup section content --}}
