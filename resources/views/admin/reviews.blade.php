{{-- Fungsi file: Halaman antrean verifikasi pengajuan event oleh admin (tab status, rincian event, catatan, dan tombol keputusan). --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')                                                       {{-- Mengisi area konten admin --}}
<h1>Verifikasi Event</h1>                                                       {{-- Judul halaman --}}
<div class="tabs">                                                              {{-- Tab filter berdasarkan status pengajuan --}}
    @foreach ($queue['statuses'] as $st)                                        {{-- Iterasi semua status (pending, revision, approved, rejected) --}}
        <a class="tab {{ $st === $queue['status'] ? 'on' : '' }}" href="{{ route('admin.reviews.index', ['status' => $st]) }}">  {{-- Tautan tab status --}}
            {{ status_label($st) }} ({{ (int) ($queue['counts'][$st] ?? 0) }})  {{-- Label status dan jumlah antrean --}}
        </a>
    @endforeach
</div>

@if ($queue['rows']->isEmpty())                                           {{-- Jika antrean pada tab ini kosong --}}
    <div class="panel form">Tidak ada pengajuan dengan status ini.</div>  {{-- Pesan kosong --}}
@endif

@foreach ($queue['rows'] as $r)  {{-- Iterasi setiap pengajuan event dalam antrean --}}
    @php
        $actions = $eventsService->allowedActions($r->status); // Mengambil daftar aksi moderasi yang diizinkan untuk status ini
        $desc = (string) $r->description;                      // Mengambil teks deskripsi lengkap event
        $long = mb_strlen($desc) > 180;                        // Mengecek apakah deskripsi melebihi 180 karakter
        $descHead = $desc;                                     // Potongan awal deskripsi
        $descTail = '';                                        // Lanjutan deskripsi yang terpotong
        if ($long) {                                           // Jika deskripsi panjang, pecah menjadi bagian awal dan lanjutan
            $cut = mb_substr($desc, 0, 180);                   // Mengambil maksimal 180 karakter pertama
            $lastSpace = mb_strrpos($cut, ' ');                // Mencari spasi terakhir agar tidak memotong di tengah kata
            $splitAt = ($lastSpace !== false && $lastSpace > 120) ? $lastSpace : 180; // Titik potong deskripsi
            $descHead = mb_substr($desc, 0, $splitAt);                                 // Bagian awal deskripsi
            $descTail = mb_substr($desc, $splitAt);                                    // Lanjutan deskripsi yang terpotong
        }
    @endphp
    <article class="card rv">                                                                         {{-- Kartu verifikasi pengajuan event --}}
        <img class="rv-poster" src="{{ poster_url($r->poster_path) }}" alt="Poster {{ $r->title }}">  {{-- Gambar poster event --}}
        <div class="rv-body">                                                                         {{-- Kontainer isi dan aksi kartu review --}}
            {!! status_badge_html($r->status) !!}                                                     {{-- Badge status saat ini --}}
            <span class="badge">{{ $r->category?->name ?? '-' }}</span>                               {{-- Badge kategori event --}}
            <h3 class="rv-title">{{ $r->title }}</h3>                                                 {{-- Judul event --}}

            <dl class="rv-meta">                                                                           {{-- Daftar metadata ringkas jadwal, lokasi, pengaju, harga, dan penyelenggara --}}
                <div><dt>Jadwal</dt><dd>{{ tgl($r->start_at) }}, {{ date('H:i', strtotime((string) $r->start_at)) }} WIB</dd></div>  {{-- Waktu mulai --}}
                <div><dt>Lokasi</dt><dd>{{ $r->address }}, {{ $r->district }} ({{ $r->mode }})</dd></div>  {{-- Alamat dan mode --}}
                <div><dt>Pengaju</dt><dd>{{ $r->user?->name ?? '-' }}<br><small>{{ $r->user?->email ?? '-' }}</small></dd></div>  {{-- Identitas pengaju --}}
                <div><dt>Diajukan</dt><dd>{{ tgl($r->created_at) }}</dd></div>                             {{-- Tanggal pengajuan --}}
                <div><dt>Harga</dt><dd>{{ harga_event($r) }}</dd></div>                                    {{-- Harga tiket --}}
                <div><dt>Penyelenggara</dt><dd>{{ $r->organizer_name }}</dd></div>                         {{-- Nama penyelenggara --}}
            </dl>

            <div class="rv-desc">                                                                                     {{-- Cuplikan deskripsi event --}}
                @if ($long && $descTail !== '')                                                                     {{-- Jika deskripsi panjang, siapkan elipsis, lanjutan tersembunyi, dan tombol details --}}
                    <p class="rv-desc-text">{{ $descHead }}<span class="rv-dots">…</span><span class="rv-tail">{{ $descTail }}</span></p>  {{-- Paragraf awal dan lanjutan tersembunyi --}}
                    <details class="rv-more">                                                                        {{-- Panel lipat native pemicu buka lanjutan --}}
                        <summary>Baca deskripsi lengkap</summary>                                                    {{-- Tombol baca deskripsi lengkap --}}
                    </details>
                @else                                                                                                {{-- Jika deskripsi pendek, tampilkan utuh --}}
                    <p class="rv-desc-text">{{ $desc }}</p>                                                          {{-- Teks deskripsi lengkap --}}
                @endif
            </div>

            @if ($r->latestReview?->note)                                                               {{-- Tampilkan catatan admin sebelumnya jika ada --}}
                <div class="rv-note"><b>Catatan admin terakhir:</b> {{ $r->latestReview->note }}</div>  {{-- Kotak catatan terakhir --}}
            @endif

            @if ($r->status === 'approved')             {{-- Info khusus jika event sudah disetujui --}}
                <div class="infobox ok">                {{-- Kotak info hijau --}}
                    <i class="bi bi-check-circle"></i>  {{-- Ikon centang --}}
                    <span>Event ini sudah disetujui{{ $r->latestReview?->created_at ? ' pada ' . tgl($r->latestReview->created_at) : '' }} dan tampil di sisi pengguna.  {{-- Keterangan event sudah disetujui dan tanggal persetujuannya --}}
                        <a href="{{ route('events.show', $r->slug) }}">Lihat halaman publik</a></span>  {{-- Tautan ke halaman publik event --}}
                </div>
            @elseif ($r->status === 'revision')  {{-- Info khusus jika sedang menunggu revisi --}}
                <div class="infobox"><i class="bi bi-pencil-square"></i><span>Event membutuhkan revisi. Menunggu perbaikan dari pengaju.</span></div>  {{-- Info status revisi --}}
            @elseif ($r->status === 'rejected')  {{-- Info khusus jika ditolak --}}
                <div class="infobox"><i class="bi bi-x-circle"></i><span>Event ini ditolak. Gunakan Tinjau Ulang bila ingin memeriksanya lagi.</span></div>  {{-- Info status ditolak --}}
            @endif

            <p class="row" style="margin:10px 0">  {{-- Baris tombol lihat detail lengkap pengajuan --}}
                <a class="btn alt sm" href="{{ route('admin.reviews.show', $r->id) }}"><i class="bi bi-eye"></i> Lihat detail</a>  {{-- Tautan ke halaman detail lengkap verifikasi --}}
            </p>

            @if ($actions)                                                            {{-- Form tombol keputusan moderasi jika ada aksi yang diizinkan --}}
                <form method="post" action="{{ route('admin.reviews.decide') }}" class="rv-actions" onsubmit="return confirm('Simpan keputusan ini?')">  {{-- Form POST keputusan admin --}}
                    @csrf                                                             {{-- Token keamanan CSRF --}}
                    <input type="hidden" name="id" value="{{ $r->id }}">              {{-- ID event target --}}
                    <input type="hidden" name="back" value="{{ $queue['status'] }}">  {{-- Tab status asal --}}
                    <input name="note" placeholder="Catatan admin (wajib untuk revisi/tolak)" aria-label="Catatan admin">  {{-- Input catatan admin --}}
                    @foreach ($actions as $a)                                         {{-- Render tombol untuk setiap aksi yang diizinkan --}}
                        <button class="btn {{ $buttons[$a][1] }}" name="act" value="{{ $a }}">{{ $buttons[$a][0] }}</button>  {{-- Tombol aksi keputusan --}}
                    @endforeach
                </form>
            @endif
        </div>
    </article>
@endforeach
@endsection  {{-- Menutup section admin_content --}}
