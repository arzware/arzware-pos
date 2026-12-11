<?php

use App\Models\User;

// The product signs in by username (not e-mail) and answers the sign-in form with JSON.

beforeEach(fn () => $this->seed());

test('login screen can be rendered', function () {
    $this->get('/login')->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = arzUser();

    $this->postJson('/login', ['username' => $user->username, 'password' => 'a-long-test-password'])
        ->assertOk()
        ->assertJson(['status' => true]);

    $this->assertAuthenticatedAs($user);
});

test('users can not authenticate with invalid password', function () {
    $user = arzUser();

    $this->postJson('/login', ['username' => $user->username, 'password' => 'wrong-password'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('username');

    $this->assertGuest();
});

test('users without a role or with an inactive account cannot sign in', function () {
    $noRole = User::factory()->create();
    $inactive = arzUser();
    $inactive->forceFill(['status' => 0])->save();

    $this->postJson('/login', ['username' => $noRole->username, 'password' => 'password'])
        ->assertStatus(422)->assertJsonValidationErrors(['username' => __('auth.role_not_exist')]);
    $this->postJson('/login', ['username' => $inactive->username, 'password' => 'a-long-test-password'])
        ->assertStatus(422)->assertJsonValidationErrors(['username' => __('auth.inactive_account')]);

    $this->assertGuest();
});
