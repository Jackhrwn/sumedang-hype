{{-- Fungsi file: Komponen partial untuk menampilkan kotak pesan notifikasi (sukses atau error) beserta tombol tutup. --}}
<div class="flash {{ $type ?? 'ok' }}" role="alert">                                          {{-- Kotak pesan alert dengan kelas tipe ok atau err --}}
    <span>{{ $message }}</span>                                                               {{-- Teks pesan notifikasi --}}
    <button type="button" class="flash-close" data-dismiss aria-label="Tutup pemberitahuan">  {{-- Tombol menutup alert --}}
        <i class="bi bi-x-lg"></i>                                                            {{-- Ikon silang tutup --}}
    </button>
</div>
