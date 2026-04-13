<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderFailedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order #{$this->order->id} failed")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your order #{$this->order->id} could not be completed.")
            ->line("Reason: {$this->order->failure_reason}")
            ->line('Please place a new order or contact support if the issue persists.');
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload('failed');
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->payload('failed');
    }

    private function payload(string $event): array
    {
        return [
            'event' => $event,
            'order_id' => $this->order->id,
            'status' => $this->order->status,
            'failure_reason' => $this->order->failure_reason,
            'message' => "Order #{$this->order->id} has failed.",
        ];
    }
}
