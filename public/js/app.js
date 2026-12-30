// Fungsi file: Skrip antarmuka umum (toggle password, notifikasi toast, loading form, berbagi, filter kategori Home, dan kalender).
// Ditulis tanpa dependensi agar tetap berjalan di semua halaman PHP yang memuat header.
(function () {     // Dibungkus fungsi agar variabel tidak bocor ke global
    'use strict';  // Mode ketat mencegah kesalahan umum

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;  // Deteksi preferensi pengguna untuk mengurangi animasi

    // Menampilkan notifikasi ringan di sudut layar tanpa memuat ulang halaman.
    function showToast(message, type) {                      // Fungsi menampilkan notifikasi toast
        var stack = document.querySelector('.toast-stack');  // Wadah tumpukan toast yang sudah ada
        if (!stack) {                                        // Buat wadah toast jika belum tersedia
            stack = document.createElement('div');           // Buat elemen wadah baru
            stack.className = 'toast-stack';                 // Terapkan kelas gaya wadah toast
            stack.setAttribute('aria-live', 'polite');       // Umumkan perubahan secara sopan ke pembaca layar
            stack.setAttribute('aria-atomic', 'true');       // Bacakan seluruh isi toast saat berubah
            document.body.appendChild(stack);                // Pasang wadah toast ke halaman
        }

        var toast = document.createElement('div');                        // Buat elemen toast baru
        toast.className = 'toast ' + (type === 'err' ? 'err' : '');       // Tentukan kelas gaya sesuai jenis toast
        toast.setAttribute('role', type === 'err' ? 'alert' : 'status');  // Peran aksesibilitas sesuai jenis pesan
        toast.textContent = message;                                      // Isi teks pesan toast
        stack.appendChild(toast);                                         // Tampilkan toast di dalam wadah

        window.setTimeout(function () {                   // Jadwalkan penyembunyian toast setelah 3,2 detik
            toast.classList.add('is-hidden');             // Mulai animasi sembunyi
            window.setTimeout(function () {               // Tunggu animasi selesai sebelum dihapus
                if (toast.parentNode) {                   // Pastikan toast masih terpasang
                    toast.parentNode.removeChild(toast);  // Hapus elemen toast dari halaman
                }
            }, 220);  // Durasi animasi keluar (ms)
        }, 3200);     // Lama toast tampil (ms)
    }

    // Menyalin teks ke clipboard dengan fallback untuk browser lama.
    function copyText(text) {                                 // Fungsi menyalin teks ke clipboard
        if (navigator.clipboard && window.isSecureContext) {  // Gunakan Clipboard API bila tersedia di konteks aman
            return navigator.clipboard.writeText(text);       // Salin teks secara asinkron
        }

        return new Promise(function (resolve, reject) {                 // Fallback: buat textarea sementara dan salin manual
            var area = document.createElement('textarea');              // Buat elemen textarea
            area.value = text;                                          // Isi textarea dengan teks yang akan disalin
            area.setAttribute('readonly', '');                          // Jadikan hanya-baca agar keyboard layar tidak muncul
            area.style.position = 'fixed';                              // Posisikan tetap agar tidak menggeser halaman
            area.style.top = '-1000px';                                 // Sembunyikan textarea di luar layar
            document.body.appendChild(area);                            // Pasang textarea sementara ke halaman
            area.select();                                              // Pilih seluruh isi textarea
            try {                                                       // Coba jalankan perintah salin
                var copied = document.execCommand('copy');              // Salin teks dengan perintah lama
                document.body.removeChild(area);                        // Hapus textarea sementara
                copied ? resolve() : reject(new Error('copy failed'));  // Selesaikan janji sesuai hasil salin
            } catch (error) {                                           // Tangani bila perintah salin gagal
                document.body.removeChild(area);                        // Pastikan textarea tetap dihapus
                reject(error);                                          // Teruskan error ke pemanggil
            }
        });
    }

    // Menyimpan tombol submit terakhir untuk browser yang belum mendukung event.submitter.
    var lastSubmitter = null;  // Simpan tombol submit terakhir

    document.addEventListener('click', function (event) {                           // Satu pendengar klik untuk berbagai aksi antarmuka
        var submitButton = event.target.closest('button, input[type="submit"]');    // Cari tombol yang diklik
        if (submitButton && submitButton.form && submitButton.type === 'submit') {  // Jika itu tombol submit pada sebuah form
            lastSubmitter = submitButton;                                           // Catat sebagai submitter terakhir
        }

        // Tampil/sembunyi password. Hanya satu tombol kustom yang dipakai; ikon bawaan browser disembunyikan lewat CSS.
        var toggle = event.target.closest('[data-toggle-password]');                                      // Cari tombol tampil/sembunyi password
        if (toggle) {                                                                                     // Jika tombol toggle password diklik
            var input = document.getElementById(toggle.getAttribute('data-toggle-password'));             // Ambil input password yang dituju
            if (input) {                                                                                  // Jika input ditemukan
                var show = input.type === 'password';                                                     // Cek apakah password sedang tersembunyi
                input.type = show ? 'text' : 'password';                                                  // Ubah tipe input untuk menampilkan/menyembunyikan
                toggle.setAttribute('aria-pressed', show ? 'true' : 'false');                             // Perbarui status tombol untuk pembaca layar
                toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');  // Perbarui label aksesibilitas tombol
                var icon = toggle.querySelector('i');                                                     // Ambil ikon di dalam tombol
                if (icon) {                                                                               // Jika ikon tersedia
                    icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';                              // Ganti ikon mata sesuai status
                }
                input.focus();  // Kembalikan fokus ke input password
            }
            return;  // Selesai menangani klik tombol toggle
        }

        // Tutup notifikasi flash tanpa mengubah data.
        var close = event.target.closest('[data-dismiss]');  // Cari tombol tutup notifikasi
        if (close) {                                         // Jika tombol tutup notifikasi diklik
            var box = close.closest('.flash');               // Ambil kotak notifikasi terdekat
            if (box) {                                       // Jika kotak notifikasi ditemukan
                box.classList.add('is-hidden');              // Sembunyikan notifikasi
            }
            return;  // Selesai menangani klik tombol tutup
        }

        // Bagikan tautan halaman detail event.
        var share = event.target.closest('[data-share]');                               // Cari tombol bagikan
        if (share) {                                                                    // Jika tombol bagikan diklik
            var shareUrl = window.location.href;                                        // URL halaman yang sedang dibuka
            var shareTitle = share.getAttribute('data-share-title') || document.title;  // Judul berbagi dari atribut atau judul halaman

            if (navigator.share) {                                                              // Gunakan Web Share API bila didukung
                navigator.share({ title: shareTitle, url: shareUrl }).catch(function (error) {  // Buka dialog berbagi bawaan perangkat
                    if (error && error.name !== 'AbortError') {                                 // Abaikan bila pengguna membatalkan dialog
                        showToast('Gagal membagikan tautan.', 'err');                           // Tampilkan pesan gagal berbagi
                    }
                });
            } else {                                                                         // Jika Web Share API tidak tersedia
                copyText(shareUrl).then(function () {                                        // Salin URL ke clipboard sebagai gantinya
                    showToast('Tautan disalin ke clipboard.');                               // Tampilkan pesan berhasil menyalin
                }).catch(function () {                                                       // Tangani kegagalan menyalin
                    showToast('Gagal menyalin tautan. Salin URL dari address bar.', 'err');  // Tampilkan pesan gagal menyalin
                });
            }
        }
    });

    // Tampilkan indikator loading saat form dikirim. Tombol dengan name/value tetap dikirim
    // lewat input hidden agar aksi admin (mis. act=approve) tidak hilang saat tombol dinonaktifkan.
    document.addEventListener('submit', function (event) {                                                                    // Pendengar submit untuk indikator loading form
        var form = event.target;                                                                                              // Form yang sedang dikirim
        if (!form || form.tagName !== 'FORM' || event.defaultPrevented || form.getAttribute('data-no-loading') === 'true') {  // Lewati bila bukan form atau sudah dicegah/dikecualikan
            return;                                                                                                           // Tidak perlu menampilkan indikator loading
        }

        var submitter = event.submitter || lastSubmitter;                                                                                                    // Tentukan tombol submit yang dipakai
        if (!submitter || submitter.form !== form || submitter.disabled) {                                                                                   // Cari tombol submit pengganti bila perlu
            submitter = form.querySelector('button[type="submit"]:not(:disabled), button:not([type]):not(:disabled), input[type="submit"]:not(:disabled)');  // Ambil tombol submit aktif pertama di form
        }
        if (!submitter || (submitter.tagName === 'BUTTON' && submitter.type !== 'submit')) {  // Batalkan bila tombol bukan tombol submit
            return;                                                                           // Tidak ada tombol submit yang bisa ditandai
        }

        var hidden = null;                                    // Penampung input tersembunyi pengganti name/value tombol
        if (submitter.name) {                                 // Bila tombol memiliki name (misal aksi admin)
            hidden = document.createElement('input');         // Buat input tersembunyi
            hidden.type = 'hidden';                           // Jenis input tersembunyi
            hidden.name = submitter.name;                     // Salin atribut name tombol
            hidden.value = submitter.value;                   // Salin atribut value tombol
            hidden.setAttribute('data-loading-submit', '1');  // Tandai input buatan skrip
            form.appendChild(hidden);                         // Sisipkan ke form agar nilainya tetap terkirim
        }

        form.setAttribute('aria-busy', 'true');       // Tandai form sedang diproses
        submitter.classList.add('is-loading');        // Tampilkan spinner pada tombol
        submitter.setAttribute('aria-busy', 'true');  // Umumkan status sibuk ke pembaca layar
        submitter.disabled = true;                    // Cegah klik ganda

        // Fallback: bila navigasi tidak terjadi (mis. unduhan), pulihkan tombol setelah 15 detik.
        window.setTimeout(function () {                // Pulihkan tombol setelah 15 detik bila navigasi tidak terjadi
            if (!document.body.contains(submitter)) {  // Lewati bila halaman sudah berganti
                return;                                // Tombol sudah tidak ada di halaman
            }
            submitter.disabled = false;                 // Aktifkan kembali tombol
            submitter.classList.remove('is-loading');   // Hapus indikator loading
            submitter.removeAttribute('aria-busy');     // Hapus status sibuk tombol
            form.removeAttribute('aria-busy');          // Hapus status sibuk form
            if (hidden && hidden.parentNode) {          // Bila input tersembunyi masih terpasang
                hidden.parentNode.removeChild(hidden);  // Hapus input tersembunyi
            }
        }, 15000);  // Batas waktu fallback (ms)
    });

    // Kategori Home: ambil daftar event lewat fetch tanpa meninggalkan halaman.
    // Tanpa JavaScript, tautan kategori tetap membuka halaman event dengan filter yang sama.
    function initCategoryPicker() {                                     // Fungsi inisialisasi pemilih kategori di beranda
        var picker = document.querySelector('[data-category-picker]');  // Kontainer pemilih kategori
        var results = document.getElementById('category-results');      // Kontainer hasil event kategori
        if (!picker || !results || !window.fetch) {                     // Hentikan bila elemen tidak ada atau fetch tidak didukung
            return;                                                     // Fitur tidak dijalankan
        }

        var endpoint = picker.getAttribute('data-endpoint') || '';                           // URL endpoint pengambilan event
        var eventsUrl = results.getAttribute('data-events-url') || '';                       // URL halaman daftar event
        var title = results.querySelector('[data-category-title]');                          // Elemen judul kategori terpilih
        var body = results.querySelector('[data-category-body]');                            // Elemen isi daftar event
        var allLink = results.querySelector('[data-category-all]');                          // Elemen tautan lihat semua
        var hint = document.querySelector('[data-category-hint]');                           // Teks petunjuk pemilih kategori
        var links = Array.prototype.slice.call(picker.querySelectorAll('[data-category]'));  // Kumpulkan semua tautan kategori
        var controller = null;                                                               // AbortController permintaan yang sedang berjalan
        var requestNumber = 0;                                                               // Penghitung urutan permintaan

        if (!endpoint || !title || !body) {  // Hentikan bila atribut penting tidak tersedia
            return;                          // Fitur tidak dijalankan
        }

        function setActive(link) {                              // Fungsi menandai tautan kategori yang aktif
            links.forEach(function (item) {                     // Iterasi semua tautan kategori
                var active = item === link;                     // Cek apakah tautan ini yang dipilih
                item.classList.toggle('is-active', active);     // Terapkan kelas aktif sesuai status
                if (active) {                                   // Bila tautan ini yang aktif
                    item.setAttribute('aria-current', 'true');  // Tandai sebagai halaman aktif bagi pembaca layar
                } else {                                        // Bila bukan tautan aktif
                    item.removeAttribute('aria-current');       // Hapus penanda halaman aktif
                }
            });
        }

        function updateAllLink(slug) {     // Fungsi memperbarui tautan lihat semua
            if (!allLink || !eventsUrl) {  // Lewati bila elemen tautan tidak tersedia
                return;                    // Tidak ada tautan untuk diperbarui
            }
            allLink.href = slug ? eventsUrl + '?cat=' + encodeURIComponent(slug) : eventsUrl;  // Arahkan tautan ke kategori terkait atau semua event
        }

        function loadCategory(link) {                                       // Fungsi memuat event kategori terpilih via AJAX
            var slug = link.getAttribute('data-category') || '';            // Slug kategori yang dipilih
            var name = link.getAttribute('data-category-name') || 'Semua';  // Nama kategori untuk judul hasil

            setActive(link);         // Tandai tautan kategori sebagai aktif
            if (hint) {              // Sembunyikan petunjuk awal bila ada
                hint.hidden = true;  // Petunjuk tidak diperlukan lagi
            }
            results.hidden = false;                                                                                                                        // Tampilkan kontainer hasil
            results.setAttribute('aria-busy', 'true');                                                                                                     // Tandai hasil sedang dimuat
            title.textContent = slug ? 'Event kategori ' + name : 'Semua event';                                                                           // Perbarui judul bagian hasil
            updateAllLink(slug);                                                                                                                           // Perbarui tautan lihat semua
            body.innerHTML = '<div class="cat-loading" role="status"><span class="spinner" aria-hidden="true"></span><span>Memuat event...</span></div>';  // Tampilkan indikator loading di area hasil

            if (controller) {        // Batalkan permintaan sebelumnya bila masih berjalan
                controller.abort();  // Hentikan fetch lama
            }
            controller = typeof AbortController !== 'undefined' ? new AbortController() : null;  // Siapkan AbortController bila didukung browser
            var current = ++requestNumber;                                                       // Nomor unik permintaan ini

            fetch(endpoint + '?cat=' + encodeURIComponent(slug), {  // Ambil HTML event kategori dari server
                credentials: 'same-origin',                         // Sertakan cookie sesi untuk permintaan satu origin
                headers: { 'X-Requested-With': 'XMLHttpRequest' },  // Tandai sebagai permintaan AJAX
                signal: controller ? controller.signal : undefined  // Pasang sinyal pembatalan bila tersedia
            }).then(function (response) {                           // Proses respons server
                if (!response.ok) {                                 // Lempar error bila status HTTP gagal
                    throw new Error('HTTP ' + response.status);     // Sertakan kode status pada pesan error
                }
                return response.text();           // Baca isi respons sebagai HTML
            }).then(function (html) {             // Tampilkan HTML yang berhasil dimuat
                if (current !== requestNumber) {  // Abaikan respons dari permintaan yang sudah usang
                    return;                       // Ada permintaan yang lebih baru
                }
                body.innerHTML = html;                       // Sisipkan daftar event ke kontainer
                results.removeAttribute('aria-busy');        // Hapus status sibuk hasil
            }).catch(function (error) {                      // Tangani kegagalan permintaan
                if (error && error.name === 'AbortError') {  // Abaikan pembatalan yang disengaja
                    return;                                  // Tidak perlu menampilkan error
                }
                if (current !== requestNumber) {  // Abaikan error dari permintaan usang
                    return;                       // Ada permintaan yang lebih baru
                }
                results.removeAttribute('aria-busy');                                                                                                                  // Hapus status sibuk hasil
                body.innerHTML = '<div class="panel form cat-empty"><b>Gagal memuat event.</b><p>Periksa koneksi lalu coba lagi, atau buka halaman event.</p></div>';  // Tampilkan pesan gagal memuat
                showToast('Gagal memuat event kategori.', 'err');                                                                                                      // Beri tahu pengguna lewat toast error
            });
        }

        links.forEach(function (link) {                                                                                                  // Pasang penanganan klik pada setiap tautan kategori
            link.addEventListener('click', function (event) {                                                                            // Saat tautan kategori diklik
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {  // Biarkan perilaku bawaan untuk klik tengah atau kombinasi tombol
                    return;                                                                                                              // Buka halaman seperti biasa
                }
                event.preventDefault();  // Cegah pindah halaman penuh
                loadCategory(link);      // Muat event kategori lewat AJAX
            });
        });
    }

    // Kalender: beri umpan balik sebelum berpindah bulan, lalu navigasi seperti biasa.
    function initCalendar() {                                      // Fungsi inisialisasi navigasi kalender
        var calendar = document.querySelector('[data-calendar]');  // Kontainer kalender
        if (!calendar) {                                           // Hanya berjalan di halaman kalender
            return;                                                // Bukan halaman kalender
        }

        var loading = calendar.querySelector('[data-calendar-loading]');  // Indikator loading kalender
        var navLinks = document.querySelectorAll('[data-calendar-nav]');  // Semua tautan navigasi bulan/tanggal

        Array.prototype.forEach.call(navLinks, function (link) {                                                                         // Pasang penanganan pada tiap tautan navigasi
            link.addEventListener('click', function (event) {                                                                            // Saat tautan navigasi kalender diklik
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {  // Biarkan perilaku bawaan untuk klik tengah atau kombinasi tombol
                    return;                                                                                                              // Buka halaman seperti biasa
                }
                event.preventDefault();                       // Cegah navigasi langsung
                if (link.classList.contains('is-loading')) {  // Abaikan klik berulang saat sedang memuat
                    return;                                   // Navigasi sedang diproses
                }

                link.classList.add('is-loading');        // Tandai tautan sedang memuat
                link.setAttribute('aria-busy', 'true');  // Umumkan status sibuk ke pembaca layar
                calendar.classList.add('is-leaving');    // Terapkan animasi keluar kalender
                if (loading) {                           // Tampilkan indikator loading bila ada
                    loading.hidden = false;              // Tampilkan elemen loading
                }

                // Tunggu animasi singkat; pengguna dengan reduced-motion langsung dipindahkan.
                window.setTimeout(function () {         // Beri jeda singkat sebelum berpindah halaman
                    window.location.assign(link.href);  // Buka halaman kalender tujuan
                }, reduceMotion ? 0 : 180);             // Tanpa jeda bila pengguna memilih reduced motion
            });
        });
    }

    function init() {          // Fungsi inisialisasi seluruh fitur saat halaman siap
        initCategoryPicker();  // Aktifkan pemilih kategori beranda
        initCalendar();        // Aktifkan navigasi kalender
    }

    if (document.readyState === 'loading') {                  // Tunggu DOM selesai dimuat bila masih memuat
        document.addEventListener('DOMContentLoaded', init);  // Jalankan inisialisasi setelah DOM siap
    } else {                                                  // DOM sudah siap
        init();                                               // Langsung jalankan inisialisasi
    }
})();  // Jalankan seluruh skrip
