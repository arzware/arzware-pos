<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "uses()" function to bind a different classes or traits.
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature');

// Arzware suite: migrated once, each test wrapped in a transaction.
// (DatabaseMigrations is not used: it rolls back afterwards, and several
// legacy migrations cannot be rolled back — see docs/AUDIT.md.)
uses(TestCase::class, RefreshDatabase::class)->in('Arzware');

require_once __DIR__.'/Support/Fixtures.php';

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * A signed-in-capable user with a fresh role holding exactly $permissions.
 */
function arzUser(array $permissions = [], ?string $roleName = null): \App\Models\User
{
    $role = \Spatie\Permission\Models\Role::create(['name' => $roleName ?? 'Role '.uniqid(), 'guard_name' => 'web']);
    $role->syncPermissions(\Spatie\Permission\Models\Permission::whereIn('name', $permissions)->get());

    $user = new \App\Models\User();
    $user->forceFill([
        'username' => 'user'.uniqid(),
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => uniqid().'@example.test',
        'password' => \Illuminate\Support\Facades\Hash::make('a-long-test-password'),
        'role_id' => $role->id,
        'status' => 1,
        'is_allowed_all_warehouses' => 1,
    ])->save();
    $user->assignRole($role);
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

    return $user;
}

function arzAdmin(): \App\Models\User
{
    return \App\Models\User::where('username', 'admin')->firstOrFail();
}

