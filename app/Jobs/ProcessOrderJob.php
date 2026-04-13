<?php

namespace App\Jobs;

use App\Models\Order;
use App\Notifications\OrderCompletedNotification;
use App\Notifications\OrderFailedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public readonly int $orderId) {}

    public function handle(): void
    {
        $order = Order::query()->with(['user', 'product'])->find($this->orderId);

        if (! $order || $order->status !== Order::STATUS_PENDING) {
            return;
        }

        $order->update([
            'status' => Order::STATUS_PROCESSING,
            'processing_started_at' => now(),
            'failed_at' => null,
            'failure_reason' => null,
        ]);

        sleep((int) config('orders.processing_delay_seconds', 12));

        $order->refresh();

        if ($order->status !== Order::STATUS_PROCESSING) {
            return;
        }

        $order->update([
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $order->loadMissing(['user', 'product']);
        $order->user->notify(new OrderCompletedNotification($order));
    }

    public function failed(Throwable $exception): void
    {
        $order = Order::query()->with(['user', 'product'])->find($this->orderId);

        if (! $order || in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_FAILED], true)) {
            return;
        }

        $order->update([
            'status' => Order::STATUS_FAILED,
            'failed_at' => now(),
            'failure_reason' => $exception->getMessage(),
        ]);

        $order->user?->notify(new OrderFailedNotification($order));
    }
}
