<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExpiredCertificateNotification extends Notification
{
    use Queueable;

    protected $sourceFile;
    protected $reminderDays;

    public function __construct($sourceFile, $reminderDays)
    {
        $this->sourceFile = $sourceFile;
        $this->reminderDays = $reminderDays;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $namaFile = $this->sourceFile->jenisFile->name
            ?? $this->sourceFile->name
            ?? 'Sertifikat';

        return [
            'message' => "Sertifikat <strong>{$namaFile}</strong> akan kedaluwarsa pada "
                . date('d-m-Y', strtotime($this->sourceFile->selesai))
                . ". Segera lakukan perpanjangan.",
            'url' => url('/'),
            'type' => 'expired_certificate',
            'source_file_id' => $this->sourceFile->id,
            'expiry_date' => $this->sourceFile->selesai,
            'reminder_days' => $this->reminderDays,
        ];
    }
}
