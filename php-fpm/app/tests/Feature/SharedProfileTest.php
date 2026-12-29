<?php

use App\Models\User;

it('generates and displays a token for an authenticated profile with a login', function () {
    $owner = User::factory()->create(['login' => 'profil-owner']);

    $response = $this->actingAs($owner)->post(route('profile.token.store'));

    $response->assertRedirect(route('profile.edit'));
    $owner->refresh();
    expect($owner->profile_read_token)->toBeString()->toHaveLength(64);
    $this->get(route('profile.edit'))->assertInertia(fn ($page) => $page
        ->where('readToken', $owner->profile_read_token));
});

it('replaces the current token when a new token is generated', function () {
    $owner = User::factory()->create([
        'login' => 'profil-owner',
        'profile_read_token' => str_repeat('a', 64),
    ]);

    $response = $this->actingAs($owner)->post(route('profile.token.store'));

    $response->assertRedirect(route('profile.edit'));
    $owner->refresh();
    expect($owner->profile_read_token)->toBeString()
        ->toHaveLength(64)
        ->not->toBe(str_repeat('a', 64));
});

it('revokes the current token for an authenticated profile', function () {
    $owner = User::factory()->create([
        'login' => 'profil-owner',
        'profile_read_token' => str_repeat('b', 64),
    ]);

    $response = $this->actingAs($owner)->delete(route('profile.token.destroy'));

    $response->assertRedirect(route('profile.edit'));
    expect($owner->refresh()->profile_read_token)->toBeNull();
    $this->get(route('profile.edit'))->assertInertia(fn ($page) => $page->where('readToken', null));
});

it('requires authentication to generate or revoke a token', function () {
    $this->post(route('profile.token.store'))->assertRedirect(route('login'));
    $this->delete(route('profile.token.destroy'))->assertRedirect(route('login'));
});
