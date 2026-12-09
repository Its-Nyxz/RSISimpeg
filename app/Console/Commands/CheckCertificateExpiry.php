<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SourceFile;
use App\Notifications\ExpiredCertificateNotification;

class CheckCertificateExpiry extends Command
{
    protected $signature = 'certificates:check-expiry';

    protected $description = 'Memeriksa masa berlaku sertifikat';

    public function handle()
    {
        $daftarPeringatan = [
            ['jenis' => 'sip', 'hari' => 14],
            ['jenis' => 'str', 'hari' => 14],
            ['jenis' => 'pelatihan', 'hari' => 14],
        ];

        foreach ($daftarPeringatan as $peringatan) {
            $tanggal = now()->addDays($peringatan['hari'])->toDateString();

            $files = SourceFile::with(['user', 'jenisFile'])
                ->whereNotNull('user_id')
                ->whereNotNull('selesai')
                ->whereDate('selesai', $tanggal)
                ->whereHas('jenisFile', function ($query) use ($peringatan) {
                    $query->where('name', 'like', '%' . $peringatan['jenis'] . '%');
                })
                ->get();

            foreach ($files as $file) {
                $user = $file->user;

                if (!$user) {
                    continue;
                }

                $sudahAda = $user->notifications()
                    ->where('data->type', 'expired_certificate')
                    ->where('data->source_file_id', $file->id)
                    ->where('data->expiry_date', $file->selesai)
                    ->where('data->reminder_days', $peringatan['hari'])
                    ->exists();

                if (!$sudahAda) {
                    $user->notify(
                        new ExpiredCertificateNotification(
                            $file,
                            $peringatan['hari']
                        )
                    );
                }
            }
        }

        $this->info('Pemeriksaan sertifikat selesai.');

        return self::SUCCESS;
    }
}
