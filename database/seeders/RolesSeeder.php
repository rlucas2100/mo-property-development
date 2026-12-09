<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Who can do what. The owner can do everything (see AppServiceProvider); the other
 * roles are for a manager who helps run things, a helper who does repairs and
 * bookings, and an accountant who only needs to see the money. Safe to run again.
 */
class RolesSeeder extends Seeder
{
    public const PERMISSIONS = [
        'manage messages' => 'Read and answer tenant messages, enquiries and viewings',
        'manage repairs' => 'Log repairs and complaints, and keep trade contacts',
        'manage properties' => 'Edit homes, rooms, photos and certificates',
        'manage tenants' => 'Edit tenants and tenancies',
        'view money' => 'See rent, payments and costs',
        'manage money' => 'Record payments and costs',
        'manage bookings' => 'Edit short-stay bookings',
        'manage documents' => 'Upload and open documents',
        'view analytics' => 'See website visitors, listing and business statistics',
        'manage settings' => 'Change the site settings',
        'manage users' => 'Choose who can sign in',
    ];

    public const ROLES = [
        'owner' => [
            'label' => 'Owner',
            'hint' => 'Everything, including settings and who can sign in.',
            'permissions' => ['*'],
        ],
        'manager' => [
            'label' => 'Manager',
            'hint' => 'The day-to-day running: messages, repairs, homes, tenants, money, documents and statistics.',
            'permissions' => ['manage messages', 'manage repairs', 'manage properties', 'manage tenants', 'view money', 'manage money', 'manage bookings', 'manage documents', 'view analytics'],
        ],
        'helper' => [
            'label' => 'Helper',
            'hint' => 'Messages, repairs and short-stay bookings. No money or documents.',
            'permissions' => ['manage messages', 'manage repairs', 'manage bookings'],
        ],
        'viewer' => [
            'label' => 'Viewer',
            'hint' => 'Can see the dashboard, calendar and money, but change nothing. Good for an accountant.',
            'permissions' => ['view money'],
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (self::ROLES as $name => $role) {
            $permissions = $role['permissions'] === ['*'] ? array_keys(self::PERMISSIONS) : $role['permissions'];
            Role::findOrCreate($name, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
