<?php

/*
| Server-side access control on user, role and permission management.
| Before this fix the save endpoints had no permission check: any signed-in
| user (a cashier included) could give themselves the Admin role or grant
| their own role every permission with one request.
*/

use Spatie\Permission\Models\Role;

beforeEach(fn () => $this->seed());

dataset('management writes', [
    'save user' => ['POST', '/users/store', 'user.create'],
    'update user' => ['PUT', '/users/update', 'user.edit'],
    'save role' => ['POST', '/role-and-permission/role/store', 'role.create'],
    'update role' => ['PUT', '/role-and-permission/role/update', 'role.edit'],
    'save permission' => ['POST', '/role-and-permission/permission/store', 'permission.create'],
    'update permission' => ['PUT', '/role-and-permission/permission/update', 'permission.edit'],
    'save permission group' => ['POST', '/role-and-permission/group/store', 'permission.group.create'],
    'update permission group' => ['PUT', '/role-and-permission/group/update', 'permission.group.edit'],
]);

it('refuses management writes to users without the matching permission', function (string $method, string $uri, string $permission) {
    $this->actingAs(arzUser(['sale.invoice.create', 'sale.invoice.view']))
        ->json($method, $uri, [])
        ->assertForbidden();
})->with('management writes');

it('lets users with the matching permission reach validation', function (string $method, string $uri, string $permission) {
    // An empty form passes the permission check and stops at validation (422).
    $this->actingAs(arzUser([$permission]))
        ->json($method, $uri, [])
        ->assertStatus(422);
})->with([
    'save user' => ['POST', '/users/store', 'user.create'],
    'update user' => ['PUT', '/users/update', 'user.edit'],
    'save role' => ['POST', '/role-and-permission/role/store', 'role.create'],
    'update role' => ['PUT', '/role-and-permission/role/update', 'role.edit'],
]);

it('keeps permission and permission-group management to administrators', function (string $method, string $uri) {
    // The permission.* and permission.group.* permissions are not seeded
    // (commented out in RolesAndPermissionsSeeder), so, like the matching
    // pages, these endpoints are reachable only through the Admin role.
    $this->actingAs(arzAdmin())->json($method, $uri, [])->assertStatus(422);
})->with([
    'save permission' => ['POST', '/role-and-permission/permission/store'],
    'update permission' => ['PUT', '/role-and-permission/permission/update'],
    'save permission group' => ['POST', '/role-and-permission/group/store'],
    'update permission group' => ['PUT', '/role-and-permission/group/update'],
]);

it('does not let a cashier make themselves Admin', function () {
    $cashier = arzUser(['sale.invoice.create', 'sale.invoice.view'], 'Cashier');
    $admin = Role::where('name', 'Admin')->firstOrFail();

    $this->actingAs($cashier)->putJson('/users/update', [
        'id' => $cashier->id, 'first_name' => 'Test', 'last_name' => 'User',
        'username' => $cashier->username, 'email' => $cashier->email,
        'role_id' => $admin->id, 'status' => 1, 'is_allowed_all_warehouses' => 'on',
    ])->assertForbidden();

    expect($cashier->fresh()->getRoleNames()->all())->toBe(['Cashier'])
        ->and($cashier->fresh()->role_id)->not->toBe($admin->id);
});

it('does not let a user grant their own role new permissions', function () {
    $user = arzUser([], 'Viewer');

    $this->actingAs($user)->putJson('/role-and-permission/role/update', [
        'id' => $user->roles->first()->id, 'name' => 'Viewer', 'status' => 1,
        'permission' => ['app.settings.edit' => 'on', 'user.edit' => 'on'],
    ])->assertForbidden();

    expect($user->fresh()->hasPermissionTo('app.settings.edit'))->toBeFalse();
});

it('still lets an administrator change a user role', function () {
    $user = arzUser(['sale.invoice.view'], 'Cashier');
    $manager = Role::create(['name' => 'Manager', 'guard_name' => 'web']);

    $this->actingAs(arzAdmin())->putJson('/users/update', [
        'id' => $user->id, 'first_name' => 'Test', 'last_name' => 'User',
        'username' => $user->username, 'email' => $user->email,
        'role_id' => $manager->id, 'status' => 1, 'is_allowed_all_warehouses' => 'on',
    ])->assertOk();

    expect($user->fresh()->getRoleNames()->all())->toBe(['Manager']);
});

it('keeps the installer web updater switched off by default', function () {
    expect(config('installer.updaterEnabled'))->toBeFalse();

    $this->get('/update')->assertNotFound();
    $this->get('/update/database')->assertNotFound();
});
