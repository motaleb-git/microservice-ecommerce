<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $electronics = Category::query()->create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'description' => 'Electronic devices and accessories',
            'sort_order' => 1,
        ]);

        $phones = Category::query()->create([
            'parent_id' => $electronics->id,
            'name' => 'Phones',
            'slug' => 'phones',
            'description' => 'Smartphones and accessories',
            'sort_order' => 1,
        ]);

        $brand = Brand::query()->create([
            'name' => 'Acme',
            'slug' => 'acme',
            'description' => 'Quality consumer electronics',
        ]);

        $tag = Tag::query()->create([
            'name' => 'Featured',
            'slug' => 'featured',
        ]);

        $product = Product::query()->create([
            'category_id' => $phones->id,
            'brand_id' => $brand->id,
            'name' => 'Acme Phone X',
            'slug' => 'acme-phone-x',
            'description' => 'A flagship smartphone with excellent battery life.',
            'short_description' => 'Flagship smartphone',
            'type' => Product::TYPE_SIMPLE,
            'sku' => 'ACME-PHONE-X',
            'price' => 699.99,
            'compare_at_price' => 799.99,
            'status' => Product::STATUS_ACTIVE,
            'is_featured' => true,
        ]);

        ProductImage::query()->create([
            'product_id' => $product->id,
            'url' => 'https://cdn.example.com/products/acme-phone-x.jpg',
            'alt_text' => 'Acme Phone X',
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        ProductSpecification::query()->create([
            'product_id' => $product->id,
            'name' => 'Display',
            'value' => '6.5 inch OLED',
            'sort_order' => 0,
        ]);

        $product->tags()->attach($tag->id);
    }
}
