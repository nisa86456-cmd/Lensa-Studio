<?php

namespace App;

use App\Models\LoginApprovalSession;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginApprovalNotification extends Notification
{
    /**
     * Buat notifikasi persetujuan login beserta tautan aksi.
     */
    public function __construct(
        public readonly LoginApprovalSession $session,
        public readonly string $token,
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
     * Bangun isi email beserta dua tombol aksi.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Konfirmasi Percobaan Login '.config('app.name'))
            ->view('emails.login-approval', [
                'userName' => $notifiable->name,
                'email' => $notifiable->email,
                'approveUrl' => route('login.approval.confirm-approve', ['token' => $this->token]),
                'rejectUrl' => route('login.approval.confirm-reject', ['token' => $this->token]),
                'attemptedAt' => $this->session->created_at,
                'ipAddress' => $this->session->ip_address,
                'userAgent' => $this->session->user_agent,
                'expiresInMinutes' => $this->expiresInMinutes,
            ]);
    }
}
