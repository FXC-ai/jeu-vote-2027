<?php

use App\Models\Candidate;
use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\QuestionnaireSample;
use App\Models\User;

it('opens the configured round for existing sessions and remembers only an available explicit choice', function () {
    config(['app.election_round' => 1]);
    $this->get('/')->assertInertia(fn ($page) => $page->where('availableRound', 1)->where('currentRound', 1));
    $this->post('/round', ['round' => 2])->assertSessionHasErrors('round');

    config(['app.election_round' => 2]);
    $this->get('/')->assertInertia(fn ($page) => $page->where('availableRound', 2)->where('currentRound', 2));
    $this->post('/round', ['round' => 1])->assertRedirect(route('home'));
    $this->post('/round', ['round' => 3])->assertSessionHasErrors('round');
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->where('currentRound', 1));
    $this->post('/round', ['round' => 2])->assertRedirect(route('home'));
    $this->get('/')->assertInertia(fn ($page) => $page->where('currentRound', 2));
});

it('replaces the finalists only after confirmation and leaves opening to configuration', function () {
    [$first, $second, $third] = Candidate::factory()->count(3)->create();
    $selection = "election:second-round $first->id $second->id";
    $replacement = "election:second-round $first->id $third->id";
    $confirmation = 'Confirmer ces deux finalistes ?';
    $this->artisan($selection)->expectsOutputToContain("$first->first_name $first->last_name")
        ->expectsOutputToContain("$second->first_name $second->last_name")->expectsConfirmation($confirmation, 'yes')->assertSuccessful();
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->where('availableRound', 1)->has('candidates', 3));
    config(['app.election_round' => 2]);
    $this->artisan($replacement)->expectsConfirmation($confirmation, 'no')->assertFailed();
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->has('candidates', 2)
        ->where('candidates', fn ($candidates) => $candidates->pluck('name')->contains("$second->first_name $second->last_name")));
    $this->artisan($replacement)->expectsConfirmation($confirmation, 'yes')->assertSuccessful();
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->has('candidates', 2)
        ->where('candidates', fn ($candidates) => $candidates->pluck('name')->contains("$third->first_name $third->last_name")));
});

it('preserves the selection when a finalist is invalid or repeated', function () {
    $first = Candidate::factory()->create(['last_round' => 2]);
    $second = Candidate::factory()->create(['last_round' => 2]);
    $inactive = Candidate::factory()->inactive()->create();
    foreach ([$first->id, $inactive->id, 99999, 'abc'] as $invalidId) {
        $this->artisan("election:second-round $first->id $invalidId")->assertFailed();
    }
    config(['app.election_round' => 2]);
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->has('candidates', 2));
});

it('limits scores, comparisons and shared ratings to active participants without losing first-round locks', function () {
    $finalist = Candidate::factory()->create(['last_round' => 2, 'last_name' => 'Albert']);
    $otherFinalist = Candidate::factory()->create(['last_round' => 2, 'last_name' => 'Bernard']);
    $kept = Proposal::factory()->for($finalist)->create();
    $excluded = Proposal::factory()->for($kept->theme)->create();
    $token = str_repeat('a', 64);
    $owner = User::factory()->create(['profile_read_token' => $token]);
    $target = User::factory()->create(['allows_comparison' => true]);
    foreach ([$owner, $target] as $profile) {
        ProposalRating::factory()->for($profile)->for($kept)->create(['score' => 3, 'locked_at' => now()]);
        ProposalRating::factory()->for($profile)->for($excluded)->create(['score' => $profile === $owner ? 3 : -3, 'locked_at' => now()]);
    }

    config(['app.election_round' => 2]);
    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $token]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->has('profile.ratings', 1));
    $this->post('/round', ['round' => 1]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->has('profile.ratings', 2));
    $this->post('/round', ['round' => 2]);
    $this->actingAs($owner)->get(route('questionnaires.results', $kept->theme))->assertInertia(fn ($page) => $page
        ->has('answers', 1)->has('candidates', 2)->where('candidates.0.average', 3)->where('candidates.1.average', null));
    $this->get(route('results.global'))->assertInertia(fn ($page) => $page->has('candidates', 2)->where('coverage.total', 1));
    $comparison = route('comparisons.global', ['login' => $target->login]);
    $this->get($comparison)->assertInertia(fn ($page) => $page->where('comparison.total', 1)->where('comparison.affinity', 100));
    $this->artisan("catalogue:status candidate $otherFinalist->id inactive")->assertSuccessful();
    $this->get(route('results.global'))->assertInertia(fn ($page) => $page->has('candidates', 1));
    $this->artisan("catalogue:status candidate $finalist->id inactive")->assertSuccessful();
    $this->get(route('results.global'))->assertInertia(fn ($page) => $page->has('candidates', 0)->where('coverage.total', 0)->where('currentRound', 2));
    $this->artisan("catalogue:status candidate $finalist->id active")->assertSuccessful();
    $this->post('/round', ['round' => 1]);
    $this->get($comparison)->assertInertia(fn ($page) => $page->where('comparison.total', 2)->where('comparison.affinity', 50));
});

it('serves the same favourite with manual membership per round and shared locks for both profiles', function () {
    $sample = QuestionnaireSample::factory()->create();
    $finalist = Candidate::factory()->create(['last_round' => 2]);
    [$common, $firstOnly, $secondOnly] = Proposal::factory()->for($finalist)->count(3)->create();
    $sample->proposals()->attach([$common->id, $firstOnly->id]);
    $sample->proposals()->attach([$common->id, $secondOnly->id], ['round' => 2]);
    $favourite = route('samples.show', $sample);
    $owner = User::factory()->create();
    $this->actingAs($owner)->put(route('samples.rate', [$sample, $common]), ['score' => -2])->assertRedirect($favourite);

    config(['app.election_round' => 2]);
    foreach ([User::factory()->create(), $owner] as $profile) {
        $this->actingAs($profile)->get($favourite)->assertInertia(fn ($page) => $page->has('proposals', 2)
            ->where('proposals.0.id', $common->id)->where('proposals.0.score', $profile === $owner ? -2 : null)
            ->where('proposals.1.id', $secondOnly->id));
    }
    $this->put(route('samples.rate', [$sample, $secondOnly]), ['score' => 3])->assertRedirect($favourite);
    $this->post(route('samples.validate', $sample), ['round' => 2])->assertRedirect(route('samples.index'));
    $this->get(route('samples.results', $sample))->assertInertia(fn ($page) => $page->has('answers', 2));
    $this->post('/round', ['round' => 1]);
    $this->get($favourite)->assertInertia(fn ($page) => $page->has('proposals', 2)
        ->where('proposals.0.locked', true)->where('proposals.1.id', $firstOnly->id)->where('proposals.1.locked', false));
    $this->get(route('samples.index'))->assertInertia(fn ($page) => $page->where('generalThemes.0.questionnaires.0.status', 'En cours'));
    $this->get(route('questionnaires.results', $secondOnly->theme_id))->assertInertia(fn ($page) => $page->where('answers.0.score', 3));
});

it('redirects empty favourites, results and comparisons silently to their catalogue', function (string $catalogue) {
    config(['app.election_round' => 2]);
    $questionnaire = $catalogue === 'samples' ? QuestionnaireSample::factory()->create() : Proposal::factory()->create()->theme;
    $this->actingAs(User::factory()->create());
    foreach (['show', 'results', 'comparison'] as $action) {
        $this->get(route("$catalogue.$action", $questionnaire))
            ->assertRedirect(route("$catalogue.index"))->assertSessionHasNoErrors()->assertSessionMissing('status');
    }
})->with(['samples', 'questionnaires']);

it('reloads a stale tab without locking notes then validates only the current questionnaire', function () {
    config(['app.election_round' => 2]);
    $finalistProposal = Proposal::factory()->for(Candidate::factory()->state(['last_round' => 2]))->create();
    $theme = $finalistProposal->theme;
    $eliminatedProposal = Proposal::factory()->for($theme)->create();
    $this->actingAs(User::factory()->create())->post('/round', ['round' => 1]);
    $this->put(route('questionnaires.rate', [$theme, $finalistProposal]), ['score' => 2]);
    $this->post('/round', ['round' => 2]);
    $this->put(route('questionnaires.rate', [$theme, $eliminatedProposal]), ['score' => 3])->assertNotFound();
    $validate = route('questionnaires.validate', $theme);
    $this->post($validate, ['round' => 1])->assertRedirect(route('questionnaires.show', $theme));
    $this->get(route('questionnaires.show', $theme))->assertInertia(fn ($page) => $page->has('proposals', 1)
        ->where('proposals.0.score', 2)->where('proposals.0.locked', false));
    $this->post($validate, ['round' => 2])->assertRedirect(route('questionnaires.index'));
    $this->get(route('results.theme', $theme->general_theme_id))->assertOk();
    $this->post('/round', ['round' => 1]);
    $this->get(route('results.theme', $theme->general_theme_id))->assertForbidden();
    $this->get(route('questionnaires.show', $theme))->assertInertia(fn ($page) => $page->has('proposals', 2)
        ->where('proposals.0.locked', true)->where('proposals.1.score', null));
});
