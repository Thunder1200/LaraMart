<?php

namespace App\Notifications;

use App\Models\Seller;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SellerApplicationDecidedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Seller $seller) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $approved = $this->seller->status === 'approved';

        if ($approved) {
            return (new MailMessage)
                ->subject("LaraMart — Satıcı Başvurunuz Onaylandı ({$this->seller->store_name})")
                ->greeting('Tebrikler!')
                ->line("\"{$this->seller->store_name}\" mağaza başvurunuz yönetici tarafından onaylandı.")
                ->line('Artık Satıcı Paneli üzerinden ürünlerinizi ekleyebilir, sipariş ve kargo süreçlerinizi yönetebilirsiniz.')
                ->action('Satıcı Paneline Git', route('seller.dashboard'))
                ->line('LaraMart ailesine hoş geldiniz.');
        }

        return (new MailMessage)
            ->subject("LaraMart — Satıcı Başvuru Sonucu ({$this->seller->store_name})")
            ->greeting('Merhaba,')
            ->line("\"{$this->seller->store_name}\" için yaptığınız satıcı başvurusu mevcut değerlendirme sonucunda reddedildi.")
            ->line('Bilgilerinizi güncelleyerek destek ekibimizle iletişime geçebilirsiniz.')
            ->action('Ana Sayfaya Dön', route('home'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $approved = $this->seller->status === 'approved';

        return [
            'title' => $approved ? 'Satıcı Başvurunuz Onaylandı' : 'Satıcı Başvurunuz Reddedildi',
            'message' => $approved
                ? "\"{$this->seller->store_name}\" mağazanız onaylandı. Satıcı paneliniz kullanıma açıldı."
                : "\"{$this->seller->store_name}\" mağaza başvurunuz reddedildi.",
            'seller_id' => $this->seller->id,
            'status' => $this->seller->status,
            'url' => $approved ? route('seller.dashboard', [], false) : route('home', [], false),
        ];
    }
}
