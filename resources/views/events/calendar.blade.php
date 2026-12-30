{{-- Fungsi file: Halaman kalender event bulanan interaktif untuk melihat jadwal acara per tanggal. --}}
@extends('layouts.app')  {{-- Menggunakan layout utama aplikasi --}}

@section('content')  {{-- Membuka section konten utama --}}
@php
    $dayCount = $cal['dayEvents']->count(); // Menghitung jumlah event pada tanggal yang dipilih
@endphp
<div class="page-head">                                                                            {{-- Kepala halaman kalender --}}
    <h1>Kalender Event</h1>                                                                        {{-- Judul halaman --}}
    <p class="meta">Pilih tanggal untuk melihat event. Tanggal bertitik hijau memiliki event.</p>  {{-- Petunjuk arti titik hijau --}}
</div>

<div class="cal-toolbar">  {{-- Bilah navigasi bulan kalender --}}
    <div class="row">      {{-- Baris tombol bulan sebelumnya, nama bulan, bulan berikutnya, dan hari ini --}}
        <a class="btn alt sm" href="{{ route('events.calendar', ['m' => $cal['prev']]) }}" data-calendar-nav="prev"  {{-- Tautan pindah ke bulan sebelumnya (mulai tag) --}}
           aria-label="Bulan sebelumnya: {{ bulan_tahun($cal['prev'] . '-01') }}">                                   {{-- Tautan pindah ke bulan sebelumnya --}}
            <i class="bi bi-chevron-left"></i> Bulan sebelumnya                     {{-- Ikon panah kiri dan teks --}}
        </a>
        <b class="cal-month" id="cal-month" aria-live="polite">{{ bulan_tahun($cal['first']) }}</b>  {{-- Nama bulan dan tahun aktif --}}
        <a class="btn alt sm" href="{{ route('events.calendar', ['m' => $cal['next']]) }}" data-calendar-nav="next"  {{-- Tautan pindah ke bulan berikutnya (mulai tag) --}}
           aria-label="Bulan berikutnya: {{ bulan_tahun($cal['next'] . '-01') }}">                                   {{-- Tautan pindah ke bulan berikutnya --}}
            Bulan berikutnya <i class="bi bi-chevron-right"></i>                    {{-- Teks dan ikon panah kanan --}}
        </a>
        @if ($cal['month'] !== date('Y-m'))  {{-- Tampilkan tombol Hari ini jika sedang membuka bulan lain --}}
            <a class="btn alt sm" href="{{ route('events.calendar', ['m' => date('Y-m'), 'd' => date('Y-m-d')]) }}" data-calendar-nav="today"  {{-- Tautan kembali ke bulan dan hari ini (mulai tag) --}}
               aria-label="Kembali ke bulan ini dan pilih hari ini">  {{-- Tautan kembali ke bulan berjalan --}}
                <i class="bi bi-calendar-check"></i> Hari ini         {{-- Ikon dan label Hari ini --}}
            </a>
        @endif
    </div>
</div>

<div class="cal-shell" data-calendar>                                                    {{-- Pembungkus grid kalender untuk pembaruan AJAX --}}
    <div class="cal-loading" data-calendar-loading hidden>                               {{-- Indikator loading saat berpindah bulan/tanggal --}}
        <span class="spinner" aria-hidden="true"></span><span>Memuat kalender...</span>  {{-- Animasi spinner dan teks --}}
    </div>
    <div class="cal" aria-labelledby="cal-month" style="margin:16px 0">     {{-- Grid 7 kolom hari kalender --}}
        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h)  {{-- Baris header nama hari Senin-Minggu --}}
            <span class="head" aria-hidden="true">{{ $h }}</span>           {{-- Label singkatan hari --}}
        @endforeach
        @for ($i = 0; $i < $cal['offset']; $i++)           {{-- Sel kosong sebelum tanggal 1 agar sejajar dengan harinya --}}
            <span class="head" aria-hidden="true"></span>  {{-- Sel pengisi awal minggu --}}
        @endfor
        @for ($d = 1; $d <= $cal['days']; $d++)  {{-- Iterasi setiap tanggal dari 1 hingga akhir bulan --}}
            @php
                $date = sprintf('%s-%02d', $cal['month'], $d); // Format tanggal YYYY-MM-DD
                $hasEvent = isset($cal['has'][$date]); // Cek apakah tanggal ini memiliki event
                $isSelected = $date === $cal['sel']; // Cek apakah tanggal ini sedang dipilih
                $class = trim(($hasEvent ? 'has ' : '') . ($isSelected ? 'sel' : '')); // Gabungkan class CSS status
                $label = tgl($date) . ($hasEvent ? ', ada event' : '') . ($isSelected ? ', tanggal dipilih' : ''); // Label aksesibilitas
            @endphp
            <a class="{{ $class }}" href="{{ route('events.calendar', ['m' => $cal['month'], 'd' => $date]) }}"  {{-- Tautan sel tanggal kalender (mulai tag) --}}
               data-calendar-day="{{ $date }}"                                                                   {{-- Atribut tanggal untuk pembaruan kalender via JS --}}
               aria-label="{{ $label }}"                                                                         {{-- Label aksesibilitas sel tanggal --}}
               title="{{ tgl($date) }}{{ $hasEvent ? ' - ada event' : '' }}"                                     {{-- Tooltip tanggal dan penanda ada event --}}
               @if ($isSelected) aria-current="date" @endif>{{ $d }}@if ($hasEvent)<i class="cal-dot" aria-hidden="true"></i>@endif</a>  {{-- Sel tanggal dengan titik hijau jika ada event --}}
        @endfor
    </div>
</div>

<div class="day-panel" id="day-events">                                  {{-- Panel daftar event pada tanggal yang dipilih --}}
    <div class="day-heading">                                            {{-- Baris judul tanggal terpilih dan badge jumlah event --}}
        <h2>{{ $cal['sel'] ? tgl($cal['sel']) : 'Pilih tanggal' }}</h2>  {{-- Tanggal terpilih atau ajakan memilih --}}
        @if ($cal['sel'])                                                {{-- Jika ada tanggal yang dipilih --}}
            <span class="badge">{{ $dayCount }} event</span>             {{-- Jumlah event pada tanggal tersebut --}}
        @endif
    </div>

    @if (!$cal['sel'])                                                                                    {{-- Jika belum ada tanggal yang dipilih --}}
        <p class="meta">Klik salah satu tanggal pada kalender untuk melihat detail event.</p>             {{-- Petunjuk --}}
    @elseif ($cal['dayEvents']->isEmpty())                                                                {{-- Jika tidak ada event pada tanggal terpilih --}}
        <p class="meta day-empty"><i class="bi bi-calendar-x"></i> Tidak ada event pada tanggal ini.</p>  {{-- Pesan kosong --}}
    @else                                                                                                 {{-- Jika ada event pada tanggal terpilih --}}
        <div class="grid">                                                                                {{-- Grid kartu event --}}
            @foreach ($cal['dayEvents'] as $ev)                                                           {{-- Render setiap event di tanggal terpilih --}}
                @include('partials.event-card', ['ev' => $ev])                                            {{-- Komponen kartu event --}}
            @endforeach
        </div>
    @endif
</div>
@endsection  {{-- Menutup section content --}}
