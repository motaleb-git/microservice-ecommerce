<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Search\ProductDocument;
use App\Services\Search\SearchEngine;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class SearchService
{
    public function __construct(
        private readonly SearchEngine $engine,
    ) {}

    /**
     * @param  array<string, mixed>  $query
     * @return array{hits: list<array<string, mixed>>, total: int, facets: array<string, mixed>, page: int, limit: int}
     */
    public function searchProducts(array $query): array
    {
        $q = trim((string) ($query['q'] ?? ''));
        $page = max(1, (int) ($query['page'] ?? 1));
        $limit = min(max((int) ($query['limit'] ?? 20), 1), 100);
        $sort = (string) ($query['sort'] ?? 'relevance');

        $filters = array_filter([
            'category_id' => $query['category_id'] ?? null,
            'brand_id' => $query['brand_id'] ?? null,
            'min_price' => $query['min_price'] ?? null,
            'max_price' => $query['max_price'] ?? null,
            'min_rating' => $query['min_rating'] ?? null,
            'featured' => array_key_exists('featured', $query) ? filter_var($query['featured'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
        ], fn ($value) => $value !== null && $value !== '');

        $result = $this->engine->search($q, $filters, $sort, $page, $limit);

        return [
            ...$result,
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * @return list<string>
     */
    public function autocomplete(string $query, int $limit = 10): array
    {
        return $this->engine->autocomplete(trim($query), min(max($limit, 1), 20));
    }

    /**
     * @return list<string>
     */
    public function suggestions(string $query, int $limit = 5): array
    {
        return $this->engine->suggestions(trim($query), min(max($limit, 1), 10));
    }

    /**
     * @param  list<array<string, mixed>>  $products
     */
    public function bulkIndex(array $products): int
    {
        $documents = array_map(
            fn (array $product): ProductDocument => ProductDocument::fromArray($product),
            $products,
        );

        foreach ($documents as $document) {
            if ($document->id === '') {
                throw new UnprocessableEntityHttpException('Each product requires an id.');
            }
        }

        return $this->engine->bulkIndex($documents);
    }

    /**
     * @param  array<string, mixed>  $product
     */
    public function indexProduct(array $product): void
    {
        $document = ProductDocument::fromArray($product);

        if ($document->id === '') {
            throw new UnprocessableEntityHttpException('Product id is required.');
        }

        $this->engine->index($document);
    }

    public function deleteProduct(string $productId): void
    {
        $this->engine->delete($productId);
    }

    /**
     * @param  array{event: string, event_id: string, data: array<string, mixed>}  $event
     */
    public function consumeEvent(array $event): array
    {
        $eventId = (string) $event['event_id'];
        $cacheKey = 'search.processed_events.'.$eventId;

        if (Cache::has($cacheKey)) {
            return ['processed' => false, 'action' => 'duplicate'];
        }

        $type = (string) $event['event'];
        $data = (array) ($event['data'] ?? []);

        $action = match ($type) {
            'ProductCreated', 'ProductUpdated' => $this->indexFromEvent($data),
            'ProductDeleted' => $this->deleteFromEvent($data),
            default => 'ignored',
        };

        Cache::forever($cacheKey, [
            'event_type' => $type,
            'processed_at' => now()->toIso8601String(),
        ]);

        return [
            'processed' => $action !== 'ignored',
            'action' => $action,
            'event_id' => $eventId,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function indexFromEvent(array $data): string
    {
        $productId = (string) ($data['product_id'] ?? $data['id'] ?? '');
        if ($productId === '') {
            throw new UnprocessableEntityHttpException('product_id is required.');
        }

        $this->indexProduct([
            'id' => $productId,
            'name' => $data['name'] ?? 'Unknown',
            'sku' => $data['sku'] ?? '',
            'price' => $data['price'] ?? 0,
            'status' => $data['status'] ?? 'active',
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'brand_id' => $data['brand_id'] ?? null,
            'rating' => $data['rating'] ?? null,
            'tags' => $data['tags'] ?? [],
            'featured' => $data['featured'] ?? false,
        ]);

        return 'indexed';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function deleteFromEvent(array $data): string
    {
        $productId = (string) ($data['product_id'] ?? '');
        if ($productId === '') {
            throw new UnprocessableEntityHttpException('product_id is required.');
        }

        $this->deleteProduct($productId);

        return 'deleted';
    }
}
