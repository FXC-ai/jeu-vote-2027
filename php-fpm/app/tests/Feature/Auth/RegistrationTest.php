<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'login' => 'Mon-Profil',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', ['login' => 'mon-profil', 'email' => null]);
    $response->assertRedirect(route('questionnaires.index', absolute: false));
});

test('registration rejects an existing login regardless of case', function () {
    User::factory()->create(['login' => 'mon-profil']);

    $this->from(route('register'))->post(route('register.store'), [
        'login' => 'Mon-Profil',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('password recovery is unavailable', function () {
    $this->get('/forgot-password')->assertNotFound();
});
