<?php

namespace App;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailOtpNotification extends Notification
{
    /**
     * Buat notifikasi kode OTP untuk proses verifikasi email.
     */
    public function __construct(
        public readonly string $code,
        public readonly int $expiresInMinutes,
    ) {}

    /**
     * Kanal pengiriman notifikasi.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Bangun isi email kode OTP.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP '.config('app.name'))
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Gunakan kode OTP berikut untuk melanjutkan verifikasi akun Anda.')
            ->line('**'.$this->code.'**')
            ->line('Kode ini hanya berlaku selama '.$this->expiresInMinutes.' menit.')
            ->line('Jangan bagikan kode ini kepada siapa pun.');
    }
}
