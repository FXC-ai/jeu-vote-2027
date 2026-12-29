<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->login,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('questionnaires.index', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'login' => $user->login,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->login, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'login' => $user->login,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

test('legacy users can sign in with their previous identifier until they choose a login', function () {
    $user = User::factory()->create(['login' => null, 'email' => 'ancien@example.com']);

    $this->post(route('login.store'), [
        'login' => 'ancien@example.com',
        'password' => 'password',
    ])->assertRedirect(route('questionnaires.index'));

    $this->assertAuthenticatedAs($user);
});
