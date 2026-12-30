{{-- Fungsi file: Kerangka layout utama seluruh halaman publik dan pengguna (header, menu akun, flash alert, konten, footer, navigasi bawah, dan modal keluar). --}}
@php
    $u = auth()->user(); // Mengambil pengguna yang sedang login atau null
    $u?->loadMissing('profile'); // Memuat relasi profil jika belum dimuat
    $uPhoto = $u?->profile?->photo_path; // Mengambil nama file foto profil pengguna
    $flash = session('flash'); // Mengambil pesan notifikasi flash dari session
    $hasLogo = is_file(public_path('images/logo.gif')); // Mengecek keberadaan file logo aplikasi
@endphp
<!doctype html>                                                                               {{-- Deklarasi dokumen HTML5 --}}
<html lang="id">                                                                              {{-- Elemen root HTML berbahasa Indonesia --}}
<head>                                                                                        {{-- Bagian metadata dan aset kepala halaman --}}
    <meta charset="utf-8">                                                                    {{-- Set karakter UTF-8 --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">  {{-- Pengaturan tampilan responsif perangkat mobile --}}
    <title>{{ $title ?? 'SUMEDANG HYPE' }} | SUMEDANG HYPE</title>                            {{-- Judul tab browser dinamis --}}
    @if ($hasLogo)                                                                            {{-- Jika file logo tersedia --}}
        <link rel="icon" type="image/gif" href="{{ asset('images/logo.gif') }}">              {{-- Favicon situs --}}
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">  {{-- Font Google Plus Jakarta Sans --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">  {{-- Ikon Bootstrap Icons --}}
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ @filemtime(public_path('css/style.css')) }}">      {{-- Stylesheet utama aplikasi dengan cache-busting --}}
    <link rel="stylesheet" href="{{ asset('css/features.css') }}?v={{ @filemtime(public_path('css/features.css')) }}">  {{-- Stylesheet fitur tambahan dengan cache-busting --}}
    <script src="{{ asset('js/app.js') }}" defer></script>                                                           {{-- Skrip antarmuka umum --}}
    <script src="{{ asset('js/features.js') }}" defer></script>                                                      {{-- Skrip interaktif fitur halaman --}}
    <script src="{{ asset('js/cropper.js') }}?v={{ @filemtime(public_path('js/cropper.js')) }}" defer></script>      {{-- Skrip cropper foto profil --}}
    @stack('head')                                                                                                   {{-- Slot tambahan tag head dari halaman turunan --}}
</head>
<body>                                                                           {{-- Isi utama dokumen HTML --}}
<header class="top">                                                             {{-- Baris navigasi atas --}}
    <a class="brand" href="{{ route('home') }}">                                 {{-- Tautan logo menuju halaman beranda --}}
        {!! logo_html('logo') !!}                                                {{-- Menampilkan logo gambar atau ikon fallback --}}
        <span><b>SUMEDANG HYPE</b><small>Your City, Your Events.</small></span>  {{-- Nama brand dan slogan --}}
    </a>
    <div class="top-right">                         {{-- Kontainer menu navigasi dan dropdown akun di sisi kanan --}}
        <nav class="dnav" aria-label="Menu utama">  {{-- Navigasi desktop utama --}}
            <a href="{{ route('home') }}" class="nav-link{{ request()->routeIs('home') ? ' is-active' : '' }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>  {{-- Menu Home --}}
            <a href="{{ route('events.index') }}" class="nav-link{{ request()->routeIs('events.index', 'events.show') ? ' is-active' : '' }}" @if (request()->routeIs('events.index', 'events.show')) aria-current="page" @endif>Event</a>  {{-- Menu daftar Event --}}
            <a href="{{ route('events.calendar') }}" class="nav-link{{ request()->routeIs('events.calendar') ? ' is-active' : '' }}" @if (request()->routeIs('events.calendar')) aria-current="page" @endif>Kalender</a>  {{-- Menu Kalender Event --}}
            <a href="{{ route('submissions.create') }}" class="nav-link{{ request()->routeIs('submissions.create', 'submissions.edit') ? ' is-active' : '' }}" @if (request()->routeIs('submissions.create', 'submissions.edit')) aria-current="page" @endif>Ajukan Event</a>  {{-- Menu ajukan event --}}
            @if ($u)                                {{-- Jika sudah login tampilkan menu Favorit --}}
                <a href="{{ route('favorites.index') }}" class="nav-link{{ request()->routeIs('favorites.*') ? ' is-active' : '' }}" @if (request()->routeIs('favorites.*')) aria-current="page" @endif>Favorit</a>  {{-- Menu event favorit --}}
            @else                                   {{-- Jika belum login tampilkan menu Masuk --}}
                <a href="{{ route('login') }}" class="nav-link{{ request()->routeIs('login', 'register', 'password.*') ? ' is-active' : '' }}" @if (request()->routeIs('login', 'register', 'password.*')) aria-current="page" @endif>Masuk</a>  {{-- Menu halaman login --}}
            @endif
        </nav>

        @if ($u)  {{-- Dropdown menu profil jika pengguna sedang login --}}
            @php
                $isAdmin = $u->isAdmin(); // Cek apakah pengguna memiliki role admin
                $menuItems = $isAdmin // Susun daftar menu dropdown berdasarkan role pengguna
                    ? [
                        [route('admin.profile'), 'person-circle', 'Profil Admin'], // Tautan profil admin
                        [route('admin.dashboard'), 'speedometer2', 'Dashboard Admin'], // Tautan dashboard admin
                        [route('submissions.index'), 'card-checklist', 'Pengajuan Saya'], // Tautan pengajuan saya
                    ]
                    : [
                        [route('profile.index'), 'person-circle', 'Profil Saya'], // Tautan profil pengguna
                        [route('submissions.index'), 'card-checklist', 'Pengajuan Saya'], // Tautan pengajuan saya
                        [route('favorites.index'), 'heart', 'Favorit'], // Tautan favorit saya
                    ];
            @endphp
            <div class="profile-menu" data-profile-menu>                        {{-- Pembungkus menu dropdown akun --}}
                <button type="button" class="profile-trigger" aria-haspopup="menu" aria-expanded="false" aria-label="Menu akun {{ $u->name }}">  {{-- Tombol avatar pemicu dropdown --}}
                    {!! avatar_html($u->name, $uPhoto, 'avatar avatar-md') !!}  {{-- Foto avatar atau inisial nama --}}
                </button>
                <div class="profile-panel" role="menu" hidden>                      {{-- Panel dropdown menu akun --}}
                    <div class="profile-card">                                      {{-- Kartu ringkasan identitas akun --}}
                        {!! avatar_html($u->name, $uPhoto, 'avatar avatar-lg') !!}  {{-- Avatar ukuran besar --}}
                        <div>                                                       {{-- Info nama, email, dan badge role --}}
                            <b>{{ $u->name }}</b>                                   {{-- Nama lengkap pengguna --}}
                            <small>{{ $u->email }}</small>                          {{-- Email pengguna --}}
                            <span class="badge r-{{ $isAdmin ? 'admin' : 'user' }}">{{ $isAdmin ? 'Admin' : 'Pengguna' }}</span>  {{-- Badge role --}}
                        </div>
                    </div>
                    @foreach ($menuItems as [$href, $icon, $label])                     {{-- Render setiap item tautan menu akun --}}
                        <a role="menuitem" class="profile-item" href="{{ $href }}">     {{-- Tautan item menu --}}
                            <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span>  {{-- Ikon dan teks menu --}}
                        </a>
                    @endforeach
                    <a role="menuitem" class="profile-item danger" href="{{ route('logout.confirm') }}" data-logout-open>  {{-- Tautan keluar dengan konfirmasi modal --}}
                        <i class="bi bi-box-arrow-right"></i><span>Keluar</span>  {{-- Ikon dan label Keluar --}}
                    </a>
                </div>
            </div>
        @endif
    </div>
</header>

<main class="wrap">                                                                        {{-- Kontainer konten utama halaman --}}
    @if ($flash)                                                                           {{-- Tampilkan notifikasi flash jika ada di session --}}
        @include('partials.alert', ['message' => $flash[0], 'type' => $flash[1] ?? 'ok'])  {{-- Komponen alert flash --}}
    @endif

    @yield('content')  {{-- Area konten spesifik masing-masing halaman --}}
</main>

<footer class="foot">                      {{-- Bagian footer situs --}}
    <div class="foot-brand">               {{-- Logo dan nama situs di footer --}}
        {!! logo_html('logo logo-sm') !!}  {{-- Logo ukuran kecil --}}
        <b>SUMEDANG HYPE</b>               {{-- Nama aplikasi --}}
    </div>
    <p>Platform informasi event Kabupaten Sumedang yang terorganisasi dan terverifikasi oleh admin.</p>  {{-- Deskripsi singkat platform --}}
    <a href="{{ route('events.index') }}">Event</a> &nbsp;                                    {{-- Tautan cepat Event --}}
    <a href="{{ route('events.calendar') }}">Kalender</a> &nbsp;                              {{-- Tautan cepat Kalender --}}
    <a href="{{ route('submissions.create') }}">Ajukan Event</a>                              {{-- Tautan cepat Ajukan Event --}}
    <p class="credit">&copy; Jaka Permana Herawan</p>                                         {{-- Hak cipta pembuat --}}
</footer>

@php
    $bottomItems = [ // Daftar item navigasi bawah khusus tampilan mobile
        [route('home'), 'Home', 'house-fill', request()->routeIs('home')], // Tab Home
        [route('events.index'), 'Event', 'search', request()->routeIs('events.*')], // Tab Event
        [route('submissions.create'), 'Ajukan', 'plus-circle', request()->routeIs('submissions.create', 'submissions.edit')], // Tab Ajukan Event
        [$u ? route('profile.index') : route('login'), 'Profil', 'person-fill', request()->routeIs('login', 'register', 'password.*', 'profile.*', 'favorites.*', 'submissions.index')], // Tab Profil / Masuk
    ];
@endphp
<nav class="bnav" aria-label="Navigasi utama">                                                             {{-- Bilah navigasi bawah untuk mobile --}}
    @foreach ($bottomItems as [$href, $label, $icon, $active])                                             {{-- Render setiap tombol tab navigasi bawah --}}
        <a href="{{ $href }}" class="{{ $active ? 'on' : '' }}" @if ($active) aria-current="page" @endif>  {{-- Tautan tab --}}
            <i class="bi bi-{{ $icon }}"></i>{{ $label }}                                                  {{-- Ikon dan label tab --}}
        </a>
    @endforeach
</nav>

@if ($u)                                                                                                         {{-- Modal konfirmasi keluar untuk pengguna yang sedang login --}}
    <div class="modal" id="logout-modal" role="dialog" aria-modal="true" aria-labelledby="logout-title" hidden>  {{-- Overlay modal logout --}}
        <div class="modal-box">                                                                                  {{-- Kotak dialog konfirmasi --}}
            <i class="bi bi-box-arrow-right modal-icon"></i>                                                     {{-- Ikon keluar --}}
            <h2 id="logout-title">Keluar dari akun?</h2>                                                         {{-- Judul dialog --}}
            <p>Apakah Anda yakin ingin keluar dari akun?</p>                                                     {{-- Pesan konfirmasi --}}
            <form method="post" action="{{ route('logout') }}" class="modal-actions">                            {{-- Form POST untuk proses logout --}}
                @csrf                                                                                            {{-- Token keamanan CSRF --}}
                <button type="button" class="btn alt" data-modal-close>Batal</button>                            {{-- Tombol tutup modal --}}
                <button class="btn danger">Ya, Keluar</button>                                                   {{-- Tombol konfirmasi keluar --}}
            </form>
        </div>
    </div>
@endif

@stack('scripts')  {{-- Slot tambahan skrip JavaScript dari halaman turunan --}}
</body>
</html>
