<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ParentAccountActivationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $token,
        public readonly string $tutorName,
        public readonly int $expiresInHours = 48,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $activationUrl = route('account.activate.show', ['token' => $this->token]);

        return (new MailMessage)
            ->subject('Aktivasi Akun Wali Murid — SIBEL')
            ->greeting("Halo {$notifiable->name},")
            ->line("Tutor {$this->tutorName} telah mendaftarkan akun Wali Murid untuk Anda di SIBEL.")
            ->line('Silakan klik tombol di bawah ini untuk menetapkan kata sandi dan mengaktifkan akun Anda.')
            ->action('Aktivasi Akun Sekarang', $activationUrl)
            ->line("Tautan aktivasi ini berlaku selama {$this->expiresInHours} jam dan hanya dapat digunakan satu kali.")
            ->line('Jika Anda tidak merasa didaftarkan, abaikan email ini.');
    }
}
