// Fungsi file: Pemotong foto profil (persegi) tanpa library eksternal (geser, zoom, pratinjau, lalu unggah hasilnya).
(function (root) {  // Dibungkus fungsi agar tidak mencemari global
    'use strict';   // Mode ketat

    var VIEW = 240;  // Sisi area crop di layar (px)
    var OUT = 512;   // Sisi gambar hasil (px)

    // ---------- Perhitungan murni (diuji terpisah) ----------
    function coverScale(iw, ih, view) { return Math.max(view / iw, view / ih); }        // Skala minimum agar gambar menutupi seluruh area
    function clampOffset(offset, imageLen, view) { return Math.min(0, Math.max(view - imageLen, offset)); }  // Gambar tidak boleh meninggalkan area
    function sourceRect(offX, offY, scale, view) { return { sx: -offX / scale, sy: -offY / scale, size: view / scale }; }  // Bagian gambar asli yang terlihat
    function zoomOffset(offset, oldScale, newScale, view, naturalLen) {                 // Offset baru agar titik tengah area tetap sama saat zoom
        var center = (view / 2 - offset) / oldScale;                                    // Titik tengah dalam koordinat gambar asli
        return clampOffset(view / 2 - center * newScale, naturalLen * newScale, view);  // Terapkan skala baru lalu batasi
    }

    var api = { coverScale: coverScale, clampOffset: clampOffset, sourceRect: sourceRect, zoomOffset: zoomOffset, VIEW: VIEW, OUT: OUT };  // API yang diekspor
    if (typeof module !== 'undefined' && module.exports) { module.exports = api; }  // Untuk pengujian di Node
    root.SHCrop = api;                                                              // Tersedia juga di browser
    if (typeof document === 'undefined') { return; }                                // Di luar browser tidak ada antarmuka

    // ---------- Antarmuka ----------
    function init() {                                                                 // Dipanggil setelah halaman siap
        var host = document.querySelector('[data-cropper]');                          // Blok foto profil di halaman
        var modal = document.querySelector('[data-crop-modal]');                      // Dialog crop
        if (!host || !modal) { return; }                                              // Bukan halaman profil
        var input = host.querySelector('[data-cropper-input]');                       // Input pilih file
        var hostError = host.querySelector('[data-cropper-error]');                   // Pesan kesalahan di luar dialog
        var viewport = modal.querySelector('[data-crop-viewport]');                   // Area crop persegi
        var img = modal.querySelector('[data-crop-image]');                           // Gambar yang digeser
        var zoomInput = modal.querySelector('[data-crop-zoom]');                      // Slider zoom
        var preview = modal.querySelector('[data-crop-preview]');                     // Kanvas pratinjau
        var modalError = modal.querySelector('[data-crop-error]');                    // Pesan kesalahan di dalam dialog
        var saveButton = modal.querySelector('[data-crop-save]');                     // Tombol Simpan Foto
        var cancelButton = modal.querySelector('[data-crop-cancel]');                 // Tombol Batal
        var allowed = ['image/jpeg', 'image/png', 'image/webp'];                      // Format yang diizinkan
        var MAX_PICK = 10 * 1048576;                                                  // Batas file pilihan (hasil crop jauh lebih kecil)
        var iw = 0, ih = 0, base = 1, zoom = 1, scale = 1, x = 0, y = 0, url = null;  // Keadaan pemotong

        function show(box, text) { box.textContent = text; box.hidden = !text; }  // Tampilkan/sembunyikan pesan

        function drawTo(canvas, size) {                                        // Gambar bagian yang terlihat ke kanvas
            var ctx = canvas.getContext('2d');                                 // Konteks gambar
            ctx.fillStyle = '#ffffff';                                         // Latar putih untuk PNG transparan
            ctx.fillRect(0, 0, size, size);                                    // Isi latar
            var r = sourceRect(x, y, scale, VIEW);                             // Bagian gambar asli yang terlihat
            ctx.drawImage(img, r.sx, r.sy, r.size, r.size, 0, 0, size, size);  // Salin ke kanvas
        }

        function render() {                                              // Terapkan posisi dan ukuran ke tampilan
            scale = base * zoom;                                         // Skala saat ini
            x = clampOffset(x, iw * scale, VIEW);                        // Jaga agar gambar tetap menutupi area (sumbu x)
            y = clampOffset(y, ih * scale, VIEW);                        // Sama untuk sumbu y
            img.style.width = (iw * scale) + 'px';                       // Lebar gambar tampil
            img.style.height = (ih * scale) + 'px';                      // Tinggi gambar tampil
            img.style.transform = 'translate(' + x + 'px,' + y + 'px)';  // Geser gambar
            drawTo(preview, preview.width);                              // Perbarui pratinjau
        }

        function setZoom(value) {                      // Ubah zoom dengan titik tengah tetap
            var v = Math.min(3, Math.max(1, value));   // Batasi 1x sampai 3x
            var next = base * v;                       // Skala baru
            x = zoomOffset(x, scale, next, VIEW, iw);  // Offset x baru
            y = zoomOffset(y, scale, next, VIEW, ih);  // Offset y baru
            zoom = v;                                  // Simpan zoom
            zoomInput.value = v;                       // Sinkronkan slider
            render();                                  // Gambar ulang
        }

        window.addEventListener('resize', function () {  // Sinkronkan ukuran crop saat orientasi/perubahan layar
            if (modal.hidden || !iw || !ih) { return; }                                            // Lewati bila dialog tertutup atau gambar belum siap
            var nextView = viewport.clientWidth || viewport.getBoundingClientRect().width || 240;  // Ukuran area crop yang benar-benar tampil
            if (Math.abs(nextView - VIEW) < 1) { return; }                                         // Tidak ada perubahan ukuran berarti
            VIEW = nextView;                                                                       // Simpan ukuran area crop terbaru
            base = coverScale(iw, ih, VIEW);                                                       // Hitung ulang skala dasar
            zoom = 1;                                                                              // Kembalikan zoom ke posisi awal
            zoomInput.value = 1;                                                                   // Sinkronkan slider zoom
            x = (VIEW - iw * base) / 2;                                                            // Posisikan gambar di tengah (sumbu x)
            y = (VIEW - ih * base) / 2;                                                            // Posisikan gambar di tengah (sumbu y)
            render();                                                                              // Gambar ulang tampilan dan pratinjau
        });

        function closeModal() {                                 // Tutup dialog dan bersihkan
            modal.hidden = true;                                // Sembunyikan dialog
            document.body.classList.remove('modal-open');       // Lepas kunci scroll
            if (url) { URL.revokeObjectURL(url); url = null; }  // Bebaskan memori
            input.value = '';                                   // Izinkan memilih file yang sama lagi
            saveButton.disabled = false;                        // Aktifkan kembali tombol
            saveButton.textContent = 'Simpan Foto';             // Teks semula
        }

        function openWith(file) {                                        // Buka dialog dengan file terpilih
            show(hostError, '');                                         // Hapus pesan lama
            if (allowed.indexOf(file.type) === -1) { show(hostError, 'Format harus JPG, PNG, atau WEBP.'); input.value = ''; return; }  // Format salah
            if (file.size > MAX_PICK) { show(hostError, 'Ukuran foto maksimal 10 MB.'); input.value = ''; return; }  // Terlalu besar
            url = URL.createObjectURL(file);                             // URL sementara dari file lokal
            img.onload = function () {                                   // Setelah gambar termuat
                modal.hidden = false;                                    // Tampilkan dulu agar ukuran area responsif dapat dibaca
                VIEW = viewport.clientWidth || viewport.getBoundingClientRect().width || 240;  // Ikuti ukuran persegi crop yang benar-benar tampil
                iw = img.naturalWidth; ih = img.naturalHeight;           // Ukuran asli gambar
                base = coverScale(iw, ih, VIEW);                         // Skala dasar (menutupi area)
                zoom = 1; zoomInput.value = 1;                           // Mulai tanpa zoom tambahan
                x = (VIEW - iw * base) / 2; y = (VIEW - ih * base) / 2;  // Posisi awal di tengah
                show(modalError, '');                                    // Hapus pesan lama
                render();                                                // Tampilkan
                document.body.classList.add('modal-open');               // Kunci scroll latar
                viewport.focus();                                        // Fokus ke area crop (keyboard dapat dipakai)
            };
            img.onerror = function () { show(hostError, 'Gambar tidak dapat dibaca.'); closeModal(); };  // File rusak
            img.src = url;  // Mulai memuat
        }

        input.addEventListener('change', function () { if (input.files && input.files[0]) { openWith(input.files[0]); } });  // File dipilih

        var drag = null;                                            // Keadaan geser (mouse atau sentuhan)
        viewport.addEventListener('pointerdown', function (e) {     // Mulai menggeser
            drag = { px: e.clientX, py: e.clientY, ox: x, oy: y };  // Catat titik awal
            viewport.setPointerCapture(e.pointerId);                // Tetap menerima gerakan di luar area
        });
        viewport.addEventListener('pointermove', function (e) {  // Sedang menggeser
            if (!drag) { return; }                               // Tidak sedang menggeser
            x = drag.ox + (e.clientX - drag.px);                 // Hitung posisi x baru
            y = drag.oy + (e.clientY - drag.py);                 // Hitung posisi y baru
            render();                                            // Gambar ulang
        });
        function endDrag() { drag = null; }                                                          // Selesai menggeser
        viewport.addEventListener('pointerup', endDrag);                                             // Lepas tombol/jari
        viewport.addEventListener('pointercancel', endDrag);                                         // Gerakan dibatalkan
        viewport.addEventListener('wheel', function (e) { e.preventDefault(); setZoom(zoom - e.deltaY * 0.002); }, { passive: false });  // Zoom dengan roda mouse
        zoomInput.addEventListener('input', function () { setZoom(parseFloat(zoomInput.value)); });  // Zoom dengan slider
        viewport.addEventListener('keydown', function (e) {                                          // Kontrol keyboard
            var step = 10;                                                                           // Jarak geser per tekan
            if (e.key === 'ArrowLeft') { x += step; } else if (e.key === 'ArrowRight') { x -= step; }  // Geser horizontal
            else if (e.key === 'ArrowUp') { y += step; } else if (e.key === 'ArrowDown') { y -= step; }  // Geser vertikal
            else if (e.key === '+' || e.key === '=') { setZoom(zoom + 0.1); return; }                // Perbesar
            else if (e.key === '-') { setZoom(zoom - 0.1); return; }                                 // Perkecil
            else { return; }                                                                         // Tombol lain diabaikan
            e.preventDefault();                                                                      // Cegah scroll halaman
            render();                                                                                // Gambar ulang
        });

        cancelButton.addEventListener('click', closeModal);                                           // Batal menutup dialog
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) { closeModal(); } });  // ESC menutup
        modal.addEventListener('click', function (e) { if (e.target === modal) { closeModal(); } });  // Klik latar menutup

        saveButton.addEventListener('click', function () {                                    // Simpan Foto: unggah hasil crop
            var canvas = document.createElement('canvas');                                    // Kanvas hasil akhir
            canvas.width = OUT; canvas.height = OUT;                                          // Ukuran hasil 512 x 512
            drawTo(canvas, OUT);                                                              // Gambar bagian yang dipilih
            saveButton.disabled = true;                                                       // Cegah klik ganda
            saveButton.textContent = 'Menyimpan...';                                          // Umpan balik
            canvas.toBlob(function (blob) {                                                   // Ubah menjadi berkas JPEG
                if (!blob) { show(modalError, 'Gagal memproses gambar.'); saveButton.disabled = false; saveButton.textContent = 'Simpan Foto'; return; }  // Gagal
                var data = new FormData();                                                    // Data kiriman
                data.append('_token', host.getAttribute('data-csrf'));                        // Token CSRF Laravel
                data.append('photo', blob, 'avatar.jpg');                                     // Foto hasil crop
                fetch(host.getAttribute('data-endpoint'), { method: 'POST', body: data, credentials: 'same-origin' })  // Kirim ke server
                    .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Respons server tidak valid.' }; }); })  // Baca JSON
                    .then(function (res) {                                                    // Hasil dari server
                        if (res.ok) { window.location.reload(); return; }                     // Berhasil: muat ulang agar foto baru tampil
                        show(modalError, res.message || 'Foto gagal disimpan.');              // Tampilkan alasan
                        saveButton.disabled = false; saveButton.textContent = 'Simpan Foto';  // Aktifkan lagi
                    })
                    .catch(function () { show(modalError, 'Koneksi gagal. Coba lagi.'); saveButton.disabled = false; saveButton.textContent = 'Simpan Foto'; });  // Jaringan gagal
            }, 'image/jpeg', 0.92);  // Kualitas JPEG
        });
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }  // Jalankan saat siap
})(typeof window !== 'undefined' ? window : globalThis);  // Eksekusi
