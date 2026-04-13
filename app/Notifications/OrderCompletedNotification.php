<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderCompletedNotification extends Notification implements ShouldQueue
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
            ->subject("Order #{$this->order->id} completed")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your order #{$this->order->id} has completed successfully.")
            ->line("Product: {$this->order->product->name}")
            ->line("Quantity: {$this->order->quantity}")
            ->line("Total: {$this->order->total_price}")
            ->line('Thank you for your order.');
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload('completed');
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->payload('completed');
    }

    private function payload(string $event): array
    {
        return [
            'event' => $event,
            'order_id' => $this->order->id,
            'status' => $this->order->status,
            'product_name' => $this->order->product->name,
            'quantity' => $this->order->quantity,
            'total_price' => $this->order->total_price,
            'message' => "Order #{$this->order->id} has been completed.",
        ];
    }
}
