<?php

use App\Models\Candidate;
use App\Models\GeneralTheme;
use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\Theme;
use App\Models\User;

it('compares only common locked answers across unfinished questionnaires globally', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $candidate = Candidate::factory()->create();
    $firstTheme = Theme::factory()->create();
    $secondTheme = Theme::factory()->create();
    $agreement = Proposal::factory()->for($candidate)->for($firstTheme)->create();
    $opposition = Proposal::factory()->for($candidate)->for($secondTheme)->create();
    $ownerDraft = Proposal::factory()->for($firstTheme)->create();
    $targetDraft = Proposal::factory()->for($secondTheme)->create();
    $withdrawn = Proposal::factory()->inactive()->create();
    $inactiveCandidateProposal = Proposal::factory()->for(Candidate::factory()->inactive())->create();

    foreach ([$agreement, $opposition, $ownerDraft, $targetDraft, $withdrawn, $inactiveCandidateProposal] as $proposal) {
        ProposalRating::factory()->for($owner)->for($proposal)->create([
            'score' => 3, 'locked_at' => $proposal === $ownerDraft ? null : now(),
        ]);
        ProposalRating::factory()->for($target)->for($proposal)->create([
            'score' => $proposal === $opposition ? -3 : 3, 'locked_at' => $proposal === $targetDraft ? null : now(),
        ]);
    }

    $this->actingAs($owner)->get(route('comparisons.global', ['login' => $target->login]))
        ->assertOk()->assertInertia(fn ($page) => $page
        ->where('comparison.total', 2)->where('comparison.activeTotal', 4)
        ->where('comparison.affinity', 50)->where('comparison.concordance', 50)
        ->where('comparison.opposition', 50)->where('comparison.divergentNeutrality', 0)
        ->has('comparison.candidates', 1)->where('comparison.candidates.0.0.average', 3)
        ->where('comparison.candidates.0.1.average', 0)->where('comparison.candidates.0.1.negative', 1)
        ->where('comparison.agreements', [['text' => $agreement->text, 'distance' => 0]])
        ->where('comparison.disagreements', [['text' => $opposition->text, 'distance' => 6]])
        ->missing('comparison.answers'));
});

it('withholds a grand theme until both profiles validate every active questionnaire', function (bool $ownerFinished) {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $generalTheme = GeneralTheme::factory()->create();
    $firstQuestionnaire = Theme::factory()->for($generalTheme)->create();
    $secondQuestionnaire = Theme::factory()->for($generalTheme)->create();
    $firstProposal = Proposal::factory()->for($firstQuestionnaire)->create();
    $secondProposal = Proposal::factory()->for($secondQuestionnaire)->create();
    foreach ([$owner, $target] as $profile) {
        ProposalRating::factory()->for($profile)->for($firstProposal)->create(['locked_at' => now()]);
    }
    ProposalRating::factory()->for($ownerFinished ? $owner : $target)->for($secondProposal)->create(['locked_at' => now()]);

    $this->actingAs($owner)->get(route('comparisons.theme', [$generalTheme, 'login' => $target->login]))
        ->assertOk()->assertInertia(fn ($page) => $page->where('comparison', null)
        ->where('message', 'Les deux profils doivent avoir validé tous les questionnaires actifs de ce grand thème.'));
})->with(['owner unfinished' => false, 'target unfinished' => true]);

it('ranks candidates separately for both profiles across the selected grand theme only', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $generalTheme = GeneralTheme::factory()->create();
    $firstCandidate = Candidate::factory()->create(['first_name' => 'Camille', 'last_name' => 'Martin']);
    $secondCandidate = Candidate::factory()->create(['first_name' => 'Alex', 'last_name' => 'Dupont']);
    $proposalTexts = [];
    foreach ([$firstCandidate, $secondCandidate] as $candidate) {
        $questionnaire = Theme::factory()->for($generalTheme)->create();
        $proposal = Proposal::factory()->for($questionnaire)->for($candidate)->create();
        $proposalTexts[] = $proposal->text;
        $ownerScore = $candidate === $firstCandidate ? 3 : 0;
        ProposalRating::factory()->for($owner)->for($proposal)->create(['locked_at' => now(), 'score' => $ownerScore]);
        ProposalRating::factory()->for($target)->for($proposal)->create(['locked_at' => now(), 'score' => -$ownerScore]);
    }
    Proposal::factory()->create();
    Proposal::factory()->for(Theme::factory()->for($generalTheme)->state(['is_active' => false]))->create();
    Proposal::factory()->inactive()->for(Theme::factory()->for($generalTheme))->create();

    $this->actingAs($owner)->get(route('comparisons.theme', [$generalTheme, 'login' => $target->login]))
        ->assertOk()->assertInertia(fn ($page) => $page
        ->where('generalTheme.id', $generalTheme->id)->where('comparison.total', 2)
        ->where('comparison.affinity', 50)->where('comparison.podiums', [
            ['Camille Martin', 'Alex Dupont'], ['Alex Dupont', 'Camille Martin'],
        ])
        ->where('comparison.agreements', [['text' => $proposalTexts[1], 'distance' => 0]])
        ->where('comparison.disagreements', [['text' => $proposalTexts[0], 'distance' => 6]])
        ->missing('comparison.answers'));
});

it('offers only validated grand themes to a guest and rechecks both permissions', function (bool $global) {
    $token = str_repeat('b', 64);
    $owner = User::factory()->create(['profile_read_token' => $token]);
    $target = User::factory()->create(['allows_comparison' => true]);
    $proposal = Proposal::factory()->create();
    $generalTheme = $proposal->theme->generalTheme;
    Proposal::factory()->create();
    foreach ([$owner, $target] as $profile) {
        ProposalRating::factory()->for($profile)->for($proposal)->create(['locked_at' => now()]);
    }
    $parameters = ['shared' => 1, 'login' => $target->login];
    $url = $global ? route('comparisons.global', $parameters) : route('comparisons.theme', [$generalTheme, ...$parameters]);

    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $token]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page
        ->has('profile.generalThemes', 1)->where('profile.generalThemes.0.id', $generalTheme->id));
    $this->get($url)->assertInertia(fn ($page) => $page->where('origin', $owner->login)
        ->hasFlash('comparisonChecked', true)->where('comparison.total', 1));
    $target->update(['allows_comparison' => false]);
    $this->get($url)->assertInertia(fn ($page) => $page->where('comparison', null)
        ->where('message', 'Ce profil n’autorise pas les comparaisons'));
    $owner->forceFill(['profile_read_token' => null])->save();
    $this->get($url)->assertRedirect(route('shared-profile.show'));
})->with(['global' => true, 'grand theme' => false]);

it('excludes unavailable grand themes from comparisons', function (bool $active) {
    $generalTheme = GeneralTheme::factory()->create(['is_active' => $active]);
    $target = User::factory()->create(['allows_comparison' => true]);
    if (! $active) {
        Proposal::factory()->for(Theme::factory()->for($generalTheme))->create();
    }

    $this->actingAs(User::factory()->create())
        ->get(route('comparisons.theme', [$generalTheme, 'login' => $target->login]))
        ->assertNotFound();
})->with(['empty' => true, 'inactive' => false]);

it('refuses a global comparison without a common locked proposal', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    ProposalRating::factory()->for($owner)->create(['locked_at' => now()]);
    ProposalRating::factory()->for($target)->create(['locked_at' => now()]);
    $url = route('comparisons.global', ['login' => $target->login]);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($owner)->get($url)->assertInertia(fn ($page) => $page
        ->where('comparison', null)->where('message', 'Aucune proposition verrouillée en commun.'));
});

it('identifies the grand theme to compare from its results page', function () {
    $owner = User::factory()->create();
    $proposal = Proposal::factory()->create();
    ProposalRating::factory()->for($owner)->for($proposal)->create(['locked_at' => now()]);
    $generalTheme = $proposal->theme->generalTheme;

    $this->actingAs($owner)->get(route('results.theme', $generalTheme))
        ->assertInertia(fn ($page) => $page->where('generalThemeId', $generalTheme->id));
});
