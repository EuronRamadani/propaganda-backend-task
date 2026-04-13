<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_product(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->postJson('/api/admin/products', [
            'name' => 'Camera Rig',
            'description' => 'Stable camera rig.',
            'price' => 799.99,
            'stock' => 4,
            'is_active' => true,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.name', 'Camera Rig');

        $this->assertDatabaseHas('products', [
            'name' => 'Camera Rig',
        ]);
    }

    public function test_normal_user_cannot_create_product(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/admin/products', [
            'name' => 'Restricted Product',
            'price' => 99.99,
            'stock' => 5,
            'is_active' => true,
        ])->assertForbidden();
    }

    public function test_products_can_be_listed(): void
    {
        Product::factory()->create(['name' => 'Visible Product', 'is_active' => true]);
        Product::factory()->create(['name' => 'Hidden Product', 'is_active' => false]);

        $response = $this->getJson('/api/products');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Visible Product');
    }
}
