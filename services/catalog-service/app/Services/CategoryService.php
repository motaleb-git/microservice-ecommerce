<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class CategoryService
{
    /**
     * @return Collection<int, Category>
     */
    public function listActive(): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();
    }

    public function find(string $id, bool $activeOnly = true): Category
    {
        $query = Category::query()->with([
            'children' => function ($query) use ($activeOnly): void {
                if ($activeOnly) {
                    $query->where('is_active', true);
                }
                $query->orderBy('sort_order');
            },
        ]);

        if ($activeOnly) {
            $query->where('is_active', true);
        }

        return $query->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): Category
    {
        $name = (string) $payload['name'];

        $category = Category::query()->create([
            'parent_id' => $payload['parent_id'] ?? null,
            'name' => $name,
            'slug' => $payload['slug'] ?? Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => $payload['description'] ?? null,
            'is_active' => $payload['is_active'] ?? true,
            'sort_order' => $payload['sort_order'] ?? 0,
        ]);

        return $this->find($category->id, false);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Category $category, array $payload): Category
    {
        if (array_key_exists('parent_id', $payload) && $payload['parent_id'] === $category->id) {
            throw new UnprocessableEntityHttpException('A category cannot be its own parent.');
        }

        $category->fill([
            'parent_id' => array_key_exists('parent_id', $payload) ? $payload['parent_id'] : $category->parent_id,
            'name' => $payload['name'] ?? $category->name,
            'slug' => $payload['slug'] ?? $category->slug,
            'description' => array_key_exists('description', $payload) ? $payload['description'] : $category->description,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : $category->is_active,
            'sort_order' => $payload['sort_order'] ?? $category->sort_order,
        ])->save();

        return $this->find($category->id, false);
    }

    public function delete(Category $category): void
    {
        if ($category->children()->exists()) {
            throw new UnprocessableEntityHttpException('Remove or reassign child categories first.');
        }

        if ($category->products()->exists()) {
            throw new UnprocessableEntityHttpException('Category still has products assigned.');
        }

        $category->delete();
    }
}
