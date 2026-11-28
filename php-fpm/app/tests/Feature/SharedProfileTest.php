<?php

use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\User;

it('opens a profile in read-only mode and cuts off access when the owner revokes the token', function () {
    $owner = User::factory()->create(['login' => 'profil-partage']);
    $this->actingAs($owner)->post(route('profile.token.store'))->assertRedirect(route('profile.edit'));
    $token = $this->get(route('profile.edit'))->inertiaProps('readToken');

    $this->post(route('logout'));
    $this->post(route('shared-profile.store'), [
        'login' => 'Profil-Partage',
        'token' => $token,
    ])->assertRedirect(route('shared-profile.show'));

    $this->assertGuest();
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page
        ->component('public/shared-profile')
        ->where('profile.login', 'profil-partage')
        ->missing('profile.email')
        ->missing('profile.token')
    );
    $this->patch(route('profile.update'), ['login' => 'autre'])->assertRedirect(route('login'));
    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect(route('login'));
    $this->post(route('profile.token.store'))->assertRedirect(route('login'));
    $this->delete(route('profile.token.destroy'))->assertRedirect(route('login'));
    $this->patch(route('profile.comparison.update'), ['allows_comparison' => true])->assertRedirect(route('login'));

    $this->actingAs($owner)->delete(route('profile.token.destroy'))->assertRedirect(route('profile.edit'));
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->where('profile', null));
    $this->from(route('shared-profile.show'))->post(route('shared-profile.store'), [
        'login' => 'profil-partage',
        'token' => $token,
    ])->assertSessionHasErrors('token');
});

it('shows saved responses and permanently removes them with the profile', function () {
    $owner = User::factory()->create(['login' => 'profil-partage']);
    $proposal = Proposal::factory()->create(['text' => 'Une proposition évaluée']);

    ProposalRating::factory()->for($owner)->for($proposal)->create(['score' => -2]);
    $this->actingAs($owner)->post(route('profile.token.store'));
    $token = $this->get(route('profile.edit'))->inertiaProps('readToken');

    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('ratings.0.score', -2)
    );

    $this->post(route('logout'));
    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $token]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page
        ->has('profile.ratings', 1)
        ->where('profile.ratings.0.text', 'Une proposition évaluée')
        ->where('profile.ratings.0.score', -2)
    );

    $this->actingAs($owner)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('home'));

    $this->assertDatabaseMissing('proposal_ratings', ['user_id' => $owner->id]);
    $this->from(route('shared-profile.show'))->post(route('shared-profile.store'), [
        'login' => $owner->login,
        'token' => $token,
    ])->assertSessionHasErrors('token');
});

it('rejects a wrong token even when the profile has an active token', function () {
    $owner = User::factory()->create(['login' => 'profil-partage']);
    $this->actingAs($owner)->post(route('profile.token.store'));
    $this->post(route('logout'));

    $this->from(route('shared-profile.show'))->post(route('shared-profile.store'), [
        'login' => $owner->login,
        'token' => str_repeat('!', 64),
    ])->assertSessionHasErrors('token');

    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->where('profile', null));
});

it('invalidates an open shared profile when the login changes and lets the visitor close access', function () {
    $owner = User::factory()->create(['login' => 'profil-partage']);
    $this->actingAs($owner)->post(route('profile.token.store'));
    $token = $this->get(route('profile.edit'))->inertiaProps('readToken');

    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $token]);
    $this->patch(route('profile.update'), ['login' => 'nouveau-login'])->assertRedirect(route('profile.edit'));
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->where('profile', null));

    $this->post(route('shared-profile.store'), ['login' => 'nouveau-login', 'token' => $token]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->where('profile.login', 'nouveau-login'));
    $this->delete(route('shared-profile.destroy'))->assertRedirect(route('shared-profile.show'));
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->where('profile', null));
});

it('invalidates existing access when a replacement token is generated', function () {
    $owner = User::factory()->create(['login' => 'profil-partage']);
    $this->actingAs($owner)->post(route('profile.token.store'));
    $oldToken = $this->get(route('profile.edit'))->inertiaProps('readToken');

    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $oldToken])
        ->assertRedirect(route('shared-profile.show'));

    $this->post(route('profile.token.store'))->assertRedirect(route('profile.edit'));
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->where('profile', null));

    $newToken = $this->get(route('profile.edit'))->inertiaProps('readToken');
    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $newToken])
        ->assertRedirect(route('shared-profile.show'));
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->where('profile.login', $owner->login));
});
