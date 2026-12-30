<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReviewReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $reviewId,
        public string $orderId,
        public string $orderNumber,
        public string $customerName,
        public string $productName,
        public int $rating,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'review_received',
            'review_id' => $this->reviewId,
            'order_id' => $this->orderId,
            'order_number' => $this->orderNumber,
            'customer_name' => $this->customerName,
            'product_name' => $this->productName,
            'rating' => $this->rating,
            'message' => $this->customerName.' memberikan ulasan baru untuk '.$this->productName,
            'url' => '/admin/reviews',
        ];
    }
}
