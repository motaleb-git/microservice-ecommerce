<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\ProductCreated;
use App\Events\ProductDeleted;
use App\Events\ProductUpdated;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProductService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category', 'brand', 'images'])
            ->where('status', $filters['status'] ?? Product::STATUS_ACTIVE);

        if ($categoryId = Arr::get($filters, 'category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($brandId = Arr::get($filters, 'brand_id')) {
            $query->where('brand_id', $brandId);
        }

        if ($featured = Arr::get($filters, 'featured')) {
            $query->where('is_featured', filter_var($featured, FILTER_VALIDATE_BOOL));
        }

        if ($search = Arr::get($filters, 'q')) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%');
            });
        }

        $sort = (string) Arr::get($filters, 'sort', 'created_at');
        $direction = Arr::get($filters, 'direction', 'desc') === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['created_at', 'name', 'price', 'rating_avg'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $query->orderBy($sort, $direction);

        $perPage = min(max((int) Arr::get($filters, 'limit', 20), 1), 100);

        return $query->paginate($perPage);
    }

    public function find(string $id, bool $includeInactive = false): Product
    {
        $query = Product::query()
            ->with(['category', 'brand', 'variants', 'images', 'specifications', 'tags']);

        if (! $includeInactive) {
            $query->where('status', Product::STATUS_ACTIVE);
        }

        return $query->findOrFail($id);
    }

    public function findBySlug(string $slug, bool $includeInactive = false): Product
    {
        $query = Product::query()
            ->with(['category', 'brand', 'variants', 'images', 'specifications', 'tags']);

        if (! $includeInactive) {
            $query->where('status', Product::STATUS_ACTIVE);
        }

        return $query->where('slug', $slug)->firstOrFail();
    }

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Product>
     */
    public function findMany(array $ids): Collection
    {
        return Product::query()
            ->with(['category', 'brand', 'variants', 'images'])
            ->whereIn('id', $ids)
            ->get();
    }

    /**
     * @return array{product_id: string, sku: string, price: float, compare_at_price: float|null, currency: string}
     */
    public function currentPrice(string $productId, ?string $variantId = null): array
    {
        $product = Product::query()->findOrFail($productId);

        if ($variantId !== null) {
            $variant = ProductVariant::query()
                ->where('product_id', $productId)
                ->findOrFail($variantId);

            return [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'sku' => $variant->sku,
                'price' => (float) $variant->price,
                'compare_at_price' => $variant->compare_at_price !== null ? (float) $variant->compare_at_price : null,
                'currency' => 'USD',
            ];
        }

        return [
            'product_id' => $product->id,
            'sku' => $product->sku,
            'price' => (float) $product->price,
            'compare_at_price' => $product->compare_at_price !== null ? (float) $product->compare_at_price : null,
            'currency' => 'USD',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): Product
    {
        return DB::transaction(function () use ($payload): Product {
            $product = Product::query()->create([
                'category_id' => $payload['category_id'] ?? null,
                'brand_id' => $payload['brand_id'] ?? null,
                'name' => $payload['name'],
                'slug' => $payload['slug'] ?? Str::slug($payload['name']).'-'.Str::lower(Str::random(6)),
                'description' => $payload['description'] ?? null,
                'short_description' => $payload['short_description'] ?? null,
                'type' => $payload['type'] ?? Product::TYPE_SIMPLE,
                'sku' => $payload['sku'],
                'barcode' => $payload['barcode'] ?? null,
                'price' => $payload['price'],
                'compare_at_price' => $payload['compare_at_price'] ?? null,
                'status' => $payload['status'] ?? Product::STATUS_DRAFT,
                'is_featured' => $payload['is_featured'] ?? false,
                'seo_title' => $payload['seo_title'] ?? null,
                'seo_description' => $payload['seo_description'] ?? null,
            ]);

            $this->syncImages($product, (array) ($payload['images'] ?? []));
            $this->syncSpecifications($product, (array) ($payload['specifications'] ?? []));
            $this->syncVariants($product, (array) ($payload['variants'] ?? []));

            if ($tagIds = Arr::get($payload, 'tag_ids')) {
                $product->tags()->sync($tagIds);
            }

            $product = $product->fresh(['category', 'brand', 'variants', 'images', 'specifications', 'tags']);

            ProductCreated::dispatch($product);

            return $product;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Product $product, array $payload): Product
    {
        return DB::transaction(function () use ($product, $payload): Product {
            $product->fill(Arr::only($payload, [
                'category_id',
                'brand_id',
                'name',
                'slug',
                'description',
                'short_description',
                'type',
                'sku',
                'barcode',
                'price',
                'compare_at_price',
                'status',
                'is_featured',
                'seo_title',
                'seo_description',
            ]));
            $product->save();

            if (array_key_exists('images', $payload)) {
                $this->syncImages($product, (array) $payload['images']);
            }

            if (array_key_exists('specifications', $payload)) {
                $this->syncSpecifications($product, (array) $payload['specifications']);
            }

            if (array_key_exists('variants', $payload)) {
                $this->syncVariants($product, (array) $payload['variants']);
            }

            if (array_key_exists('tag_ids', $payload)) {
                $product->tags()->sync((array) $payload['tag_ids']);
            }

            $changedFields = collect($product->getChanges())
                ->keys()
                ->filter(fn (string $field): bool => $field !== 'updated_at')
                ->values()
                ->all();

            $product = $product->fresh(['category', 'brand', 'variants', 'images', 'specifications', 'tags']);

            ProductUpdated::dispatch($product, $changedFields);

            return $product;
        });
    }

    public function delete(Product $product): void
    {
        $sku = $product->sku;
        $productId = $product->id;

        $product->delete();

        ProductDeleted::dispatch($productId, $sku);
    }

    /**
     * @param  list<array<string, mixed>>  $images
     */
    private function syncImages(Product $product, array $images): void
    {
        $product->images()->delete();

        foreach ($images as $index => $image) {
            ProductImage::query()->create([
                'product_id' => $product->id,
                'url' => $image['url'],
                'alt_text' => $image['alt_text'] ?? null,
                'sort_order' => $image['sort_order'] ?? $index,
                'is_primary' => $image['is_primary'] ?? $index === 0,
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $specifications
     */
    private function syncSpecifications(Product $product, array $specifications): void
    {
        $product->specifications()->delete();

        foreach ($specifications as $index => $specification) {
            ProductSpecification::query()->create([
                'product_id' => $product->id,
                'name' => $specification['name'],
                'value' => $specification['value'],
                'sort_order' => $specification['sort_order'] ?? $index,
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        if ($variants === []) {
            return;
        }

        $product->variants()->delete();

        foreach ($variants as $variant) {
            ProductVariant::query()->create([
                'product_id' => $product->id,
                'sku' => $variant['sku'],
                'name' => $variant['name'] ?? null,
                'price' => $variant['price'],
                'compare_at_price' => $variant['compare_at_price'] ?? null,
                'barcode' => $variant['barcode'] ?? null,
                'is_default' => $variant['is_default'] ?? false,
                'attributes' => $variant['attributes'] ?? null,
            ]);
        }
    }
}
