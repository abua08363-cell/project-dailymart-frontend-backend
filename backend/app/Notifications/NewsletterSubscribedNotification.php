<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewsletterSubscribedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $customerName,
        public string $email,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'newsletter_subscribed',
            'customer_name' => $this->customerName,
            'email' => $this->email,
            'message' => $this->customerName.' berlangganan newsletter DailyMart.',
            'url' => '/admin/newsletter',
        ];
    }
}
