<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Notifications\OrderFailedNotification;
use Illuminate\Console\Command;

class FailStaleOrders extends Command
{
    protected $signature = 'orders:fail-stale';

    protected $description = 'Mark processing orders older than one hour as failed.';

    public function handle(): int
    {
        $orders = Order::query()
            ->with(['user', 'product'])
            ->where('status', Order::STATUS_PROCESSING)
            ->whereNotNull('processing_started_at')
            ->where('processing_started_at', '<=', now()->subHour())
            ->get();

        $orders->each(function (Order $order): void {
            $order->update([
                'status' => Order::STATUS_FAILED,
                'failed_at' => now(),
                'failure_reason' => 'Processing timeout exceeded one hour',
            ]);

            $order->user->notify(new OrderFailedNotification($order));
        });

        $this->info("Marked {$orders->count()} stale order(s) as failed.");

        return self::SUCCESS;
    }
}
