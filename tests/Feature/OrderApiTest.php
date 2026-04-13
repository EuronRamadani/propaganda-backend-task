<?php

namespace Tests\Feature;

use App\Jobs\ProcessOrderJob;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderCompletedNotification;
use App\Notifications\OrderCreatedNotification;
use App\Notifications\OrderFailedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_order(): void
    {
        Queue::fake();
        Notification::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock' => 5,
            'is_active' => true,
            'price' => 12.50,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/orders', [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.status', Order::STATUS_PENDING);

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 3,
        ]);

        Queue::assertPushed(ProcessOrderJob::class);
        Notification::assertSentTo($user, OrderCreatedNotification::class);
    }

    public function test_user_cannot_order_inactive_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'is_active' => false,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/orders', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertUnprocessable();
    }

    public function test_user_cannot_order_more_than_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'stock' => 1,
            'is_active' => true,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/orders', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertUnprocessable();
    }

    public function test_user_sees_only_own_orders(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $product = Product::factory()->create();

        $ownOrder = Order::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        Order::factory()->create([
            'user_id' => $otherUser->id,
            'product_id' => $product->id,
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/orders');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownOrder->id);
    }

    public function test_user_can_view_own_order(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/orders/{$order->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $order->id);
    }

    public function test_user_cannot_view_another_users_order(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson("/api/orders/{$order->id}")
            ->assertForbidden();
    }

    public function test_queued_job_updates_order_to_completed(): void
    {
        Notification::fake();
        config(['orders.processing_delay_seconds' => 0]);

        $user = User::factory()->create();
        $product = Product::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'status' => Order::STATUS_PENDING,
        ]);

        ProcessOrderJob::dispatchSync($order->id);

        $order->refresh();

        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertNotNull($order->processing_started_at);
        $this->assertNotNull($order->completed_at);

        Notification::assertSentTo($user, OrderCompletedNotification::class);
    }

    public function test_stale_processing_order_is_marked_failed_by_command(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $product = Product::factory()->create();
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'status' => Order::STATUS_PROCESSING,
            'processing_started_at' => now()->subHours(2),
        ]);

        Artisan::call('orders:fail-stale');

        $order->refresh();

        $this->assertSame(Order::STATUS_FAILED, $order->status);
        $this->assertNotNull($order->failed_at);
        $this->assertSame('Processing timeout exceeded one hour', $order->failure_reason);

        Notification::assertSentTo($user, OrderFailedNotification::class);
    }
}
