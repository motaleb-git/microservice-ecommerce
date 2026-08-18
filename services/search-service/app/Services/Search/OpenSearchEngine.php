<?php

declare(strict_types=1);

namespace App\Services\Search;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class OpenSearchEngine implements SearchEngine
{
    public function ensureIndex(): void
    {
        $index = $this->indexName();
        $base = $this->baseUrl();

        try {
            $exists = Http::timeout(5)->head($base.'/'.$index);

            if ($exists->status() === 200) {
                return;
            }

            $response = Http::timeout(10)->put($base.'/'.$index, [
                'settings' => [
                    'number_of_shards' => 1,
                    'number_of_replicas' => 0,
                ],
                'mappings' => [
                    'properties' => [
                        'id' => ['type' => 'keyword'],
                        'name' => ['type' => 'text', 'fields' => ['keyword' => ['type' => 'keyword']]],
                        'description' => ['type' => 'text'],
                        'sku' => ['type' => 'keyword'],
                        'category_id' => ['type' => 'keyword'],
                        'brand_id' => ['type' => 'keyword'],
                        'price' => ['type' => 'float'],
                        'rating' => ['type' => 'float'],
                        'status' => ['type' => 'keyword'],
                        'tags' => ['type' => 'keyword'],
                        'featured' => ['type' => 'boolean'],
                    ],
                ],
            ]);

            if (! $response->successful() && $response->status() !== 400) {
                throw new ServiceUnavailableHttpException(null, 'Unable to create OpenSearch index.');
            }
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'OpenSearch unavailable.');
        }
    }

    public function bulkIndex(array $documents): int
    {
        $this->ensureIndex();

        if ($documents === []) {
            return 0;
        }

        $lines = [];
        foreach ($documents as $document) {
            $lines[] = json_encode(['index' => ['_index' => $this->indexName(), '_id' => $document->id]], JSON_THROW_ON_ERROR);
            $lines[] = json_encode($document->toIndexArray(), JSON_THROW_ON_ERROR);
        }

        $body = implode("\n", $lines)."\n";

        try {
            $response = Http::withBody($body, 'application/x-ndjson')
                ->timeout(15)
                ->post($this->baseUrl().'/_bulk');

            if (! $response->successful()) {
                throw new ServiceUnavailableHttpException(null, 'OpenSearch bulk index failed.');
            }

            return count($documents);
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'OpenSearch unavailable.');
        }
    }

    public function index(ProductDocument $document): void
    {
        $this->ensureIndex();

        try {
            $response = Http::timeout(10)->put(
                $this->baseUrl().'/'.$this->indexName().'/_doc/'.$document->id,
                $document->toIndexArray(),
            );

            if (! $response->successful()) {
                throw new ServiceUnavailableHttpException(null, 'OpenSearch index failed.');
            }
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'OpenSearch unavailable.');
        }
    }

    public function delete(string $productId): void
    {
        try {
            $response = Http::timeout(5)->delete(
                $this->baseUrl().'/'.$this->indexName().'/_doc/'.$productId,
            );

            if (! in_array($response->status(), [200, 404], true)) {
                throw new ServiceUnavailableHttpException(null, 'OpenSearch delete failed.');
            }
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'OpenSearch unavailable.');
        }
    }

    public function search(string $query, array $filters = [], string $sort = 'relevance', int $page = 1, int $limit = 20): array
    {
        $this->ensureIndex();

        $must = [
            ['term' => ['status' => 'active']],
        ];

        if ($query !== '') {
            $must[] = [
                'multi_match' => [
                    'query' => $query,
                    'fields' => ['name^3', 'description', 'sku^5', 'tags'],
                ],
            ];
        }

        $filter = [];
        if (isset($filters['category_id'])) {
            $filter[] = ['term' => ['category_id' => $filters['category_id']]];
        }
        if (isset($filters['brand_id'])) {
            $filter[] = ['term' => ['brand_id' => $filters['brand_id']]];
        }
        if (isset($filters['min_price']) || isset($filters['max_price'])) {
            $range = [];
            if (isset($filters['min_price'])) {
                $range['gte'] = (float) $filters['min_price'];
            }
            if (isset($filters['max_price'])) {
                $range['lte'] = (float) $filters['max_price'];
            }
            $filter[] = ['range' => ['price' => $range]];
        }
        if (isset($filters['min_rating'])) {
            $filter[] = ['range' => ['rating' => ['gte' => (float) $filters['min_rating']]]];
        }
        if (isset($filters['featured'])) {
            $filter[] = ['term' => ['featured' => (bool) $filters['featured']]];
        }

        $sortClause = match ($sort) {
            'price_asc' => [['price' => 'asc']],
            'price_desc' => [['price' => 'desc']],
            'rating' => [['rating' => 'desc']],
            default => ['_score'],
        };

        $from = max(0, ($page - 1) * $limit);

        try {
            $response = Http::timeout(10)->post(
                $this->baseUrl().'/'.$this->indexName().'/_search',
                [
                    'from' => $from,
                    'size' => $limit,
                    'query' => [
                        'bool' => [
                            'must' => $must,
                            'filter' => $filter,
                        ],
                    ],
                    'sort' => $sortClause,
                    'aggs' => [
                        'categories' => ['terms' => ['field' => 'category_id', 'size' => 20]],
                        'brands' => ['terms' => ['field' => 'brand_id', 'size' => 20]],
                    ],
                ],
            );

            if (! $response->successful()) {
                throw new ServiceUnavailableHttpException(null, 'OpenSearch query failed.');
            }

            $json = $response->json();
            $hits = [];
            foreach ((array) data_get($json, 'hits.hits', []) as $hit) {
                $hits[] = (array) ($hit['_source'] ?? []);
            }

            $facets = [
                'categories' => [],
                'brands' => [],
            ];

            foreach ((array) data_get($json, 'aggregations.categories.buckets', []) as $bucket) {
                $facets['categories'][(string) $bucket['key']] = (int) $bucket['doc_count'];
            }
            foreach ((array) data_get($json, 'aggregations.brands.buckets', []) as $bucket) {
                $facets['brands'][(string) $bucket['key']] = (int) $bucket['doc_count'];
            }

            return [
                'hits' => $hits,
                'total' => (int) data_get($json, 'hits.total.value', count($hits)),
                'facets' => $facets,
            ];
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, 'OpenSearch unavailable.');
        }
    }

    public function autocomplete(string $query, int $limit = 10): array
    {
        if (trim($query) === '') {
            return [];
        }

        $result = $this->search($query, [], 'relevance', 1, $limit);

        return array_values(array_unique(array_map(
            fn (array $hit): string => (string) ($hit['name'] ?? ''),
            $result['hits'],
        )));
    }

    public function suggestions(string $query, int $limit = 5): array
    {
        return array_slice($this->autocomplete($query, $limit), 0, $limit);
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('search.opensearch.url'), '/');
    }

    private function indexName(): string
    {
        return (string) config('search.opensearch.index', 'products');
    }
}
