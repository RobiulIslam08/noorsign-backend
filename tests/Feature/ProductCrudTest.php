<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_can_be_shown_updated_and_deleted(): void
    {
        $admin = Admin::factory()->staffManager()->create();
        $headers = ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken];

        $created = $this->withHeaders($headers)
            ->postJson('/api/products', [
                'name' => 'LED Board',
                'size' => '3x2',
                'price' => '250',
                'category' => 'LED',
            ])
            ->assertCreated()
            ->json('product');

        $this->withHeaders($headers)
            ->getJson('/api/products/'.$created['id'])
            ->assertOk()
            ->assertJsonPath('product.name', 'LED Board');

        $this->withHeaders($headers)
            ->putJson('/api/products/'.$created['id'], [
                'name' => 'LED Board XL',
                'size' => '4x2',
                'price' => '300',
                'category' => 'LED',
            ])
            ->assertOk()
            ->assertJsonPath('product.name', 'LED Board XL');

        $this->withHeaders($headers)
            ->deleteJson('/api/products/'.$created['id'])
            ->assertOk();

        $this->assertDatabaseMissing('products', ['id' => $created['id']]);
        $this->assertSame(0, Product::query()->count());
    }
}
