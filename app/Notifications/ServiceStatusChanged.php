<?php

namespace App\Notifications;

use App\Models\Service;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Service $service) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->service;
        $msg = match ($s->status) {
            'active' => 'Layanan Anda sudah aktif. Detail konfigurasi tersedia di dashboard.',
            'suspended' => 'Layanan Anda ditangguhkan karena masa aktif habis. Perpanjang untuk mengaktifkan kembali.',
            'terminated' => 'Layanan Anda telah dihentikan dan konfigurasinya dihapus.',
            default => 'Status layanan Anda berubah menjadi: '.$s->statusLabel().'.',
        };

        return (new MailMessage)
            ->subject($s->product->name.': '.$s->statusLabel())
            ->greeting('Halo '.$notifiable->name.',')
            ->line($msg)
            ->action('Lihat layanan', route('services.show', $s));
    }
}
