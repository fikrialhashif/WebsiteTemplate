<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewDeviceLogin extends Notification
{
    public function __construct(
        private readonly string $browser,
        private readonly string $os,
        private readonly ?string $ip,
        private readonly string $time,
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
        return (new MailMessage)
            ->subject(__('Peringatan keamanan: masuk dari perangkat baru'))
            ->greeting(__('Halo, :name', ['name' => $notifiable->name]))
            ->line(__('Akun Anda baru saja dipakai masuk dari perangkat yang belum pernah kami lihat.'))
            ->line(__('Perangkat: :browser di :os', ['browser' => $this->browser, 'os' => $this->os]))
            ->line(__('Alamat IP: :ip', ['ip' => $this->ip ?? '-']))
            ->line(__('Waktu: :time', ['time' => $this->time]))
            ->line(__('Jika ini Anda, abaikan email ini. Jika bukan, segera ganti kata sandi dan hubungi admin.'));
    }
}
