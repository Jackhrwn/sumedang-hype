<?php
// Fungsi file: Kernel konsol Artisan untuk mendaftarkan jadwal tugas otomatis dan perintah CLI aplikasi.

namespace App\Console;  // Menentukan namespace kelas konsol

use Illuminate\Console\Scheduling\Schedule;                 // Mengimpor penjadwal tugas Laravel
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;  // Mengimpor kernel konsol dasar Laravel

class Kernel extends ConsoleKernel  // Mendefinisikan Kernel konsol aplikasi
{
    protected function schedule(Schedule $schedule): void  // Mendefinisikan jadwal eksekusi perintah otomatis (cron)
    {
        // $schedule->command('inspire')->hourly(); // Contoh penjadwalan perintah tiap jam
    }

    protected function commands(): void  // Mendaftarkan seluruh perintah Artisan kustom aplikasi
    {
        $this->load(__DIR__.'/Commands');  // Memuat kelas perintah dari folder app/Console/Commands

        require base_path('routes/console.php');  // Memuat rute perintah konsol berbasis closure
    }
}
