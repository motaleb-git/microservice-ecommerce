<?php

declare(strict_types=1);

namespace App\Services\Search;

use Illuminate\Support\Facades\Cache;

final class ArraySearchEngine implements SearchEngine
{
    private const CACHE_KEY = 'search.array.products';

    public function ensureIndex(): void
    {
        if (! Cache::has(self::CACHE_KEY)) {
            Cache::forever(self::CACHE_KEY, []);
        }
    }

    public function bulkIndex(array $documents): int
    {
        $this->ensureIndex();
        $count = 0;

        foreach ($documents as $document) {
            $this->index($document);
            $count++;
        }

        return $count;
    }

    public function index(ProductDocument $document): void
    {
        $this->ensureIndex();
        /** @var array<string, array<string, mixed>> $products */
        $products = Cache::get(self::CACHE_KEY, []);
        $products[$document->id] = $document->toIndexArray();
        Cache::forever(self::CACHE_KEY, $products);
    }

    public function delete(string $productId): void
    {
        $this->ensureIndex();
        /** @var array<string, array<string, mixed>> $products */
        $products = Cache::get(self::CACHE_KEY, []);
        unset($products[$productId]);
        Cache::forever(self::CACHE_KEY, $products);
    }

    public function search(string $query, array $filters = [], string $sort = 'relevance', int $page = 1, int $limit = 20): array
    {
        $this->ensureIndex();
        /** @var array<string, array<string, mixed>> $products */
        $products = Cache::get(self::CACHE_KEY, []);

        $hits = array_values(array_filter($products, function (array $product) use ($query, $filters): bool {
            if (($product['status'] ?? '') !== 'active') {
                return false;
            }

            if ($query !== '') {
                $haystack = strtolower(
                    ($product['name'] ?? '').' '.($product['description'] ?? '').' '.($product['sku'] ?? ''),
                );
                if (! str_contains($haystack, strtolower($query))) {
                    return false;
                }
            }

            if (isset($filters['category_id']) && ($product['category_id'] ?? null) !== $filters['category_id']) {
                return false;
            }

            if (isset($filters['brand_id']) && ($product['brand_id'] ?? null) !== $filters['brand_id']) {
                return false;
            }

            if (isset($filters['min_price']) && (float) $product['price'] < (float) $filters['min_price']) {
                return false;
            }

            if (isset($filters['max_price']) && (float) $product['price'] > (float) $filters['max_price']) {
                return false;
            }

            if (isset($filters['min_rating']) && (float) ($product['rating'] ?? 0) < (float) $filters['min_rating']) {
                return false;
            }

            if (isset($filters['featured']) && (bool) $product['featured'] !== (bool) $filters['featured']) {
                return false;
            }

            return true;
        }));

        $hits = $this->sortHits($hits, $query, $sort);

        $total = count($hits);
        $offset = max(0, ($page - 1) * $limit);
        $pageHits = array_slice($hits, $offset, $limit);

        return [
            'hits' => $pageHits,
            'total' => $total,
            'facets' => $this->buildFacets($hits),
        ];
    }

    public function autocomplete(string $query, int $limit = 10): array
    {
        if (trim($query) === '') {
            return [];
        }

        $result = $this->search($query, [], 'relevance', 1, $limit);

        return array_values(array_unique(array_map(
            fn (array $hit): string => (string) $hit['name'],
            $result['hits'],
        )));
    }

    public function suggestions(string $query, int $limit = 5): array
    {
        return array_slice($this->autocomplete($query, $limit), 0, $limit);
    }

    /**
     * @param  list<array<string, mixed>>  $hits
     * @return list<array<string, mixed>>
     */
    private function sortHits(array $hits, string $query, string $sort): array
    {
        usort($hits, function (array $a, array $b) use ($query, $sort): int {
            return match ($sort) {
                'price_asc' => ((float) $a['price']) <=> ((float) $b['price']),
                'price_desc' => ((float) $b['price']) <=> ((float) $a['price']),
                'rating' => ((float) ($b['rating'] ?? 0)) <=> ((float) ($a['rating'] ?? 0)),
                default => $this->relevanceScore($b, $query) <=> $this->relevanceScore($a, $query),
            };
        });

        return $hits;
    }

    /**
     * @param  array<string, mixed>  $product
     */
    private function relevanceScore(array $product, string $query): int
    {
        if ($query === '') {
            return 0;
        }

        $q = strtolower($query);
        $score = 0;

        if (strtolower((string) ($product['sku'] ?? '')) === $q) {
            $score += 100;
        }
        if (str_starts_with(strtolower((string) ($product['name'] ?? '')), $q)) {
            $score += 50;
        }
        if (str_contains(strtolower((string) ($product['name'] ?? '')), $q)) {
            $score += 20;
        }
        if (str_contains(strtolower((string) ($product['description'] ?? '')), $q)) {
            $score += 5;
        }

        return $score;
    }

    /**
     * @param  list<array<string, mixed>>  $hits
     * @return array<string, mixed>
     */
    private function buildFacets(array $hits): array
    {
        $categories = [];
        $brands = [];

        foreach ($hits as $hit) {
            $categoryId = $hit['category_id'] ?? null;
            $brandId = $hit['brand_id'] ?? null;

            if ($categoryId) {
                $categories[$categoryId] = ($categories[$categoryId] ?? 0) + 1;
            }
            if ($brandId) {
                $brands[$brandId] = ($brands[$brandId] ?? 0) + 1;
            }
        }

        return [
            'categories' => $categories,
            'brands' => $brands,
        ];
    }
}
