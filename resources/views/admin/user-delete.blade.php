{{-- Fungsi file: Halaman konfirmasi penghapusan akun pengguna oleh admin sebelum menonaktifkan dan menganonimkan data akun. --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')                                                                        {{-- Mengisi area konten admin --}}
<h1>Hapus Pengguna</h1>                                                                          {{-- Judul halaman --}}
<div class="panel confirm-card">                                                                 {{-- Kartu konfirmasi penghapusan --}}
    <div class="user-cell">                                                                      {{-- Info avatar, nama, dan email target --}}
        {!! avatar_html($target->name, $target->profile?->photo_path, 'avatar avatar-xl') !!}    {{-- Avatar ukuran besar --}}
        <div><b>{{ $target->name }}</b><br><span class="meta">{{ $target->email }}</span></div>  {{-- Nama dan email target --}}
    </div>
    <dl>                                                           {{-- Ringkasan data terkait akun target --}}
        <dt>Role</dt><dd>{{ $target->role }}</dd>                  {{-- Role akun --}}
        <dt>Bergabung</dt><dd>{{ tgl($target->created_at) }}</dd>  {{-- Tanggal mendaftar --}}
        <dt>Event diajukan</dt><dd>{{ $eventsCount }}</dd>         {{-- Jumlah event yang pernah diajukan --}}
        <dt>Laporan dibuat</dt><dd>{{ $reportsCount }}</dd>        {{-- Jumlah laporan yang pernah dikirim --}}
    </dl>
    @if ($blocked)                                                              {{-- Jika target adalah admin atau akun sendiri, blokir penghapusan --}}
        <div class="infobox"><i class="bi bi-shield-lock"></i><span>Akun ini tidak dapat dihapus. Akun sendiri dan akun admin dilindungi; turunkan role admin menjadi user lebih dulu.</span></div>  {{-- Pesan proteksi --}}
        <a class="btn alt" href="{{ route('admin.users.index') }}">Kembali</a>  {{-- Tombol kembali --}}
    @else                                                                       {{-- Jika diizinkan dihapus, tampilkan peringatan dampak dan tombol konfirmasi --}}
        <div class="infobox"><i class="bi bi-exclamation-triangle"></i>  {{-- Ikon peringatan dampak penghapusan akun --}}
            <span>Akun akan dinonaktifkan dan tidak dapat masuk lagi. Data pribadi (email, profil, foto) dihapus. Event dan laporan milik akun ini <b>tetap tersimpan</b> agar riwayat tidak rusak.</span></div>  {{-- Penjelasan dampak hapus akun --}}
        <form method="post" action="{{ route('admin.users.destroy', $target->id) }}" class="row">  {{-- Form POST eksekusi hapus akun --}}
            @csrf                                                                                  {{-- Token keamanan CSRF --}}
            <button class="btn danger">Ya, hapus akun ini</button>                                 {{-- Tombol konfirmasi hapus --}}
            <a class="btn alt" href="{{ route('admin.users.index') }}">Batal</a>                   {{-- Tombol batal --}}
        </form>
    @endif
</div>
@endsection  {{-- Menutup section admin_content --}}
