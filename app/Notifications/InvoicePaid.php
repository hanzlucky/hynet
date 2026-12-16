<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoicePaid extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pembayaran diterima: '.$this->invoice->number)
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Pembayaran invoice '.$this->invoice->number.' sebesar Rp'.number_format($this->invoice->total, 0, ',', '.').' sudah kami terima.')
            ->line('Layanan Anda sedang kami aktifkan. Status terbaru bisa dilihat di dashboard.')
            ->action('Buka dashboard', route('dashboard'));
    }
}
