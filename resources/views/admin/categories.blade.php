{{-- Fungsi file: Halaman pengelolaan kategori event oleh admin (tambah kategori baru, ubah nama/deskripsi/logo, dan aktif/nonaktifkan). --}}
@extends('layouts.admin')  {{-- Menggunakan layout panel admin --}}

@section('admin_content')         {{-- Mengisi area konten admin --}}
<h1>Kategori</h1>                 {{-- Judul halaman --}}
<div class="infobox">             {{-- Informasi pengaruh perubahan kategori --}}
    <i class="bi bi-images"></i>  {{-- Ikon gambar --}}
    <span>Logo kategori tampil di beranda dan semua bagian yang memakai kategori tersebut. Jika logo belum diunggah atau dihapus, ikon bawaan dipakai.  {{-- Keterangan bahwa logo tampil di beranda dan semua bagian kategori --}}
        Mengganti nama atau logo tidak memengaruhi event yang sudah terhubung.</span>  {{-- Teks keterangan --}}
</div>

<form method="post" action="{{ route('admin.categories.handle') }}" enctype="multipart/form-data" class="panel cat-admin">  {{-- Form tambah kategori baru --}}
    @csrf                                                              {{-- Token keamanan CSRF --}}
    <input type="hidden" name="act" value="add">                       {{-- Jenis aksi tambah --}}
    <b>Tambah kategori baru</b>                                        {{-- Subjudul form tambah --}}
    <div class="grid2">                                                {{-- Tata letak 2 kolom nama dan deskripsi --}}
        <div>                                                          {{-- Kolom nama kategori baru --}}
            <label for="new-name">Nama kategori</label>                {{-- Label nama --}}
            <input id="new-name" name="name" maxlength="80" required>  {{-- Input nama kategori --}}
        </div>
        <div>                                                         {{-- Kolom deskripsi kategori baru --}}
            <label for="new-desc">Deskripsi (opsional)</label>        {{-- Label deskripsi --}}
            <input id="new-desc" name="description" maxlength="255">  {{-- Input deskripsi --}}
        </div>
    </div>
    <div>                                                                                  {{-- Bagian unggah logo kategori baru --}}
        <label for="new-logo">Logo (opsional; JPG, PNG, WEBP, GIF; maks 1 MB)</label>      {{-- Label logo --}}
        <input id="new-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/gif" data-image-preview="new-logo-preview">  {{-- Input file logo dengan pratinjau JS --}}
        <img id="new-logo-preview" class="poster-thumb" alt="Pratinjau logo baru" hidden>  {{-- Elemen pratinjau logo --}}
    </div>
    <div><button>Tambah kategori</button></div>  {{-- Tombol tambah kategori --}}
</form>

@foreach ($categories as $c)                                                                {{-- Iterasi daftar setiap kategori yang sudah ada --}}
    <form method="post" action="{{ route('admin.categories.handle') }}" enctype="multipart/form-data" class="panel cat-admin">  {{-- Form edit kategori --}}
        @csrf                                                                               {{-- Token keamanan CSRF --}}
        <input type="hidden" name="id" value="{{ $c->id }}">                                {{-- ID kategori yang diedit --}}
        <div class="cat-admin-head">                                                        {{-- Baris header ikon/logo, nama, dan badge status aktif --}}
            <span class="cat-preview">{!! category_icon_html($c, 'cat-logo-lg') !!}</span>  {{-- Logo atau ikon kategori saat ini --}}
            <div>                                                                           {{-- Nama dan status aktif --}}
                <b>{{ $c->name }}</b>                                                       {{-- Nama kategori --}}
                <span class="badge s-{{ $c->is_active ? 'approved' : 'rejected' }}">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</span>  {{-- Badge status aktif/nonaktif --}}
            </div>
        </div>

        <div class="grid2">                                                                   {{-- Grid 2 kolom edit nama dan deskripsi --}}
            <div>                                                                             {{-- Kolom edit nama --}}
                <label for="n{{ $c->id }}">Nama kategori</label>                              {{-- Label nama --}}
                <input id="n{{ $c->id }}" name="name" value="{{ $c->name }}" maxlength="80">  {{-- Input nama kategori --}}
            </div>
            <div>                                                                                            {{-- Kolom edit deskripsi --}}
                <label for="d{{ $c->id }}">Deskripsi</label>                                                 {{-- Label deskripsi --}}
                <input id="d{{ $c->id }}" name="description" value="{{ $c->description }}" maxlength="255">  {{-- Input deskripsi kategori --}}
            </div>
        </div>

        <div>                                                                           {{-- Bagian ubah atau hapus logo kategori --}}
            <label for="l{{ $c->id }}">{{ $c->logo_path ? 'Ganti logo' : 'Tambah logo' }} (JPG, PNG, WEBP, GIF; maks 1 MB)</label>  {{-- Label input logo --}}
            <input id="l{{ $c->id }}" type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/gif" data-image-preview="lp{{ $c->id }}">  {{-- Input file logo --}}
            <img id="lp{{ $c->id }}" class="poster-thumb" alt="Pratinjau logo" hidden>  {{-- Pratinjau logo baru --}}
            @if ($c->logo_path)                                                         {{-- Tampilkan opsi hapus logo jika saat ini memiliki logo --}}
                <label class="check"><input type="checkbox" name="remove_logo" value="1"> Hapus logo (kembali ke ikon bawaan)</label>  {{-- Checkbox hapus logo --}}
            @endif
        </div>

        <input type="hidden" name="slug" value="{{ $c->slug }}">  {{-- Menyimpan slug kategori secara tersembunyi tanpa ditampilkan di UI --}}

        <div class="row">                                                             {{-- Baris tombol simpan dan toggle aktif/nonaktif --}}
            <button class="btn sm" name="act" value="save">Simpan perubahan</button>  {{-- Tombol simpan perubahan --}}
            <button class="btn alt sm" name="act" value="toggle">{{ $c->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>  {{-- Tombol aktifkan/nonaktifkan --}}
        </div>
    </form>
@endforeach
@endsection  {{-- Menutup section admin_content --}}
