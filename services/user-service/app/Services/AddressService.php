<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Address;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AddressService
{
    /**
     * @return Collection<int, Address>
     */
    public function listForUser(string $authUserId): Collection
    {
        return Address::query()
            ->where('auth_user_id', $authUserId)
            ->orderByDesc('is_default')
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(string $authUserId, array $data): Address
    {
        return DB::transaction(function () use ($authUserId, $data): Address {
            if (($data['is_default'] ?? false) === true) {
                $this->clearDefault($authUserId, (string) $data['type']);
            }

            return Address::query()->create([
                'auth_user_id' => $authUserId,
                ...$data,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Address $address, array $data): Address
    {
        if (($data['is_default'] ?? false) === true) {
            $this->clearDefault($address->auth_user_id, $address->type, $address->id);
        }

        $address->update($data);

        return $address->fresh();
    }

    public function delete(Address $address): void
    {
        if ($address->is_default) {
            throw ValidationException::withMessages([
                'address' => ['Default address cannot be deleted. Set another default first.'],
            ]);
        }

        $address->delete();
    }

    public function defaultShippingAddress(string $authUserId): ?Address
    {
        return Address::query()
            ->where('auth_user_id', $authUserId)
            ->where('type', Address::TYPE_SHIPPING)
            ->where('is_default', true)
            ->first();
    }

    private function clearDefault(string $authUserId, string $type, ?string $exceptId = null): void
    {
        Address::query()
            ->where('auth_user_id', $authUserId)
            ->where('type', $type)
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->update(['is_default' => false]);
    }
}
