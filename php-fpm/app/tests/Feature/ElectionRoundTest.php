<?php

use App\Models\Candidate;
use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\QuestionnaireSample;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

it('opens the configured round for existing sessions and remembers only an available explicit choice', function () {
    config(['app.election_round' => 1]);
    $this->get('/')->assertInertia(fn ($page) => $page->where('availableRound', 1)->where('currentRound', 1));
    $this->post(route('round.update'), ['round' => 2])->assertSessionHasErrors('round');

    config(['app.election_round' => 2]);
    $this->get('/')->assertInertia(fn ($page) => $page->where('availableRound', 2)->where('currentRound', 2));
    $this->post(route('round.update'), ['round' => 1])->assertRedirect(route('home'));
    $this->post(route('round.update'), ['round' => 3])->assertSessionHasErrors('round');
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->where('currentRound', 1));
    $this->post(route('round.update'), ['round' => 2])->assertRedirect(route('home'));
    $this->get('/')->assertInertia(fn ($page) => $page->where('currentRound', 2));
});

it('replaces the finalists only after confirmation and leaves opening to configuration', function () {
    [$firstCandidate, $secondCandidate, $replacementCandidate] = Candidate::factory()->count(3)->create();
    $selectionCommand = "election:second-round $firstCandidate->id $secondCandidate->id";
    $replacementCommand = "election:second-round $firstCandidate->id $replacementCandidate->id";
    $confirmation = 'Confirmer ces deux finalistes ?';
    $this->artisan($selectionCommand)->expectsOutputToContain("$firstCandidate->first_name $firstCandidate->last_name")
        ->expectsOutputToContain("$secondCandidate->first_name $secondCandidate->last_name")->expectsConfirmation($confirmation, 'yes')->assertSuccessful();
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->where('availableRound', 1)->has('candidates', 3));
    config(['app.election_round' => 2]);
    $this->artisan($replacementCommand)->expectsConfirmation($confirmation, 'no')->assertFailed();
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->has('candidates', 2)
        ->where('candidates', fn ($candidates) => $candidates->pluck('name')->contains("$secondCandidate->first_name $secondCandidate->last_name")));
    $this->artisan($replacementCommand)->expectsConfirmation($confirmation, 'yes')->assertSuccessful();
    $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->has('candidates', 2)
        ->where('candidates', fn ($candidates) => $candidates->pluck('name')->contains("$replacementCandidate->first_name $replacementCandidate->last_name")));
});

it('preserves the selection when a finalist is invalid or repeated', function () {
    $firstCandidate = Candidate::factory()->create(['last_round' => 2, 'last_name' => 'Albert']);
    $secondCandidate = Candidate::factory()->create(['last_round' => 2, 'last_name' => 'Bernard']);
    $inactiveCandidate = Candidate::factory()->inactive()->create();
    config(['app.election_round' => 2]);
    foreach ([$firstCandidate->id, $inactiveCandidate->id, 99999, 'abc'] as $invalidId) {
        $this->artisan("election:second-round $firstCandidate->id $invalidId")->assertFailed();
        $this->get(route('candidates.index'))->assertInertia(fn ($page) => $page->has('candidates', 2)
            ->where('candidates.0.name', "$firstCandidate->first_name $firstCandidate->last_name")
            ->where('candidates.1.name', "$secondCandidate->first_name $secondCandidate->last_name"));
    }
});

it('limits scores, comparisons and shared ratings to active participants without losing first-round locks', function () {
    $finalist = Candidate::factory()->create(['last_round' => 2, 'last_name' => 'Albert']);
    $otherFinalist = Candidate::factory()->create(['last_round' => 2, 'last_name' => 'Bernard']);
    $finalistProposal = Proposal::factory()->for($finalist)->create();
    $eliminatedProposal = Proposal::factory()->for($finalistProposal->theme)->create();
    $token = str_repeat('a', 64);
    $owner = User::factory()->create(['profile_read_token' => $token]);
    $target = User::factory()->create(['allows_comparison' => true]);
    foreach ([$owner, $target] as $profile) {
        ProposalRating::factory()->for($profile)->for($finalistProposal)->create(['score' => 3, 'locked_at' => now()]);
        ProposalRating::factory()->for($profile)->for($eliminatedProposal)->create(['score' => $profile === $owner ? 3 : -3, 'locked_at' => now()]);
    }

    config(['app.election_round' => 2]);
    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $token]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->has('profile.ratings', 1));
    $this->post(route('round.update'), ['round' => 1]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->has('profile.ratings', 2));
    $this->post(route('round.update'), ['round' => 2]);
    $this->actingAs($owner)->get(route('questionnaires.results', $finalistProposal->theme))->assertInertia(fn ($page) => $page
        ->has('answers', 1)->has('candidates', 2)->where('candidates.0.average', 3)->where('candidates.1.average', null));
    $this->get(route('results.global'))->assertInertia(fn ($page) => $page->has('candidates', 2)->where('coverage.total', 1));
    $comparison = route('comparisons.global', ['login' => $target->login]);
    $this->get($comparison)->assertInertia(fn ($page) => $page->where('comparison.total', 1)->where('comparison.affinity', 100));
    $this->artisan("catalogue:status candidate $otherFinalist->id inactive")->assertSuccessful();
    $this->get(route('results.global'))->assertInertia(fn ($page) => $page->has('candidates', 1));
    $this->artisan("catalogue:status candidate $finalist->id inactive")->assertSuccessful();
    $this->get(route('results.global'))->assertInertia(fn ($page) => $page->has('candidates', 0)->where('coverage.total', 0)->where('currentRound', 2));
    $this->artisan("catalogue:status candidate $finalist->id active")->assertSuccessful();
    $this->post(route('round.update'), ['round' => 1]);
    $this->get($comparison)->assertInertia(fn ($page) => $page->where('comparison.total', 2)->where('comparison.affinity', 50));
});

it('serves the same favourite with manual membership per round and shared locks for both profiles', function () {
    $sample = QuestionnaireSample::factory()->create();
    $finalist = Candidate::factory()->create(['last_round' => 2]);
    [$sharedProposal, $firstRoundProposal, $secondRoundProposal] = Proposal::factory()->for($finalist)->count(3)->create();
    $sample->proposals()->attach([$sharedProposal->id, $firstRoundProposal->id]);
    $sample->proposals()->attach([$sharedProposal->id, $secondRoundProposal->id], ['round' => 2]);
    $favourite = route('samples.show', $sample);
    $owner = User::factory()->create();
    $this->actingAs($owner)->put(route('samples.rate', [$sample, $sharedProposal]), ['score' => -2])->assertRedirect($favourite);

    config(['app.election_round' => 2]);
    foreach ([User::factory()->create(), $owner] as $profile) {
        $this->actingAs($profile)->get($favourite)->assertInertia(fn ($page) => $page->has('proposals', 2)
            ->where('proposals.0.id', $sharedProposal->id)->where('proposals.0.score', $profile === $owner ? -2 : null)
            ->where('proposals.1.id', $secondRoundProposal->id));
    }
    $this->put(route('samples.rate', [$sample, $secondRoundProposal]), ['score' => 3])->assertRedirect($favourite);
    $this->post(route('samples.validate', $sample), ['round' => 2])->assertRedirect(route('samples.index'));
    $this->get(route('samples.results', $sample))->assertInertia(fn ($page) => $page->has('answers', 2));
    $this->post(route('round.update'), ['round' => 1]);
    $this->get($favourite)->assertInertia(fn ($page) => $page->has('proposals', 2)
        ->where('proposals.0.locked', true)->where('proposals.1.id', $firstRoundProposal->id)->where('proposals.1.locked', false));
    $this->get(route('samples.index'))->assertInertia(fn ($page) => $page->where('generalThemes.0.questionnaires.0.status', 'En cours'));
    $this->get(route('questionnaires.results', $secondRoundProposal->theme_id))->assertInertia(fn ($page) => $page->where('answers.0.score', 3));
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
    $this->actingAs(User::factory()->create())->post(route('round.update'), ['round' => 1]);
    $this->put(route('questionnaires.rate', [$theme, $finalistProposal]), ['score' => 2]);
    $this->post(route('round.update'), ['round' => 2]);
    $this->put(route('questionnaires.rate', [$theme, $eliminatedProposal]), ['score' => 3])->assertNotFound();
    $validationUrl = route('questionnaires.validate', $theme);
    $this->post($validationUrl, ['round' => 1])->assertRedirect(route('questionnaires.show', $theme));
    $this->get(route('questionnaires.show', $theme))->assertInertia(fn ($page) => $page->has('proposals', 1)
        ->where('proposals.0.score', 2)->where('proposals.0.locked', false));
    $this->post($validationUrl, ['round' => 2])->assertRedirect(route('questionnaires.index'));
    $this->get(route('results.theme', $theme->general_theme_id))->assertOk();
    $this->post(route('round.update'), ['round' => 1]);
    $this->get(route('results.theme', $theme->general_theme_id))->assertForbidden();
    $this->get(route('questionnaires.show', $theme))->assertInertia(fn ($page) => $page->has('proposals', 2)
        ->where('proposals.0.locked', true)->where('proposals.1.score', null));
});

it('retains an explicit first round choice across opening and rejects boolean selections', function () {
    $this->post(route('round.update'), ['round' => 1])->assertRedirect(route('home'));
    config(['app.election_round' => 2]);
    $this->get('/')->assertInertia(fn ($page) => $page->where('currentRound', 1));
    $this->post(route('round.update'), ['round' => 2]);
    $this->postJson(route('round.update'), ['round' => true])->assertJsonValidationErrors('round');
    $this->get('/')->assertInertia(fn ($page) => $page->where('currentRound', 2));
});

it('keeps the previous finalists if a proposed candidate is withdrawn during confirmation', function () {
    [$firstFinalist, $secondFinalist] = Candidate::factory()->count(2)->create(['last_round' => 2]);
    $replacement = Candidate::factory()->create();
    $output = new class($replacement) extends BufferedOutput
    {
        public function __construct(private Candidate $replacement)
        {
            parent::__construct();
        }

        protected function doWrite(string $message, bool $newline): void
        {
            parent::doWrite($message, $newline);
            if (str_contains($message, 'Confirmer ces deux finalistes')) {
                $this->replacement->is_active = false;
                $this->replacement->save();
            }
        }
    };
    $input = new ArrayInput(['firstCandidate' => $firstFinalist->id, 'secondCandidate' => $replacement->id]);
    $confirmation = fopen('php://memory', 'r+');
    fwrite($confirmation, "yes\n");
    rewind($confirmation);
    $input->setStream($confirmation);
    $exitCode = Artisan::all()['election:second-round']->run($input, $output);
    fclose($confirmation);

    expect($exitCode)->toBe(1);
    expect($secondFinalist->refresh()->last_round)->toBe(2);
});

it('preserves first-round validation and comparisons when the second-round selection changes', function () {
    [$retainedCandidate, $initialOpponent, $newOpponent] = Candidate::factory()->count(3)->create();
    $proposal = Proposal::factory()->for($retainedCandidate)->create();
    $theme = $proposal->theme;
    $sample = QuestionnaireSample::factory()->create();
    $sample->proposals()->attach($proposal, ['round' => 2]);
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    foreach ([$target, $owner] as $profile) {
        $this->actingAs($profile)->put(route('questionnaires.rate', [$theme, $proposal]), ['score' => 2]);
        $this->post(route('questionnaires.validate', $theme), ['round' => 1])->assertRedirect(route('questionnaires.index'));
    }
    foreach ([$initialOpponent, $newOpponent] as $opponent) {
        $this->artisan("election:second-round $retainedCandidate->id $opponent->id")
            ->expectsConfirmation('Confirmer ces deux finalistes ?', 'yes')->assertSuccessful();
        config(['app.election_round' => 2]);
        $this->get(route('samples.index'))->assertInertia(fn ($page) => $page->where('generalThemes.0.questionnaires.0.status', 'Terminé'));
        $this->get(route('samples.show', $sample))->assertInertia(fn ($page) => $page
            ->where('proposals.0.score', 2)->where('proposals.0.locked', true));
        $this->get(route('samples.comparison', [$sample, 'login' => $target->login]))
            ->assertInertia(fn ($page) => $page->where('comparison.affinity', 100));
        $this->get(route('comparisons.theme', [$theme->general_theme_id, 'login' => $target->login]))
            ->assertInertia(fn ($page) => $page->where('comparison.total', 1));
    }
});
