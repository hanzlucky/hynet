<?php

namespace App\Notifications;

use App\Models\Service;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceExpiring extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Service $service, public int $days) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Layanan {$this->service->product->name} berakhir dalam {$this->days} hari")
            ->greeting('Halo '.$notifiable->name.',')
            ->line("Masa aktif layanan Anda berakhir pada {$this->service->expires_at->translatedFormat('d F Y H:i')} WIB.")
            ->line('Perpanjang sekarang agar layanan tidak terputus.')
            ->action('Perpanjang layanan', route('services.show', $this->service));
    }

    public function toArray(object $notifiable): array
    {
        return ['service_id' => $this->service->id, 'days' => $this->days, 'message' => "{$this->service->product->name} berakhir dalam {$this->days} hari"];
    }
}
