<?php

declare(strict_types=1);

namespace App\Services\Search;

interface SearchEngine
{
    public function ensureIndex(): void;

    /**
     * @param  list<ProductDocument>  $documents
     */
    public function bulkIndex(array $documents): int;

    public function index(ProductDocument $document): void;

    public function delete(string $productId): void;

    /**
     * @param  array<string, mixed>  $filters
     * @return array{hits: list<array<string, mixed>>, total: int, facets: array<string, mixed>}
     */
    public function search(string $query, array $filters = [], string $sort = 'relevance', int $page = 1, int $limit = 20): array;

    /**
     * @return list<string>
     */
    public function autocomplete(string $query, int $limit = 10): array;

    /**
     * @return list<string>
     */
    public function suggestions(string $query, int $limit = 5): array;
}
