<?php

use App\Models\User;

// Public registration exists. A self-registered account is created inactive and
// without a role, so it cannot sign in until an administrator activates it.

beforeEach(fn () => $this->seed());

test('registration screen can be rendered', function () {
    $this->get('/register')->assertStatus(200);
});

test('a self-registered account is inactive, has no role and cannot sign in', function () {
    $this->postJson('/register', [
        'first_name' => 'Test',
        'last_name' => 'User',
        'username' => 'selfsignup',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'agree' => 1,
    ])->assertOk()->assertJson(['status' => true]);

    $user = User::where('username', 'selfsignup')->firstOrFail();
    expect($user->status)->toBe(0)->and($user->role_id)->toBeNull();
    $this->assertGuest();

    $this->postJson('/login', ['username' => 'selfsignup', 'password' => 'password'])->assertStatus(422);
    $this->assertGuest();
});

test('registration requires accepting the terms', function () {
    $this->postJson('/register', [
        'first_name' => 'Test', 'last_name' => 'User', 'username' => 'noterms',
        'email' => 'noterms@example.com', 'password' => 'password', 'password_confirmation' => 'password',
    ])->assertStatus(409);

    expect(User::where('username', 'noterms')->exists())->toBeFalse();
});
