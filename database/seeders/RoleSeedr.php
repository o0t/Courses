<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Roles and their permissions, following the platform's access matrix.
 * The phase A migration creates the same records, so both use findOrCreate.
 */
class RoleSeedr extends Seeder
{
    /**
     * Permission names for each role.
     *
     * @var array<string, list<string>>
     */
    public const MATRIX = [
        'member' => [],
        'student' => ['create-comments', 'create-articles', 'create-projects'],
        'assistant' => ['create-comments', 'answer-questions', 'review-projects'],
        'teacher' => [
            'control-course', 'control-content', 'control-comments', 'control-articles', 'control-projects',
            'create-comments', 'answer-questions', 'review-projects', 'view-own-earnings',
        ],
        'admin' => ['*'],
    ];

    public function run(): void
    {
        $allPermissions = collect(self::MATRIX)->flatten()->reject(fn (string $name) => $name === '*')
            ->merge(['control-users', 'approve-courses', 'manage-finance', 'manage-platform', 'create-articles', 'create-projects'])
            ->unique()
            ->map(fn (string $name) => Permission::findOrCreate($name, 'web'));

        foreach (self::MATRIX as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions === ['*'] ? $allPermissions : $permissions);
        }
    }
}
