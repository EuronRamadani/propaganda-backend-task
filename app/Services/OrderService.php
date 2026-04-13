<?php

namespace App\Services;

use App\Jobs\ProcessOrderJob;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderCreatedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function placeOrder(User $user, int $productId, int $quantity): Order
    {
        $order = DB::transaction(function () use ($user, $productId, $quantity): Order {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => ['Only active products can be ordered.'],
                ]);
            }

            if ($product->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested quantity exceeds the available stock.'],
                ]);
            }

            $unitPrice = (float) $product->price;

            $order = $user->orders()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => number_format($unitPrice, 2, '.', ''),
                'total_price' => number_format($unitPrice * $quantity, 2, '.', ''),
                'status' => Order::STATUS_PENDING,
            ]);

            $product->decrement('stock', $quantity);

            ProcessOrderJob::dispatch($order->id)->afterCommit();

            DB::afterCommit(function () use ($user, $order): void {
                $user->notify(new OrderCreatedNotification($order->load('product')));
            });

            return $order;
        });

        return $order->fresh(['product']);
    }
}
