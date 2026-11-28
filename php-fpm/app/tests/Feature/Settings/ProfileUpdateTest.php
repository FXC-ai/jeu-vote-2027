<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'login' => 'test-user',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->login)->toBe('test-user');
});

test('login is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'login' => 'Test-Profil',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->login)->toBe('test-profil');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'login' => 'Test-Profil',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('login must be unique regardless of case', function () {
    User::factory()->create(['login' => 'taken']);

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'login' => 'Taken',
        ]);

    $response
        ->assertSessionHasErrors('login')
        ->assertRedirect(route('profile.edit'));
});

test('legacy email metadata is preserved when updating the login', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'login' => 'nouveau-login',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

test('comparison is disabled by default and the owner can set it in either direction', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('profile.edit'))->assertInertia(fn ($page) => $page
        ->where('auth.user.allows_comparison', false));

    foreach ([true, false] as $allowed) {
        $this->patch(route('profile.comparison.update'), ['allows_comparison' => $allowed])
            ->assertRedirect(route('profile.edit'));

        $this->get(route('profile.edit'))->assertInertia(fn ($page) => $page
            ->where('auth.user.allows_comparison', $allowed));
    }
});

test('an invalid comparison preference leaves the current value unchanged', function () {
    $user = User::factory()->create(['allows_comparison' => true]);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.comparison.update'), ['allows_comparison' => 'invalid'])
        ->assertSessionHasErrors('allows_comparison');

    expect($user->refresh()->allows_comparison)->toBeTrue();
});
