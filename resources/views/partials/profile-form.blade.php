{{-- Fungsi file: Komponen partial formulir profil pengguna & admin lengkap dengan cropper foto profil, data akun, biodata, dan alamat. --}}
@php
    $v = $values ?? []; // Data nilai profil saat ini atau input form sebelumnya
    $g = fn (string $k) => $v[$k] ?? ''; // Helper singkat mengambil nilai field profil
@endphp

<script type="application/json" id="region-data">@json($regions)</script>  {{-- Data JSON pohon wilayah Sumedang untuk dropdown desa dinamis --}}

<div class="profile-head">                                                             {{-- Bagian header kartu profil dengan avatar besar, nama, role, dan email --}}
    <div class="profile-photo" data-photo-preview>                                     {{-- Kontainer pratinjau foto profil --}}
        {!! avatar_html($g('name'), $v['photo_path'] ?? null, 'avatar avatar-xl') !!}  {{-- Menampilkan foto profil atau inisial --}}
    </div>
    <div>                                                                         {{-- Informasi identitas akun --}}
        <h1>{{ $g('name') }}</h1>                                                 {{-- Nama lengkap pengguna --}}
        <span class="badge r-{{ $v['role'] ?? 'user' }}">{{ $roleLabel }}</span>  {{-- Badge role (Admin atau Pengguna) --}}
        <p class="meta">{{ $g('email') }}</p>                                     {{-- Alamat email akun --}}
    </div>
</div>

<form class="panel form profile-form" method="post" action="{{ $action }}" enctype="multipart/form-data">  {{-- Form pembaruan data profil --}}
    @csrf                                                                                                  {{-- Token keamanan CSRF --}}
    <fieldset class="fs">                                                                                  {{-- Bagian pengaturan foto profil --}}
        <legend>Foto profil</legend>                                                                       {{-- Judul fieldset foto --}}
        <div class="photo-edit" data-cropper data-endpoint="{{ route('profile.photo') }}" data-csrf="{{ csrf_token() }}">  {{-- Kontrol cropper foto profil AJAX --}}
            {!! avatar_html($g('name'), $v['photo_path'] ?? null, 'avatar avatar-xl') !!}                  {{-- Avatar pratinjau --}}
            <div>                                                                                          {{-- Tombol pilih foto dan petunjuk --}}
                <input id="photo-file" class="visually-hidden" type="file" accept="image/jpeg,image/png,image/webp" data-cropper-input>  {{-- Input file gambar tersembunyi --}}
                <label for="photo-file" class="btn alt sm"><i class="bi bi-image"></i> Pilih foto</label>  {{-- Tombol pemicu pilih file --}}
                <p class="meta">JPG, PNG, atau WEBP. Setelah memilih, geser dan perbesar foto, lalu tekan Simpan Foto.</p>  {{-- Petunjuk penggunaan cropper --}}
                <p class="photo-error" data-cropper-error role="alert" hidden></p>                         {{-- Tempat pesan error unggah foto --}}
            </div>
        </div>
        <noscript>                                                                                      {{-- Fallback input file standar jika JavaScript tidak aktif --}}
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">                   {{-- Input file non-JS --}}
            <p class="meta">Tanpa JavaScript, foto dipotong otomatis di bagian tengah (maks 2 MB).</p>  {{-- Keterangan fallback --}}
        </noscript>
        @if (!empty($v['photo_path']))  {{-- Opsi hapus foto jika pengguna sudah memiliki foto profil --}}
            <label class="check"><input type="checkbox" name="remove_photo" value="1"> Hapus foto profil saat ini</label>  {{-- Checkbox hapus foto --}}
        @endif
    </fieldset>

    <fieldset class="fs">                                                                                 {{-- Bagian data utama akun --}}
        <legend>Akun</legend>                                                                             {{-- Judul fieldset akun --}}
        <label for="name">Nama lengkap {!! req_tag() !!}</label>                                          {{-- Label nama lengkap (wajib) --}}
        <input id="name" name="name" value="{{ $g('name') }}" maxlength="100" required>                   {{-- Input nama lengkap --}}
        <label for="email">Email {!! req_tag() !!}</label>                                                {{-- Label email (wajib) --}}
        <input id="email" type="email" name="email" value="{{ $g('email') }}" maxlength="190" required data-email-original="{{ $g('email') }}">  {{-- Input email dengan penanda nilai awal --}}
        <div data-email-confirm hidden>                                                                   {{-- Blok konfirmasi password saat ini yang muncul otomatis jika email diubah --}}
            <label for="cpw">Password saat ini {!! req_tag() !!}</label>                                  {{-- Label password saat ini --}}
            <div class="pw">                                                                              {{-- Pembungkus input password dan tombol intip --}}
                <input id="cpw" type="password" name="current_password" autocomplete="current-password">  {{-- Input password konfirmasi --}}
                <button type="button" class="pw-toggle" data-toggle-password="cpw" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>  {{-- Tombol intip sandi --}}
            </div>
            <p class="meta">Diperlukan hanya saat mengganti email, demi keamanan akun.</p>  {{-- Keterangan keamanan --}}
        </div>
    </fieldset>

    <fieldset class="fs">                                                                                            {{-- Bagian biodata pribadi opsional --}}
        <legend>Data pribadi</legend>                                                                                {{-- Judul fieldset data pribadi --}}
        <div class="grid2">                                                                                          {{-- Tata letak 2 kolom --}}
            <div>                                                                                                    {{-- Kolom nomor telepon/WA --}}
                <label for="phone">Nomor telepon/WhatsApp {!! req_tag(false) !!}</label>                             {{-- Label nomor telepon --}}
                <input id="phone" name="phone" value="{{ $g('phone') }}" inputmode="tel" placeholder="08123456789">  {{-- Input nomor telepon --}}
            </div>
            <div>                                                                                 {{-- Kolom jenis kelamin --}}
                <label for="gender">Jenis kelamin {!! req_tag(false) !!}</label>                  {{-- Label jenis kelamin --}}
                <select id="gender" name="gender">                                                {{-- Dropdown jenis kelamin --}}
                    <option value="">Tidak disebutkan</option>                                    {{-- Opsi kosong --}}
                    <option value="L" @selected(($v['gender'] ?? '') === 'L')>Laki-laki</option>  {{-- Opsi laki-laki --}}
                    <option value="P" @selected(($v['gender'] ?? '') === 'P')>Perempuan</option>  {{-- Opsi perempuan --}}
                </select>
            </div>
            <div>                                                                                  {{-- Kolom tempat lahir --}}
                <label for="bp">Tempat lahir {!! req_tag(false) !!}</label>                        {{-- Label tempat lahir --}}
                <input id="bp" name="birth_place" value="{{ $g('birth_place') }}" maxlength="80">  {{-- Input tempat lahir --}}
            </div>
            <div>                                                             {{-- Kolom tanggal lahir --}}
                <label for="bd">Tanggal lahir {!! req_tag(false) !!}</label>  {{-- Label tanggal lahir --}}
                <input id="bd" type="date" name="birth_date" value="{{ $g('birth_date') }}" max="{{ date('Y-m-d') }}">  {{-- Input tanggal lahir maks hari ini --}}
            </div>
        </div>
    </fieldset>

    <fieldset class="fs">                      {{-- Bagian alamat tempat tinggal untuk rekomendasi event terdekat --}}
        <legend>Alamat</legend>                {{-- Judul fieldset alamat --}}
        <div class="infobox">                  {{-- Penjelasan kegunaan dan privasi data alamat --}}
            <i class="bi bi-info-circle"></i>  {{-- Ikon informasi --}}
            <span>Alamat dipakai untuk merekomendasikan event terdekat di halaman Home. Data ini tidak ditampilkan kepada publik.</span>  {{-- Teks info privasi --}}
        </div>
        <label for="addr">Alamat lengkap {!! req_tag(false) !!}</label>            {{-- Label alamat lengkap --}}
        <input id="addr" name="address" value="{{ $g('address') }}" maxlength="255" placeholder="Jalan, dusun/kampung, RT/RW">  {{-- Input alamat lengkap --}}
        <div class="grid2">                                                        {{-- Baris 2 kolom kecamatan dan desa --}}
            <div>                                                                  {{-- Kolom pilih kecamatan --}}
                <label for="district_id">Kecamatan {!! req_tag(false) !!}</label>  {{-- Label kecamatan --}}
                <select id="district_id" name="district_id" data-district-select>  {{-- Dropdown kecamatan Sumedang --}}
                    <option value="">Pilih kecamatan</option>                      {{-- Opsi awal --}}
                    @foreach ($regions as $r)                                      {{-- Iterasi daftar kecamatan --}}
                        <option value="{{ $r['id'] }}" @selected((string) ($v['district_id'] ?? '') === (string) $r['id'])>{{ $r['name'] }}</option>  {{-- Opsi kecamatan --}}
                    @endforeach
                </select>
            </div>
            <div>                                                                      {{-- Kolom pilih desa/kelurahan --}}
                <label for="village_id">Desa/Kelurahan {!! req_tag(false) !!}</label>  {{-- Label desa/kelurahan --}}
                <select id="village_id" name="village_id" data-village-select data-selected="{{ $g('village_id') }}">  {{-- Dropdown desa dinamis via JS --}}
                    <option value="">Pilih kecamatan terlebih dahulu</option>          {{-- Opsi awal --}}
                </select>
            </div>
        </div>
        <label for="pmaps">Link Google Maps lokasi tinggal {!! req_tag() !!}</label>  {{-- Label link Google Maps tempat tinggal (wajib) --}}
        <input id="pmaps" type="url" name="maps_url" value="{{ $g('maps_url') }}" maxlength="500" placeholder="https://maps.app.goo.gl/xxxxxxxx" required>  {{-- Input link Maps wajib --}}
        <p class="meta">Wajib diisi. Dengan tautan ini jarak ke event terdekat dapat dihitung dengan akurat.</p>  {{-- Petunjuk wajib tautan Maps --}}
    </fieldset>

    <fieldset class="fs">                                                                  {{-- Bagian informasi tambahan / bio --}}
        <legend>Informasi tambahan</legend>                                                {{-- Judul fieldset --}}
        <label for="bio">Tentang saya {!! req_tag(false) !!}</label>                       {{-- Label bio --}}
        <textarea id="bio" name="bio" rows="3" maxlength="500">{{ $g('bio') }}</textarea>  {{-- Input teks bio --}}
    </fieldset>

    <p><button>Simpan profil</button></p>  {{-- Tombol simpan perubahan profil --}}
</form>

<div class="crop-modal" data-crop-modal role="dialog" aria-modal="true" aria-label="Atur foto profil" hidden>  {{-- Modal dialog pemotongan foto profil --}}
    <div class="crop-box">                                                                                     {{-- Kotak konten modal cropper --}}
        <h2>Atur foto profil</h2>                                                                              {{-- Judul modal --}}
        <div class="crop-stage">                                                                               {{-- Area kanvas pemotongan foto --}}
            <div class="crop-viewport" data-crop-viewport tabindex="0" aria-label="Area foto: geser dengan mouse, jari, atau tombol panah">  {{-- Viewport geser foto --}}
                <img data-crop-image alt="Foto yang akan dipotong" draggable="false">                          {{-- Elemen gambar yang digeser/di-zoom --}}
            </div>
        </div>
        <label class="crop-zoom">Perbesar / perkecil                                                          {{-- Slider zoom foto --}}
            <input type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom aria-label="Zoom foto">  {{-- Input range zoom 1x hingga 3x --}}
        </label>
        <div class="crop-preview-row">                                                      {{-- Baris pratinjau hasil crop berbentuk lingkaran/kotak --}}
            <canvas class="crop-preview" width="96" height="96" data-crop-preview aria-label="Pratinjau foto profil"></canvas>  {{-- Kanvas pratinjau 96x96 --}}
            <span class="meta">Pratinjau hasil. Bagian di luar kotak akan dipotong.</span>  {{-- Keterangan pratinjau --}}
        </div>
        <p class="photo-error" data-crop-error role="alert" hidden></p>            {{-- Pesan error di dalam modal cropper --}}
        <div class="modal-actions">                                                {{-- Tombol batal dan simpan di modal --}}
            <button type="button" class="btn alt" data-crop-cancel>Batal</button>  {{-- Tombol tutup modal tanpa simpan --}}
            <button type="button" class="btn" data-crop-save>Simpan Foto</button>  {{-- Tombol kirim hasil crop ke server --}}
        </div>
    </div>
</div>
