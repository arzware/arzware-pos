<?php

use Illuminate\Support\Facades\Hash;

// The product's own profile screen (ProfileController), guarded by the
// profile.edit permission. It has no account deletion.

beforeEach(fn () => $this->seed());

test('profile page is displayed to users allowed to edit their profile', function () {
    $this->actingAs(arzUser(['profile.edit']))->get('/profile')->assertOk();
});

test('profile page is refused without the profile permission', function () {
    $this->actingAs(arzUser())->get('/profile')->assertForbidden();
});

test('profile information can be updated', function () {
    $user = arzUser(['profile.edit']);

    $this->actingAs($user)->putJson('/profile/update', [
        'first_name' => 'Rana', 'last_name' => 'Haddad', 'username' => 'rana.h', 'email' => 'rana@example.test',
    ])->assertOk();

    $user->refresh();
    expect([$user->first_name, $user->last_name, $user->username, $user->email])
        ->toBe(['Rana', 'Haddad', 'rana.h', 'rana@example.test']);
});

test('password can be changed with the old password', function () {
    $user = arzUser(['profile.edit']);

    $this->actingAs($user)->putJson('/profile/password', [
        'old_password' => 'a-long-test-password', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
    ])->assertOk();

    expect(Hash::check('new-password-123', $user->refresh()->password))->toBeTrue();
});

test('a wrong old password is refused', function () {
    $user = arzUser(['profile.edit']);

    $this->actingAs($user)->putJson('/profile/password', [
        'old_password' => 'wrong', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123',
    ])->assertStatus(422)->assertJsonValidationErrors('old_password');

    expect(Hash::check('a-long-test-password', $user->refresh()->password))->toBeTrue();
});
