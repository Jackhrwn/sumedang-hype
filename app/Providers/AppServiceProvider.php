<?php
// Fungsi file: Service provider utama aplikasi untuk bootstrap layanan global dan konfigurasi SSL sertifikat CA pada mailer SMTP.

namespace App\Providers;  // Menentukan namespace provider aplikasi

use Illuminate\Mail\Mailer;                                       // Mengimpor kelas Mailer Laravel
use Illuminate\Support\ServiceProvider;                           // Mengimpor kelas dasar ServiceProvider
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;       // Mengimpor transport SMTP Symfony Mailer
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;  // Mengimpor stream socket SMTP untuk opsi SSL

class AppServiceProvider extends ServiceProvider  // Mendefinisikan AppServiceProvider
{
    public function register(): void  // Mendaftarkan binding service ke container sebelum aplikasi boot
    {
        //
    }

    public function boot(): void  // Menjalankan konfigurasi saat seluruh provider aplikasi telah siap
    {
        // Gunakan curl.cainfo / bundle CA Laragon saat openssl.cafile di php.ini kosong (Windows)
        $this->app->afterResolving('mailer', function (Mailer $mailer): void {  // Menyuntikkan opsi SSL tepat setelah mailer selesai di-resolve
            if (!empty(ini_get('openssl.cafile'))) {                            // Jika openssl.cafile sudah terisi di php.ini, tidak perlu override
                return;                                                         // Keluar dari callback
            }

            $caFile = ini_get('curl.cainfo') ?: 'C:/laragon/etc/ssl/cacert.pem';  // Mengambil path sertifikat CA dari curl.cainfo atau Laragon
            if (!is_file($caFile)) {                                              // Jika file sertifikat CA tidak ditemukan di disk
                return;                                                           // Keluar agar tidak menimbulkan error path
            }

            $transport = $mailer->getSymfonyTransport();  // Mengambil transport aktif dari mailer
            if ($transport instanceof EsmtpTransport) {   // Memastikan transport bertipe SMTP
                $stream = $transport->getStream();        // Mengambil objek SocketStream milik transport
                if ($stream instanceof SocketStream) {    // Memastikan stream mendukung pengaturan opsi SSL
                    $stream->setStreamOptions([           // Menetapkan opsi verifikasi sertifikat peer TLS
                        'ssl' => [                        // Blok konfigurasi SSL stream PHP
                            'cafile' => $caFile,          // Lokasi file sertifikat CA tepercaya
                            'verify_peer' => true,        // Tetap memverifikasi keaslian sertifikat server SMTP
                            'verify_peer_name' => true,   // Memastikan nama host sertifikat cocok
                        ],
                    ]);
                }
            }
        });
    }
}
