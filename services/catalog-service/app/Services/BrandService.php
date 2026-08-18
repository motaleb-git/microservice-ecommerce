<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class BrandService
{
    /**
     * @return Collection<int, Brand>
     */
    public function listActive(): Collection
    {
        return Brand::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function find(string $id): Brand
    {
        return Brand::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): Brand
    {
        $name = (string) $payload['name'];

        return Brand::query()->create([
            'name' => $name,
            'slug' => $payload['slug'] ?? Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => $payload['description'] ?? null,
            'logo_url' => $payload['logo_url'] ?? null,
            'is_active' => $payload['is_active'] ?? true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(Brand $brand, array $payload): Brand
    {
        $brand->fill([
            'name' => $payload['name'] ?? $brand->name,
            'slug' => $payload['slug'] ?? $brand->slug,
            'description' => array_key_exists('description', $payload) ? $payload['description'] : $brand->description,
            'logo_url' => array_key_exists('logo_url', $payload) ? $payload['logo_url'] : $brand->logo_url,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : $brand->is_active,
        ])->save();

        return $brand->fresh();
    }

    public function delete(Brand $brand): void
    {
        if ($brand->products()->exists()) {
            throw new UnprocessableEntityHttpException('Brand still has products assigned.');
        }

        $brand->delete();
    }
}
