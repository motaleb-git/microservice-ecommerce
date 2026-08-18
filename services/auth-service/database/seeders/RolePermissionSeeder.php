<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'customer', 'label' => 'Customer'],
            ['name' => 'admin', 'label' => 'Administrator'],
            ['name' => 'manager', 'label' => 'Manager'],
            ['name' => 'support', 'label' => 'Support Agent'],
            ['name' => 'warehouse_manager', 'label' => 'Warehouse Manager'],
        ];

        foreach ($roles as $roleData) {
            Role::query()->updateOrCreate(
                ['name' => $roleData['name']],
                ['label' => $roleData['label']],
            );
        }

        $permissions = [
            ['name' => 'products.manage', 'label' => 'Manage Products'],
            ['name' => 'orders.manage', 'label' => 'Manage Orders'],
            ['name' => 'users.manage', 'label' => 'Manage Users'],
            ['name' => 'inventory.manage', 'label' => 'Manage Inventory'],
            ['name' => 'analytics.view', 'label' => 'View Analytics'],
            ['name' => 'reviews.moderate', 'label' => 'Moderate Reviews'],
        ];

        foreach ($permissions as $permissionData) {
            Permission::query()->updateOrCreate(
                ['name' => $permissionData['name']],
                ['label' => $permissionData['label']],
            );
        }

        $rolePermissions = [
            'admin' => Permission::query()->pluck('id')->all(),
            'manager' => Permission::query()->whereIn('name', [
                'products.manage',
                'orders.manage',
                'inventory.manage',
                'analytics.view',
            ])->pluck('id')->all(),
            'support' => Permission::query()->whereIn('name', [
                'orders.manage',
                'reviews.moderate',
            ])->pluck('id')->all(),
            'warehouse_manager' => Permission::query()->whereIn('name', [
                'inventory.manage',
            ])->pluck('id')->all(),
            'customer' => [],
        ];

        foreach ($rolePermissions as $roleName => $permissionIds) {
            $role = Role::query()->where('name', $roleName)->firstOrFail();
            $role->permissions()->sync($permissionIds);
        }
    }
}
