{{-- Fungsi file: Halaman manajemen pengguna di panel admin untuk melihat daftar akun, mengubah role, dan menghapus pengguna. --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')  {{-- Mengisi area konten admin --}}
<h1>Pengguna</h1>          {{-- Judul halaman --}}
<div class="infobox"><i class="bi bi-shield-lock"></i><span>Role hanya dapat diubah oleh admin. Akun sendiri, admin utama, dan admin terakhir dilindungi. Akun admin harus diturunkan menjadi user sebelum dapat dihapus.</span></div>  {{-- Info aturan proteksi akun --}}
<div class="tbl-wrap">     {{-- Pembungkus tabel responsif --}}
    <table class="tbl">    {{-- Tabel daftar pengguna --}}
        <colgroup>         {{-- Pengaturan lebar kolom tabel --}}
            <col style="width:26%"><col style="width:26%"><col style="width:10%"><col style="width:12%"><col style="width:26%">  {{-- Lebar kolom tabel: Pengguna, Email, Role, Bergabung, Aksi --}}
        </colgroup>
        <thead>                                                                                   {{-- Kepala tabel --}}
            <tr><th>Pengguna</th><th>Email</th><th>Role</th><th>Bergabung</th><th>Aksi</th></tr>  {{-- Judul kolom --}}
        </thead>
        <tbody>                                                                                            {{-- Isi tabel --}}
            @foreach ($rows as $r)                                                                         {{-- Iterasi setiap akun pengguna --}}
                <tr>                                                                                       {{-- Baris data pengguna --}}
                    <td>                                                                                   {{-- Kolom avatar dan nama pengguna --}}
                        <div class="user-cell">                                                            {{-- Kontainer sel pengguna --}}
                            {!! avatar_html($r->name, $r->profile?->photo_path) !!}                        {{-- Avatar atau inisial nama --}}
                            <div><b class="cell-ellipsis" title="{{ $r->name }}">{{ $r->name }}</b></div>  {{-- Nama pengguna --}}
                        </div>
                    </td>
                    <td class="cell-ellipsis" title="{{ $r->email }}">{{ $r->email }}</td>          {{-- Kolom email pengguna --}}
                    <td><span class="badge r-{{ $r->role }}">{{ $r->role }}</span></td>             {{-- Kolom badge role --}}
                    <td>{{ $r->created_at?->format('d/m/Y') }}</td>                                 {{-- Kolom tanggal bergabung --}}
                    <td>                                                                            {{-- Kolom tombol ubah role dan hapus akun --}}
                        @if ($r->id === auth()->id())                                               {{-- Lindungi akun admin yang sedang dipakai sendiri --}}
                            <span class="meta">Akun Anda</span>                                     {{-- Keterangan akun sendiri --}}
                        @else                                                                       {{-- Jika bukan akun sendiri --}}
                            <div class="acts">                                                      {{-- Kontainer tombol aksi --}}
                                @if ($r->role === 'admin' && (int) $r->id === (int) $primaryAdmin)  {{-- Lindungi admin utama --}}
                                    <span class="meta">Admin utama (dilindungi)</span>              {{-- Keterangan admin utama --}}
                                @else                                                               {{-- Form ubah role antara user dan admin --}}
                                    <form method="post" action="{{ route('admin.users.role') }}" onsubmit="return confirm('Ubah role pengguna ini?')">  {{-- Form POST ubah role --}}
                                        @csrf                                                       {{-- Token keamanan CSRF --}}
                                        <input type="hidden" name="id" value="{{ $r->id }}">        {{-- ID pengguna target --}}
                                        @if ($r->role === 'user')                                   {{-- Tombol naikkan menjadi admin --}}
                                            <button class="btn alt sm" name="role" value="admin">Jadikan Admin</button>  {{-- Tombol Jadikan Admin --}}
                                        @else                                                       {{-- Tombol turunkan menjadi user --}}
                                            <button class="btn alt sm" name="role" value="user">Jadikan User</button>  {{-- Tombol Jadikan User --}}
                                        @endif
                                    </form>
                                @endif
                                @if ($r->role === 'user')  {{-- Tombol hapus hanya tersedia jika role-nya user --}}
                                    <a class="btn danger sm" href="{{ route('admin.users.delete', $r->id) }}"><i class="bi bi-trash"></i> Hapus</a>  {{-- Tautan konfirmasi hapus --}}
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection  {{-- Menutup section admin_content --}}
