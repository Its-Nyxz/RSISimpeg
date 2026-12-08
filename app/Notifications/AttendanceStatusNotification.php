<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AttendanceStatusNotification extends Notification
{
    use Queueable;

    protected $message;
    protected $url;
    protected $type;
    protected $jadwalId;
    protected $tanggal;
    protected $namaShift;
    protected $namaKaryawan;
    protected $sendEmail;

    public function __construct(
        $message,
        $url,
        $type,
        $jadwalId,
        $tanggal,
        $namaShift,
        $namaKaryawan,
        $sendEmail = false
    ) {
        $this->message = $message;
        $this->url = $url;
        $this->type = $type;
        $this->jadwalId = $jadwalId;
        $this->tanggal = $tanggal;
        $this->namaShift = $namaShift;
        $this->namaKaryawan = $namaKaryawan;
        $this->sendEmail = $sendEmail;
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($this->sendEmail && !empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = match ($this->type) {
            'attendance_after_5_minutes' =>
                'Pemberitahuan Absensi Setelah Jam Masuk',

            'attendance_missing_5_minutes' =>
                'Pemberitahuan Belum Melakukan Absensi',

            'attendance_late' =>
                'Pemberitahuan Keterlambatan Absensi',

            'attendance_missing_30_minutes' =>
                'Pemberitahuan Belum Absen Setelah Toleransi 30 Menit',

            default => 'Pemberitahuan Absensi',
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Halo ' . $notifiable->name)
            ->line($this->message)
            ->action('Buka RSISimpeg', url($this->url))
            ->line('Silakan periksa kembali status absensi Anda.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'url' => $this->url,
            'type' => $this->type,
            'jadwal_id' => $this->jadwalId,
            'tanggal' => $this->tanggal,
            'nama_shift' => $this->namaShift,
            'nama_karyawan' => $this->namaKaryawan,
        ];
    }
}
