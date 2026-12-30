{{-- Fungsi file: Komponen partial HTML yang dimuat via AJAX di halaman Home untuk menampilkan event per kategori terpilih. --}}
@if ($events->isEmpty())                                                 {{-- Jika kategori terpilih belum memiliki event terbit --}}
    <div class="panel form cat-empty">                                   {{-- Kotak pemberitahuan kategori kosong --}}
        <b>Belum ada event untuk kategori ini.</b>                       {{-- Judul pesan kosong --}}
        <p>Coba kategori lain atau lihat semua event yang tersedia.</p>  {{-- Saran untuk pengunjung --}}
    </div>
@else                                                       {{-- Jika terdapat event pada kategori tersebut --}}
    <div class="grid">                                      {{-- Grid kartu event --}}
        @foreach ($events as $ev)                           {{-- Iterasi setiap event hasil filter --}}
            @include('partials.event-card', ['ev' => $ev])  {{-- Render komponen kartu event --}}
        @endforeach
    </div>
@endif
