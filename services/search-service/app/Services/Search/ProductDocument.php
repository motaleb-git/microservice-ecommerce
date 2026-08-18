<?php

declare(strict_types=1);

namespace App\Services\Search;

final class ProductDocument
{
    /**
     * @param  list<string>  $tags
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $sku,
        public readonly float $price,
        public readonly string $status,
        public readonly ?string $description = null,
        public readonly ?string $categoryId = null,
        public readonly ?string $brandId = null,
        public readonly ?float $rating = null,
        public readonly array $tags = [],
        public readonly bool $featured = false,
        public readonly array $extra = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? $data['product_id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            sku: (string) ($data['sku'] ?? ''),
            price: (float) ($data['price'] ?? 0),
            status: (string) ($data['status'] ?? 'active'),
            description: isset($data['description']) ? (string) $data['description'] : null,
            categoryId: isset($data['category_id']) ? (string) $data['category_id'] : null,
            brandId: isset($data['brand_id']) ? (string) $data['brand_id'] : null,
            rating: isset($data['rating']) ? (float) $data['rating'] : null,
            tags: array_values(array_map('strval', (array) ($data['tags'] ?? []))),
            featured: (bool) ($data['featured'] ?? false),
            extra: $data,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toIndexArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'sku' => $this->sku,
            'category_id' => $this->categoryId,
            'brand_id' => $this->brandId,
            'price' => $this->price,
            'rating' => $this->rating,
            'status' => $this->status,
            'tags' => $this->tags,
            'featured' => $this->featured,
        ];
    }
}
