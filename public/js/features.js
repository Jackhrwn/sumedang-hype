// Fungsi file: Skrip fitur tambahan (wilayah berantai, mode/biaya event, pratinjau gambar, lightbox, menu profil, dan dialog logout).
(function () {     // Dibungkus fungsi agar variabel tidak bocor ke global
    'use strict';  // Mode ketat mencegah kesalahan umum

    // ---------- Dropdown kecamatan -> desa/kelurahan ----------
    var dataEl = document.getElementById('region-data');                                           // Data wilayah (JSON) yang dicetak server
    var regions = [];                                                                              // Daftar kecamatan beserta desanya
    if (dataEl) { try { regions = JSON.parse(dataEl.textContent); } catch (e) { regions = []; } }  // Baca JSON dengan aman

    function fillVillages(districtSelect, villageSelect, selectedId) {                              // Isi pilihan desa sesuai kecamatan
        var district = regions.filter(function (r) { return String(r.id) === districtSelect.value; })[0];  // Cari kecamatan terpilih
        villageSelect.innerHTML = '';                                                               // Kosongkan pilihan lama
        var first = document.createElement('option');                                               // Opsi pertama sebagai petunjuk
        first.value = '';                                                                           // Nilai kosong berarti belum memilih
        first.textContent = district ? 'Pilih desa/kelurahan' : 'Pilih kecamatan terlebih dahulu';  // Teks petunjuk
        villageSelect.appendChild(first);                                                           // Tambahkan petunjuk ke dropdown
        if (!district) { return; }                                                                  // Tanpa kecamatan, tidak ada desa untuk ditampilkan
        district.villages.forEach(function (v) {                                                    // Tambahkan hanya desa milik kecamatan ini
            var option = document.createElement('option');                                          // Buat satu opsi desa
            option.value = v.id;                                                                    // ID desa dikirim ke server
            option.textContent = (v.type === 'kelurahan' ? 'Kelurahan ' : '') + v.name;             // Tandai kelurahan
            if (selectedId && String(v.id) === String(selectedId)) { option.selected = true; }      // Pulihkan pilihan sebelumnya
            villageSelect.appendChild(option);                                                      // Masukkan ke dropdown
        });
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-district-select]'), function (districtSelect) {  // Tiap dropdown kecamatan
        var scope = districtSelect.closest('form') || document;                                    // Dropdown desa dicari dalam form yang sama
        var villageSelect = scope.querySelector('[data-village-select]');                          // Dropdown desa pasangannya
        if (!villageSelect) { return; }                                                            // Lewati bila tidak ada pasangan
        fillVillages(districtSelect, villageSelect, villageSelect.getAttribute('data-selected'));  // Isi awal (mode edit)
        districtSelect.addEventListener('change', function () { fillVillages(districtSelect, villageSelect, ''); });  // Ganti kecamatan = ganti desa
    });

    // ---------- Mode acara: offline menampilkan alamat, online menyembunyikannya ----------
    var modeSelect = document.querySelector('[data-mode-toggle]');  // Dropdown mode acara
    function applyMode() {                                          // Terapkan tampilan sesuai mode
        var offline = modeSelect.value !== 'online';                // Offline = butuh lokasi
        var block = document.querySelector('[data-offline-only]');  // Blok kolom alamat
        var note = document.querySelector('[data-online-note]');    // Catatan khusus event online
        if (block) { block.hidden = !offline; }                     // Tampil/sembunyikan alamat
        if (note) { note.hidden = offline; }                        // Kebalikannya untuk catatan online
        Array.prototype.forEach.call(document.querySelectorAll('[data-offline-only] [data-required]'), function (el) {  // Kolom wajib alamat
            el.required = offline;                                  // Hanya wajib saat offline agar form online tidak tertahan
        });
    }
    if (modeSelect) { applyMode(); modeSelect.addEventListener('change', applyMode); }  // Jalankan awal dan saat berubah

    // ---------- Biaya: nominal hanya tampil saat berbayar ----------
    var priceSelect = document.querySelector('[data-price-toggle]');                       // Dropdown jenis biaya
    function applyPrice() {                                                                // Terapkan tampilan sesuai jenis biaya
        var box = document.getElementById(priceSelect.getAttribute('data-price-toggle'));  // Kotak nominal
        if (!box) { return; }                                                              // Tidak ada kotak, tidak ada yang diatur
        var paid = priceSelect.value === box.getAttribute('data-show-when');               // Berbayar?
        box.hidden = !paid;                                                                // Tampil hanya saat berbayar
        var input = box.querySelector('input');                                            // Kolom nominal
        if (input) { input.required = paid; if (!paid) { input.value = ''; } }             // Wajib saat berbayar, dikosongkan saat gratis
    }
    if (priceSelect) { applyPrice(); priceSelect.addEventListener('change', applyPrice); }  // Jalankan awal dan saat berubah

    // ---------- Pratinjau satu gambar sebelum disimpan ----------
    Array.prototype.forEach.call(document.querySelectorAll('[data-image-preview]'), function (input) {  // Tiap input gambar
        input.addEventListener('change', function () {                                       // Saat pengguna memilih file
            var target = document.getElementById(input.getAttribute('data-image-preview'));  // Elemen img pratinjau
            var file = input.files && input.files[0];                                        // File yang dipilih
            if (!target) { return; }                                                         // Tanpa target tidak ada pratinjau
            if (file && /^image\//.test(file.type)) {                                        // Hanya gambar yang ditampilkan
                target.src = URL.createObjectURL(file);                                      // Buat URL sementara dari file lokal
                target.hidden = false;                                                       // Tampilkan pratinjau
            } else {                                                                         // Bukan gambar atau dibatalkan
                target.removeAttribute('src');                                               // Hapus pratinjau lama
                target.hidden = true;                                                        // Sembunyikan
            }
        });
    });

    // ---------- Foto bukti laporan: banyak file, pratinjau, hapus/ganti sebelum kirim ----------
    Array.prototype.forEach.call(document.querySelectorAll('[data-photo-picker]'), function (picker) {  // Tiap pemilih foto
        var input = picker.querySelector('[data-photo-input]');                            // Input file asli
        var list = picker.querySelector('[data-photo-list]');                              // Wadah pratinjau
        var error = picker.querySelector('[data-photo-error]');                            // Wadah pesan
        var max = parseInt(picker.getAttribute('data-max'), 10) || 3;                      // Jumlah foto maksimal
        var maxBytes = (parseInt(picker.getAttribute('data-max-mb'), 10) || 2) * 1048576;  // Batas ukuran per foto
        var allowed = ['image/jpeg', 'image/png', 'image/webp'];                           // Format yang diizinkan
        var files = [];                                                                    // Daftar foto yang akan dikirim

        function sync() {                                                                           // Samakan input file dengan daftar, lalu gambar ulang pratinjau
            try {                                                                                   // DataTransfer tidak ada di browser yang sangat lama
                var transfer = new DataTransfer();                                                  // Wadah file buatan
                files.forEach(function (f) { transfer.items.add(f); });                             // Masukkan semua foto terpilih
                input.files = transfer.files;                                                       // Input kini hanya berisi foto yang masih dipilih
            } catch (e) { /* tanpa DataTransfer, input bawaan tetap dipakai */ }                    // Abaikan bila tidak didukung
            list.innerHTML = '';                                                                    // Kosongkan pratinjau lama
            files.forEach(function (f, index) {                                                     // Satu kartu pratinjau per foto
                var item = document.createElement('div');                                           // Kartu foto
                item.className = 'photo-item';                                                      // Kelas gaya kartu
                var img = document.createElement('img');                                            // Gambar pratinjau
                img.src = URL.createObjectURL(f);                                                   // URL sementara dari file lokal
                img.alt = 'Pratinjau foto bukti ' + (index + 1);                                    // Teks alternatif
                var remove = document.createElement('button');                                      // Tombol hapus
                remove.type = 'button';                                                             // Bukan tombol submit
                remove.className = 'photo-remove';                                                  // Kelas gaya tombol hapus
                remove.setAttribute('aria-label', 'Hapus foto ' + (index + 1));                     // Label aksesibilitas
                remove.textContent = '\u00d7';                                                      // Tanda silang
                remove.addEventListener('click', function () { files.splice(index, 1); sync(); });  // Hapus lalu gambar ulang
                item.appendChild(img);                                                              // Susun gambar ke kartu
                item.appendChild(remove);                                                           // Susun tombol hapus ke kartu
                list.appendChild(item);                                                             // Tampilkan kartu
            });
        }

        input.addEventListener('change', function () {                                             // Saat pengguna memilih foto
            var problems = [];                                                                     // Kumpulan pesan masalah
            Array.prototype.forEach.call(input.files, function (f) {                               // Periksa tiap foto baru
                if (allowed.indexOf(f.type) === -1) { problems.push(f.name + ': format harus JPG, PNG, atau WEBP.'); return; }  // Format salah
                if (f.size > maxBytes) { problems.push(f.name + ': ukuran melebihi batas.'); return; }  // Terlalu besar
                if (files.length >= max) { problems.push('Maksimal ' + max + ' foto.'); return; }  // Melebihi jumlah
                files.push(f);                                                                     // Foto lolos pemeriksaan awal
            });
            if (error) { error.textContent = problems.join(' '); error.hidden = problems.length === 0; }  // Tampilkan masalah
            sync();  // Perbarui input dan pratinjau
        });
    });

    // ---------- Ganti email: minta password saat ini ----------
    var emailInput = document.querySelector('[data-email-original]');   // Kolom email profil
    var emailConfirm = document.querySelector('[data-email-confirm]');  // Kotak password konfirmasi
    if (emailInput && emailConfirm) {                                   // Hanya di halaman profil
        emailInput.addEventListener('input', function () {              // Saat email diketik
            var changed = emailInput.value.trim().toLowerCase() !== emailInput.getAttribute('data-email-original').toLowerCase();  // Berubah?
            emailConfirm.hidden = !changed;                             // Tampilkan kotak password hanya bila email berubah
            var pw = emailConfirm.querySelector('input');               // Kolom password
            if (pw) { pw.required = changed; }                          // Wajib hanya bila email berubah
        });
    }

    // ---------- Lightbox: perbesar foto bukti ----------
    var lightbox = null;                                                                           // Overlay dibuat saat pertama kali dibutuhkan
    function closeLightbox() { if (lightbox) { lightbox.hidden = true; } }                         // Tutup overlay
    document.addEventListener('click', function (event) {                                          // Satu pendengar klik untuk seluruh halaman
        var trigger = event.target.closest('[data-lightbox]');                                     // Foto/tautan yang bisa diperbesar
        if (!trigger) { if (lightbox && event.target === lightbox) { closeLightbox(); } return; }  // Klik latar menutup overlay
        event.preventDefault();                                                                    // Jangan buka tautan di tab baru
        if (!lightbox) {                                                                           // Buat overlay sekali saja
            lightbox = document.createElement('div');                                              // Latar gelap
            lightbox.className = 'lightbox';                                                       // Kelas gaya overlay
            lightbox.setAttribute('role', 'dialog');                                               // Beri tahu pembaca layar ini dialog
            lightbox.setAttribute('aria-modal', 'true');                                           // Fokus terkunci pada dialog
            lightbox.innerHTML = '<button type="button" class="lightbox-close" aria-label="Tutup">\u00d7</button><img alt="Foto bukti diperbesar">';  // Isi overlay
            lightbox.querySelector('.lightbox-close').addEventListener('click', closeLightbox);    // Tombol tutup
            document.body.appendChild(lightbox);                                                   // Pasang ke halaman
        }
        lightbox.querySelector('img').src = trigger.getAttribute('href') || trigger.getAttribute('src');  // Muat foto penuh
        lightbox.hidden = false;  // Tampilkan overlay
    });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { closeLightbox(); } });  // ESC menutup

    // ---------- Menu foto profil (dropdown) ----------
    Array.prototype.forEach.call(document.querySelectorAll('[data-profile-menu]'), function (menu) {  // Tiap menu profil di navbar
        var trigger = menu.querySelector('.profile-trigger');                                         // Tombol foto profil
        var panel = menu.querySelector('.profile-panel');                                             // Panel dropdown
        var timer = null;                                                                             // Penunda penyembunyian setelah animasi selesai
        function open() {                                                                             // Buka dropdown
            clearTimeout(timer);                                                                      // Batalkan penyembunyian yang tertunda
            panel.hidden = false;                                                                     // Tampilkan elemen
            requestAnimationFrame(function () { menu.classList.add('is-open'); });                    // Picu transisi masuk
            trigger.setAttribute('aria-expanded', 'true');                                            // Beri tahu pembaca layar
        }
        function close() {                                                  // Tutup dropdown
            menu.classList.remove('is-open');                               // Mulai transisi keluar
            trigger.setAttribute('aria-expanded', 'false');                 // Perbarui status aksesibilitas
            timer = setTimeout(function () { panel.hidden = true; }, 180);  // Sembunyikan setelah transisi
        }
        trigger.addEventListener('click', function (event) {                       // Klik foto profil
            event.stopPropagation();                                               // Cegah penutupan oleh pendengar dokumen
            if (menu.classList.contains('is-open')) { close(); } else { open(); }  // Buka/tutup bergantian
        });
        document.addEventListener('click', function (event) {                                     // Klik di mana saja
            if (menu.classList.contains('is-open') && !menu.contains(event.target)) { close(); }  // Di luar menu: tutup
        });
        document.addEventListener('keydown', function (event) {  // Tombol keyboard
            if (event.key === 'Escape' && menu.classList.contains('is-open')) { close(); trigger.focus(); }  // ESC menutup
        });
        menu.addEventListener('profile-menu-close', close);  // Dipanggil saat dialog logout dibuka
    });

    // ---------- Dialog konfirmasi logout (semua tombol Keluar: pengguna dan admin) ----------
    var logoutModal = document.getElementById('logout-modal');        // Dialog yang dicetak footer
    function closeLogout() { if (logoutModal) { logoutModal.hidden = true; document.body.classList.remove('modal-open'); } }  // Tutup dialog
    document.addEventListener('click', function (event) {             // Satu pendengar klik untuk dialog
        var opener = event.target.closest('[data-logout-open]');      // Tautan Keluar mana pun
        if (opener && logoutModal) {                                  // Dialog tersedia (pengguna sedang login)
            event.preventDefault();                                   // Jangan langsung ke halaman logout
            Array.prototype.forEach.call(document.querySelectorAll('[data-profile-menu]'), function (m) { m.dispatchEvent(new Event('profile-menu-close')); });  // Tutup dropdown profil
            logoutModal.hidden = false;                               // Tampilkan dialog
            document.body.classList.add('modal-open');                // Kunci scroll latar
            logoutModal.querySelector('[data-modal-close]').focus();  // Fokus awal pada Batal (aksi aman)
            return;                                                   // Selesai untuk klik ini
        }
        if (logoutModal && !logoutModal.hidden && (event.target.closest('[data-modal-close]') || event.target === logoutModal)) { closeLogout(); }  // Batal atau klik latar
    });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { closeLogout(); } });  // ESC menutup dialog
    if (logoutModal) {                                                                   // Umpan balik visual saat "Ya, Keluar" ditekan
        logoutModal.querySelector('form').addEventListener('submit', function (event) {  // Saat formulir logout dikirim
            var button = event.submitter || logoutModal.querySelector('.btn.danger');    // Tombol yang ditekan
            button.classList.add('is-loading');                                          // Gaya sedang memproses
            button.textContent = 'Keluar...';                                            // Teks proses
        });
    }
})();  // Jalankan seluruh skrip
