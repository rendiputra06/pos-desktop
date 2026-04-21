<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_product_with_variants_and_units()
    {
        $category = Category::create(['name' => 'Electronics', 'slug' => 'electronics']);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Laptop',
            'slug' => 'laptop',
        ]);

        $variant = $product->variants()->create([
            'name' => '16GB RAM',
            'sku' => 'LAP-16',
            'price' => 1500,
        ]);

        $unit = $product->units()->create([
            'name' => 'Pcs',
            'is_base' => true,
        ]);

        $this->assertDatabaseHas('products', ['name' => 'Laptop']);
        $this->assertDatabaseHas('product_variants', ['sku' => 'LAP-16']);
        $this->assertDatabaseHas('product_units', ['name' => 'Pcs']);
    }

    public function test_stock_transaction_updates_variant_stock()
    {
        $category = Category::create(['name' => 'Food', 'slug' => 'food']);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Apple', 'slug' => 'apple']);
        $variant = $product->variants()->create(['name' => 'Red', 'sku' => 'APP-RED', 'price' => 1, 'stock' => 0]);

        StockTransaction::create([
            'product_variant_id' => $variant->id,
            'type' => 'in',
            'quantity' => 10,
        ]);

        $this->assertEquals(10, $variant->fresh()->stock);

        StockTransaction::create([
            'product_variant_id' => $variant->id,
            'type' => 'out',
            'quantity' => 4,
        ]);

        $this->assertEquals(6, $variant->fresh()->stock);

        StockTransaction::create([
            'product_variant_id' => $variant->id,
            'type' => 'adjustment',
            'quantity' => 20,
        ]);

        $this->assertEquals(20, $variant->fresh()->stock);
    }
}
