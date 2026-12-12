<?php

namespace App\Services;

use App\Models\Permission;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ModuleAccessCatalog
{
    public function all(): array
    {
        return config('module_access.modules', []);
    }

    public function resolve(array $moduleKeys): Collection
    {
        $modules = collect($this->all());
        $keys = collect($moduleKeys)->map(fn ($key) => (string) $key)->unique()->values();
        $invalid = $keys->diff($modules->keys());

        if ($invalid->isNotEmpty()) {
            throw ValidationException::withMessages([
                'module_keys' => 'Module selection contains an unsupported module.',
            ]);
        }

        $permissionNames = $keys->flatMap(fn ($key) => $modules[$key]['permissions'])->unique();
        $permissions = Permission::whereIn('name', $permissionNames)->get()->keyBy('name');

        if ($permissions->count() !== $permissionNames->count()) {
            throw ValidationException::withMessages([
                'module_keys' => 'One or more selected modules are not configured in the permission system.',
            ]);
        }

        return $keys->mapWithKeys(fn ($key) => [$key => [
            'label' => $modules[$key]['label'],
            'permissions' => collect($modules[$key]['permissions'])->map(fn ($name) => $permissions[$name])->values(),
        ]]);
    }
}
