<?php

use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\QuestionnaireSample;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

it('restores candidate ratings without reactivating individually withdrawn proposals', function () {
    $token = str_repeat('a', 64);
    $owner = User::factory()->create(['profile_read_token' => $token]);
    $proposal = Proposal::factory()->create();
    $withdrawn = Proposal::factory()->for($proposal->candidate)->for($proposal->theme)->create();
    foreach ([$proposal, $withdrawn] as $ratedProposal) {
        ProposalRating::factory()->for($owner)->for($ratedProposal)->create(['score' => 2, 'locked_at' => now()]);
    }
    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $token]);
    $this->actingAs($owner);

    $this->artisan("catalogue:status proposal {$withdrawn->id} inactive")->assertSuccessful();
    $this->artisan("catalogue:status candidate {$proposal->candidate_id} inactive")->assertSuccessful();
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page->has('ratings', 0));
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page->has('profile.ratings', 0));
    $this->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'Hors périmètre'));

    $this->artisan("catalogue:status candidate {$proposal->candidate_id} active")->assertSuccessful();
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->has('ratings', 1)->where('ratings.0.text', $proposal->text));
    $this->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'Terminé'));
    $this->artisan("catalogue:status proposal {$withdrawn->id} active")->assertSuccessful();
    $this->get(route('questionnaires.show', $proposal->theme_id))->assertInertia(fn ($page) => $page
        ->has('proposals', 2)->where('proposals.1.score', 2)->where('proposals.1.locked', true));
});

it('adds a proposal to its theme without changing the manually selected sample', function () {
    $owner = User::factory()->create();
    $proposal = Proposal::factory()->create();
    $sample = QuestionnaireSample::factory()->create();
    $sample->proposals()->attach($proposal);
    ProposalRating::factory()->for($owner)->for($proposal)->create(['locked_at' => now()]);

    $this->artisan('catalogue:add', [
        'candidate' => $proposal->candidate_id, 'theme' => $proposal->theme_id,
        'text' => 'Nouvelle proposition', 'source_title' => 'Programme', 'source_url' => 'https://example.org/programme',
    ])->assertSuccessful();

    $this->actingAs($owner)->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'En cours')
        ->where('generalThemes.0.questionnaires.0.activeProposalCount', 2));
    $this->get(route('questionnaires.results', $proposal->theme_id))->assertForbidden();
    $this->get(route('results.theme', $proposal->theme->general_theme_id))->assertForbidden();
    $this->get(route('samples.results', $sample))->assertInertia(fn ($page) => $page->has('answers', 1));
});

it('corrects text and source without invalidating existing answers or open forms', function () {
    $owner = User::factory()->create();
    $proposal = Proposal::factory()->create();
    ProposalRating::factory()->for($owner)->for($proposal)->create(['score' => -2, 'locked_at' => now()]);
    $draft = ProposalRating::factory()->for($proposal)->create(['score' => 1]);

    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => 'correct',
        '--text' => 'Texte corrigé', '--source-url' => 'https://example.org/correction',
    ])->assertSuccessful();

    $this->actingAs($owner)->get(route('questionnaires.results', $proposal->theme_id))->assertInertia(fn ($page) => $page
        ->where('answers.0.text', 'Texte corrigé')->where('answers.0.sourceUrl', 'https://example.org/correction')
        ->where('answers.0.score', -2));
    $this->assertModelExists($draft);
    $this->actingAs($draft->user)->put(route('questionnaires.rate', [$proposal->theme_id, $proposal]), ['score' => 3])
        ->assertSessionHasNoErrors();
    expect($draft->refresh()->score)->toBe(3);
});

it('previews the impact and leaves the catalogue intact when a rewrite is refused', function () {
    $proposal = Proposal::factory()->create(['text' => 'Texte initial']);
    $sample = QuestionnaireSample::factory()->create();
    $sample->proposals()->attach($proposal);
    $sample->proposals()->attach($proposal, ['round' => 2]);
    $rating = ProposalRating::factory()->for($proposal)->create(['locked_at' => now()]);

    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => 'rewrite', '--text' => 'Nouveau texte'])
        ->expectsOutputToContain('Texte initial')->expectsOutputToContain('Nouveau texte')
        ->expectsOutputToContain('Notes à supprimer : 1')->expectsOutputToContain('Questionnaires concernés : 2')
        ->expectsConfirmation('Supprimer définitivement ces notes ?', 'no')->assertFailed();

    expect($proposal->refresh()->text)->toBe('Texte initial');
    $this->assertModelExists($rating);
});

it('permanently clears only the rewritten proposal even while inactive', function () {
    $proposal = Proposal::factory()->inactive()->create();
    $lockedRating = ProposalRating::factory()->for($proposal)->create(['locked_at' => now()]);
    $draft = ProposalRating::factory()->for($proposal)->create();
    $otherRating = ProposalRating::factory()->for($lockedRating->user)->create(['locked_at' => now()]);

    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => 'rewrite',
        '--text' => 'Nouvelle mesure', '--force' => true])->assertSuccessful();
    $this->artisan("catalogue:status proposal {$proposal->id} active")->assertSuccessful();

    $this->assertModelMissing($lockedRating);
    $this->assertModelMissing($draft);
    $this->assertModelExists($otherRating);
    $this->actingAs($lockedRating->user)->get(route('questionnaires.show', $proposal->theme_id))
        ->assertInertia(fn ($page) => $page->where('proposals.0', [
            'id' => $proposal->id, 'text' => 'Nouvelle mesure', 'score' => null, 'locked' => false,
        ]));
});

it('discards stale scores but saves unaffected answers and blocks stale validation', function () {
    $owner = User::factory()->create();
    $proposal = Proposal::factory()->create();
    $unchanged = Proposal::factory()->for($proposal->theme)->create();
    $sample = QuestionnaireSample::factory()->create();
    $sample->proposals()->attach($proposal);
    ProposalRating::factory()->for($owner)->for($proposal)->create(['locked_at' => now()]);
    $this->actingAs($owner)->get(route('samples.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.activeProposalCount', 1)
        ->where('generalThemes.0.questionnaires.0.rated', 1)
        ->where('generalThemes.0.questionnaires.0.status', 'Terminé'));
    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => 'rewrite',
        '--text' => 'Mesure révisée', '--force' => true])->assertSuccessful();

    $this->get(route('samples.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.activeProposalCount', 1)
        ->where('generalThemes.0.questionnaires.0.rated', 0)
        ->where('generalThemes.0.questionnaires.0.status', 'À faire'));
    $this->put(route('questionnaires.rate_batch', $proposal->theme_id), ['answers' => [
        ['proposal_id' => $proposal->id, 'score' => -3],
        ['proposal_id' => $unchanged->id, 'score' => 0],
    ]])->assertSessionHas('catalogueChanged', true);
    $this->put(route('samples.rate', [$sample, $proposal]), ['score' => 3])
        ->assertSessionHas('catalogueChanged', true);
    $this->post(route('questionnaires.validate', $proposal->theme_id), ['round' => 1])->assertSessionHas('catalogueChanged', true);
    $this->get(route('questionnaires.show', $proposal->theme_id))->assertInertia(fn ($page) => $page
        ->where('catalogueChanged', true)->where('proposals.0.score', null)
        ->where('proposals.1.score', 0)->where('proposals.1.locked', false));
});

it('restores results and comparisons after revalidating the shared answer from a sample', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $proposal = Proposal::factory()->create();
    $other = Proposal::factory()->for($proposal->theme)->create();
    $sample = QuestionnaireSample::factory()->create();
    $sample->proposals()->attach($proposal);
    foreach ([$owner, $target] as $profile) {
        foreach ([$proposal, $other] as $ratedProposal) {
            ProposalRating::factory()->for($profile)->for($ratedProposal)->create(['locked_at' => now()]);
        }
    }
    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => 'rewrite', '--text' => 'Texte révisé'])
        ->expectsConfirmation('Supprimer définitivement ces notes ?', 'yes')->assertSuccessful();

    $themeComparison = route('comparisons.theme', [$proposal->theme->general_theme_id, 'login' => $target->login]);
    $this->actingAs($owner)->get($themeComparison)->assertInertia(fn ($page) => $page->where('comparison', null));
    $this->get(route('comparisons.global', ['login' => $target->login]))->assertInertia(fn ($page) => $page
        ->where('comparison.total', 1));
    $this->get(route('results.global'))->assertInertia(fn ($page) => $page->where('coverage.locked', 1));
    $this->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'En cours'));

    foreach ([$target, $owner] as $profile) {
        $response = $this->actingAs($profile)->get(route('samples.show', $sample));
        $contentChanges = $response->inertiaProps('contentChanges');
        $this->put(route('samples.rate_batch', $sample), [
            'contentChanges' => $contentChanges, 'answers' => [['proposal_id' => $proposal->id, 'score' => -2]],
        ])->assertSessionMissing('catalogueChanged');
        $this->post(route('samples.validate', $sample), ['round' => 1, 'contentChanges' => $contentChanges])
            ->assertRedirect(route('samples.index'));
    }
    $this->get(route('questionnaires.results', $proposal->theme_id))->assertOk();
    $this->get($themeComparison)->assertInertia(fn ($page) => $page->where('comparison.total', 2));
});

it('warns about a changed proposal when saving a different individual answer', function () {
    $changedProposal = Proposal::factory()->create();
    $unchangedProposal = Proposal::factory()->for($changedProposal->theme)->create();
    $owner = User::factory()->create();
    $this->actingAs($owner)->get(route('questionnaires.show', $changedProposal->theme_id))->assertOk();
    $this->artisan('catalogue:edit', ['proposal' => $changedProposal->id, 'action' => 'rewrite',
        '--text' => 'Nouveau contenu'])->assertSuccessful();

    $this->put(route('questionnaires.rate', [$unchangedProposal->theme_id, $unchangedProposal]), ['score' => 1])
        ->assertSessionHas('catalogueChanged', true);
    $this->get(route('questionnaires.show', $changedProposal->theme_id))->assertInertia(fn ($page) => $page
        ->where('proposals.0.score', null)->where('proposals.1.score', 1));
});

it('rejects a previously displayed text after a second rewrite', function () {
    $proposal = Proposal::factory()->create();
    $owner = User::factory()->create();
    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => 'rewrite',
        '--text' => 'Première réécriture'])->assertSuccessful();
    $evaluation = route('questionnaires.show', $proposal->theme_id);
    $previousChanges = $this->actingAs($owner)->get($evaluation)->inertiaProps('contentChanges');
    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => 'rewrite',
        '--text' => 'Deuxième réécriture'])->assertSuccessful();

    $this->put(route('questionnaires.rate', [$proposal->theme_id, $proposal]), [
        'score' => -2, 'contentChanges' => $previousChanges,
    ])->assertSessionHas('catalogueChanged', true);
    $this->get($evaluation)->assertInertia(fn ($page) => $page
        ->where('proposals.0.text', 'Deuxième réécriture')->where('proposals.0.score', null));
});

it('refuses to delete ratings for an identical rewrite or an unknown action', function (string $action) {
    $proposal = Proposal::factory()->create();
    $rating = ProposalRating::factory()->for($proposal)->create();

    $this->artisan('catalogue:edit', ['proposal' => $proposal->id, 'action' => $action,
        '--text' => $proposal->text, '--force' => true])->assertExitCode(2);

    $this->assertModelExists($rating);
})->with(['rewrite', 'unknown']);

it('rejects invalid catalogue input without changing the existing proposal', function () {
    $proposal = Proposal::factory()->create();
    $this->artisan("catalogue:status proposal {$proposal->id} unknown")->assertExitCode(2);
    $this->artisan('catalogue:add', [
        'candidate' => $proposal->candidate_id, 'theme' => $proposal->theme_id,
        'text' => 'Proposition', 'source_title' => 'Source', 'source_url' => 'adresse invalide',
    ])->assertExitCode(2);

    $this->assertDatabaseCount('proposals', 1);
    expect($proposal->refresh()->is_active)->toBeTrue();
});

it('cancels a rewrite when a rating arrives after the impact preview', function () {
    $proposal = Proposal::factory()->create();
    $output = new class($proposal) extends BufferedOutput
    {
        public function __construct(private Proposal $proposal)
        {
            parent::__construct();
        }

        protected function doWrite(string $message, bool $newline): void
        {
            parent::doWrite($message, $newline);
            if (str_contains($message, 'Notes à supprimer : 0')) {
                ProposalRating::factory()->for($this->proposal)->create();
            }
        }
    };

    $exitCode = Artisan::call('catalogue:edit', ['proposal' => $proposal->id,
        'action' => 'rewrite', '--text' => 'Mesure modifiée'], $output);

    expect($exitCode)->toBe(1);
    expect($proposal->fresh()->text)->toBe($proposal->text);
    $this->assertDatabaseCount('proposal_ratings', 1);
});
