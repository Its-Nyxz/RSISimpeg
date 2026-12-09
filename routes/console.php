
<?php

// use Illuminate\Foundation\Inspiring;
// use Illuminate\Support\Facades\Artisan;

use Illuminate\Support\Facades\Schedule;

// Artisan::command('inspire', function () {
//     $this->comment(Inspiring::quote());
// })->purpose('Display an inspiring quote')->hourly();

// Pengingat masa berlaku sertifikat
Schedule::command('certificates:check-expiry')
    ->daily()
    ->timezone('Asia/Jakarta')
    ->name('pengingat-masa-berlaku-sertifikat')
    ->withoutOverlapping();

// Notifikasi keterlambatan dan belum melakukan absensi
Schedule::command('attendance:check-notifications')
    ->everyFiveMinutes()
    ->timezone('Asia/Jakarta')
    ->name('pengingat-absensi-terlambat')
    ->withoutOverlapping();
