{{-- Fungsi file: Komponen partial seluruh field formulir pengajuan dan edit event (informasi, waktu, lokasi Sumedang, biaya, dan kontak). --}}
@php
    $d = $values ?? []; // Nilai input awal atau hasil validasi gagal
    $mode = ($d['mode'] ?? 'offline') === 'online' ? 'online' : 'offline'; // Mode acara aktif (default offline)
    $v = fn (string $k) => $d[$k] ?? ''; // Helper singkat mengambil nilai field berdasarkan key
@endphp

<script type="application/json" id="region-data">@json($regions)</script>  {{-- Data JSON pohon kecamatan & desa Sumedang untuk JavaScript --}}

<fieldset class="fs">                                                                   {{-- Kelompok input informasi dasar event --}}
    <legend>Informasi event</legend>                                                    {{-- Judul kelompok fieldset --}}
    <label for="title">Judul event {!! req_tag() !!}</label>                            {{-- Label judul event (wajib) --}}
    <input id="title" name="title" value="{{ $v('title') }}" maxlength="160" required>  {{-- Input judul event --}}

    <label for="cat">Kategori {!! req_tag() !!}</label>  {{-- Label kategori event (wajib) --}}
    <select id="cat" name="category_id">                 {{-- Dropdown pilihan kategori --}}
        @foreach ($categories as $c)                     {{-- Iterasi daftar kategori aktif --}}
            <option value="{{ $c->id }}" @selected((string) $v('category_id') === (string) $c->id)>{{ $c->name }}</option>  {{-- Opsi kategori --}}
        @endforeach
    </select>

    <label for="desc">Deskripsi {!! req_tag() !!}</label>                                        {{-- Label deskripsi event (wajib) --}}
    <textarea id="desc" name="description" rows="5" required>{{ $v('description') }}</textarea>  {{-- Input teks deskripsi lengkap --}}

    <label for="poster">Poster (JPG/PNG/WEBP, maks 2 MB) {!! req_tag() !!}</label>                  {{-- Label unggah poster (wajib) --}}
    <input id="poster" type="file" name="poster" accept="image/jpeg,image/png,image/webp">          {{-- Input file gambar poster --}}
    @if (!empty($d['poster_path']))                                                                 {{-- Tampilkan pratinjau poster lama saat mode edit --}}
        <p class="meta">Poster saat ini (kosongkan input di atas untuk tetap memakainya):</p>       {{-- Keterangan poster lama --}}
        <img src="{{ poster_url($d['poster_path']) }}" alt="Poster saat ini" class="poster-thumb">  {{-- Gambar poster saat ini --}}
    @endif
</fieldset>

<fieldset class="fs">                                                                              {{-- Kelompok input jadwal waktu pelaksanaan event --}}
    <legend>Waktu pelaksanaan</legend>                                                             {{-- Judul kelompok waktu pelaksanaan --}}
    <div class="grid2">                                                                            {{-- Tata letak 2 kolom untuk tanggal dan jam --}}
        <div>                                                                                      {{-- Kolom tanggal mulai --}}
            <label for="sd">Tanggal mulai {!! req_tag() !!}</label>                                {{-- Label tanggal mulai (wajib) --}}
            <input id="sd" type="date" name="start_date" value="{{ $v('start_date') }}" required>  {{-- Input tanggal mulai --}}
        </div>
        <div>                                                                                      {{-- Kolom jam mulai --}}
            <label for="st">Waktu mulai {!! req_tag() !!}</label>                                  {{-- Label jam mulai (wajib) --}}
            <input id="st" type="time" name="start_time" value="{{ $v('start_time') }}" required>  {{-- Input jam mulai --}}
        </div>
        <div>                                                                                  {{-- Kolom tanggal selesai --}}
            <label for="ed">Tanggal selesai {!! req_tag() !!}</label>                          {{-- Label tanggal selesai (wajib) --}}
            <input id="ed" type="date" name="end_date" value="{{ $v('end_date') }}" required>  {{-- Input tanggal selesai --}}
        </div>
        <div>                                                                                  {{-- Kolom jam selesai --}}
            <label for="et">Waktu selesai {!! req_tag() !!}</label>                            {{-- Label jam selesai (wajib) --}}
            <input id="et" type="time" name="end_time" value="{{ $v('end_time') }}" required>  {{-- Input jam selesai --}}
        </div>
    </div>
</fieldset>

<fieldset class="fs">                  {{-- Kelompok input lokasi acara --}}
    <legend>Lokasi</legend>            {{-- Judul kelompok lokasi --}}
    <div class="infobox">              {{-- Kotak pemberitahuan cakupan wilayah Sumedang --}}
        <i class="bi bi-geo-alt"></i>  {{-- Ikon lokasi --}}
        <span><b>Sumedang-Hype hanya menampilkan event yang berlokasi di Kabupaten Sumedang.</b>                           {{-- Pemberitahuan bahwa event hanya untuk wilayah Sumedang --}}
            Pengajuan dengan lokasi di luar wilayah ini akan ditolak sistem. Event online tidak memerlukan alamat.</span>  {{-- Info aturan wilayah --}}
    </div>

    <label for="mode">Mode acara</label>                                                      {{-- Label pilihan mode offline/online --}}
    <select id="mode" name="mode" data-mode-toggle>                                           {{-- Dropdown mode acara dengan pemicu toggle JS --}}
        <option value="offline" @selected($mode === 'offline')>Offline (tatap muka)</option>  {{-- Opsi tatap muka --}}
        <option value="online" @selected($mode === 'online')>Online</option>                  {{-- Opsi daring --}}
    </select>

    <div data-offline-only @if ($mode === 'online') hidden @endif>                           {{-- Blok field alamat fisik yang disembunyikan saat mode online --}}
        <details class="addr-guide">                                                         {{-- Panduan lipat cara mengisi alamat --}}
            <summary>Panduan pengisian alamat</summary>                                      {{-- Tombol buka/tutup panduan --}}
            <p>Isi dari yang paling umum ke paling rinci. Contoh format (hanya contoh):</p>  {{-- Pengantar panduan --}}
            <ul>                                                                             {{-- Daftar contoh isian alamat --}}
                <li>Nama Tempat/Gedung: <i>Gedung Serbaguna ...</i></li>                     {{-- Contoh nama gedung --}}
                <li>Jalan: <i>Jl. ... No. ...</i></li>                                       {{-- Contoh nama jalan --}}
                <li>Kecamatan &rarr; Desa/Kelurahan: pilih dari daftar</li>                  {{-- Contoh pilih wilayah --}}
                <li>Dusun/Kampung: <i>Kampung ...</i> &middot; RT/RW: <i>01 / 02</i> &middot; Kode Pos: <i>5 digit</i></li>  {{-- Contoh detail wilayah --}}
            </ul>
        </details>

        <label for="venue">Nama tempat/gedung {!! req_tag() !!}</label>                                    {{-- Label nama tempat (wajib saat offline) --}}
        <input id="venue" name="venue_name" value="{{ $v('venue_name') }}" maxlength="150" data-required>  {{-- Input nama tempat --}}

        <label for="street">Jalan {!! req_tag(false) !!}</label>  {{-- Label nama jalan (opsional) --}}
        <input id="street" name="street" value="{{ $v('street') }}" maxlength="150" placeholder="Contoh: Jl. Contoh No. 1">  {{-- Input nama jalan --}}

        <div class="grid2">                                                                      {{-- Baris 2 kolom pilih kecamatan dan desa --}}
            <div>                                                                                {{-- Kolom pilih kecamatan --}}
                <label for="district_id">Kecamatan {!! req_tag() !!}</label>                     {{-- Label kecamatan (wajib saat offline) --}}
                <select id="district_id" name="district_id" data-district-select data-required>  {{-- Dropdown kecamatan Sumedang --}}
                    <option value="">Pilih kecamatan</option>                                    {{-- Opsi awal kosong --}}
                    @foreach ($regions as $r)                                                    {{-- Iterasi daftar kecamatan --}}
                        <option value="{{ $r['id'] }}" @selected((string) $v('district_id') === (string) $r['id'])>{{ $r['name'] }}</option>  {{-- Opsi kecamatan --}}
                    @endforeach
                </select>
            </div>
            <div>                                                                 {{-- Kolom pilih desa/kelurahan --}}
                <label for="village_id">Desa/Kelurahan {!! req_tag() !!}</label>  {{-- Label desa/kelurahan (wajib saat offline) --}}
                <select id="village_id" name="village_id" data-village-select data-selected="{{ $v('village_id') }}" data-required>  {{-- Dropdown desa yang diisi dinamis oleh JS --}}
                    <option value="">Pilih kecamatan terlebih dahulu</option>     {{-- Opsi awal sebelum kecamatan dipilih --}}
                </select>
            </div>
        </div>
        <noscript><p class="meta">Aktifkan JavaScript agar daftar desa/kelurahan dapat dipilih.</p></noscript>  {{-- Pesan jika JS mati --}}

        <label for="hamlet">Dusun/Kampung {!! req_tag(false) !!}</label>  {{-- Label dusun/kampung (opsional) --}}
        <input id="hamlet" name="hamlet" value="{{ $v('hamlet') }}" maxlength="100" placeholder="Contoh: Kampung Contoh">  {{-- Input dusun/kampung --}}

        <div class="grid3">                                                                                          {{-- Baris 3 kolom untuk RT, RW, dan kode pos --}}
            <div>                                                                                                    {{-- Kolom RT --}}
                <label for="rt">RT {!! req_tag(false) !!}</label>                                                    {{-- Label RT (opsional) --}}
                <input id="rt" name="rt" value="{{ $v('rt') }}" inputmode="numeric" maxlength="3" placeholder="01">  {{-- Input nomor RT --}}
            </div>
            <div>                                                                                                    {{-- Kolom RW --}}
                <label for="rw">RW {!! req_tag(false) !!}</label>                                                    {{-- Label RW (opsional) --}}
                <input id="rw" name="rw" value="{{ $v('rw') }}" inputmode="numeric" maxlength="3" placeholder="02">  {{-- Input nomor RW --}}
            </div>
            <div>                                                            {{-- Kolom kode pos --}}
                <label for="postal">Kode pos {!! req_tag(false) !!}</label>  {{-- Label kode pos (opsional) --}}
                <input id="postal" name="postal_code" value="{{ $v('postal_code') }}" inputmode="numeric" maxlength="5" placeholder="5 digit">  {{-- Input kode pos 5 digit --}}
            </div>
        </div>

        <div class="grid2">                                                                                          {{-- Baris informasi tetap kabupaten dan provinsi --}}
            <div><label>Kabupaten</label><input value="Sumedang" readonly tabindex="-1" aria-readonly="true"></div>  {{-- Kolom tetap Kabupaten Sumedang --}}
            <div><label>Provinsi</label><input value="Jawa Barat" readonly tabindex="-1" aria-readonly="true"></div>  {{-- Kolom tetap Provinsi Jawa Barat --}}
        </div>

        <label for="maps">Link Google Maps {!! req_tag() !!}</label>  {{-- Label link Google Maps (wajib saat offline) --}}
        <input id="maps" name="maps_url" type="url" value="{{ $v('maps_url') }}" maxlength="500" placeholder="Contoh: https://maps.app.goo.gl/xxxxxxxx" data-required>  {{-- Input tautan Google Maps --}}
        <p class="meta">Buka lokasi di Google Maps, tekan Bagikan, lalu tempel tautannya di sini. Peta akan tampil di halaman event.</p>  {{-- Petunjuk mengambil link Maps --}}
    </div>
    <p class="meta" data-online-note @if ($mode !== 'online') hidden @endif>Event online: alamat tidak diperlukan.</p>  {{-- Catatan yang muncul saat mode online dipilih --}}
</fieldset>

<fieldset class="fs">                                                                            {{-- Kelompok input biaya dan pendaftaran --}}
    <legend>Biaya</legend>                                                                       {{-- Judul kelompok biaya --}}
    <label for="pt">Jenis biaya</label>                                                          {{-- Label jenis biaya --}}
    <select id="pt" name="price_type" data-price-toggle="price-field">                           {{-- Dropdown gratis atau berbayar --}}
        <option value="free" @selected(($d['price_type'] ?? 'free') === 'free')>Gratis</option>  {{-- Opsi gratis --}}
        <option value="paid" @selected(($d['price_type'] ?? '') === 'paid')>Berbayar</option>    {{-- Opsi berbayar --}}
    </select>
    <div id="price-field" data-show-when="paid" @if (($d['price_type'] ?? '') !== 'paid') hidden @endif>  {{-- Input nominal harga yang tampil hanya saat berbayar --}}
        <label for="pa">Nominal (Rp) {!! req_tag() !!}</label>                                            {{-- Label nominal harga (wajib jika berbayar) --}}
        <input id="pa" type="number" min="1" step="1" name="price_amount" value="{{ $v('price_amount') }}" placeholder="Contoh: 25000">  {{-- Input angka nominal --}}
    </div>

    <label for="reg">Tautan pendaftaran {!! req_tag(false) !!}</label>                        {{-- Label link pendaftaran (opsional) --}}
    <input id="reg" type="url" name="registration_url" value="{{ $v('registration_url') }}">  {{-- Input URL pendaftaran --}}
</fieldset>

<fieldset class="fs">                                                                                   {{-- Kelompok input penyelenggara dan kontak --}}
    <legend>Penyelenggara dan kontak</legend>                                                           {{-- Judul kelompok kontak --}}
    <label for="org">Nama penyelenggara {!! req_tag() !!}</label>                                       {{-- Label nama penyelenggara (wajib) --}}
    <input id="org" name="organizer_name" value="{{ $v('organizer_name') }}" maxlength="120" required>  {{-- Input nama penyelenggara --}}

    <div class="grid2">                                                {{-- Grid 2 kolom rincian kontak --}}
        <div>                                                          {{-- Kolom nama narahubung --}}
            <label for="cn">Nama narahubung {!! req_tag() !!}</label>  {{-- Label nama narahubung (wajib) --}}
            <input id="cn" name="contact_name" value="{{ $v('contact_name') }}" maxlength="100" placeholder="Contoh: Nama Panitia" required>  {{-- Input nama narahubung --}}
        </div>
        <div>                                                                 {{-- Kolom nomor telepon/WA --}}
            <label for="cp">Nomor telepon/WhatsApp {!! req_tag() !!}</label>  {{-- Label nomor telepon/WA (wajib) --}}
            <input id="cp" name="contact_phone" value="{{ $v('contact_phone') }}" inputmode="tel" placeholder="Contoh: 08123456789" required>  {{-- Input nomor telepon/WA --}}
        </div>
        <div>                                                            {{-- Kolom email kontak --}}
            <label for="ce">Alamat email {!! req_tag(false) !!}</label>  {{-- Label email (opsional) --}}
            <input id="ce" type="email" name="contact_email" value="{{ $v('contact_email') }}" placeholder="nama@contoh.com">  {{-- Input email narahubung --}}
        </div>
        <div>                                                                                                       {{-- Kolom Instagram --}}
            <label for="ci">Akun Instagram {!! req_tag(false) !!}</label>                                           {{-- Label Instagram (opsional) --}}
            <input id="ci" name="contact_instagram" value="{{ $v('contact_instagram') }}" placeholder="@namaakun">  {{-- Input username Instagram --}}
        </div>
        <div>                                                                         {{-- Kolom media sosial lain --}}
            <label for="cs">Akun media sosial lainnya {!! req_tag(false) !!}</label>  {{-- Label media sosial lain (opsional) --}}
            <input id="cs" type="url" name="contact_social" value="{{ $v('contact_social') }}" placeholder="https://...">  {{-- Input URL media sosial lain --}}
        </div>
        <div>                                                             {{-- Kolom website resmi --}}
            <label for="cw">Website resmi {!! req_tag(false) !!}</label>  {{-- Label website resmi (opsional) --}}
            <input id="cw" type="url" name="contact_website" value="{{ $v('contact_website') }}" placeholder="https://...">  {{-- Input URL website resmi --}}
        </div>
    </div>
    <label for="cx">Informasi kontak tambahan {!! req_tag(false) !!}</label>                            {{-- Label catatan kontak tambahan (opsional) --}}
    <textarea id="cx" name="contact_note" rows="2" maxlength="500">{{ $v('contact_note') }}</textarea>  {{-- Input catatan kontak --}}
</fieldset>

<label class="agree">                                        {{-- Kotak centang persetujuan kebenaran informasi --}}
    <input type="checkbox" name="agree" value="1">           {{-- Checkbox persetujuan --}}
    Informasi yang saya isi benar dan siap diperiksa admin.  {{-- Teks pernyataan persetujuan --}}
</label>
