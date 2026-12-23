<?php

use App\Models\Candidate;
use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Models\User;

it('compares locked answers and candidate affinities within the active questionnaire', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['login' => 'alex', 'allows_comparison' => true]);
    $theme = Theme::factory()->create();
    $candidate = Candidate::factory()->create();
    foreach ([[3, -3], [0, 0], [-1, -2], [0, 2]] as [$first, $second]) {
        $proposal = Proposal::factory()->for($theme)->for($candidate)->create();
        ProposalRating::factory()->for($owner)->for($proposal)->create(['score' => $first, 'locked_at' => now()]);
        ProposalRating::factory()->for($target)->for($proposal)->create(['score' => $second, 'locked_at' => now()]);
    }
    Proposal::factory()->inactive()->for($theme)->create();
    Proposal::factory()->for($theme)->for(Candidate::factory()->inactive())->create();
    Proposal::factory()->for($candidate)->create();

    $this->actingAs($owner)->get(route('questionnaires.comparison', [$theme, 'login' => 'Alex']))
        ->assertOk()->assertInertia(fn ($page) => $page->component('public/questionnaire-comparison')
        ->where('origin', $owner->login)->where('login', 'alex')
        ->hasFlash('comparisonChecked', true)
        ->where('comparison.affinity', 62.5)->where('comparison.concordance', 50)
        ->where('comparison.opposition', 25)->where('comparison.divergentNeutrality', 25)
        ->has('comparison.answers', 4)->where('comparison.answers.0.scores', [3, -3])
        ->where('comparison.answers.3.text', $proposal->text)
        ->has('comparison.candidates', 1)->where('comparison.candidates.0.0.average', 0.5)
        ->where('comparison.candidates.0.1.average', -0.75)
        ->where('comparison.candidates.0.1.negative', 2));
});

it('rechecks the current login and comparison consent on each visit', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $proposal = Proposal::factory()->create();
    foreach ([$owner, $target] as $user) {
        ProposalRating::factory()->for($user)->for($proposal)->create(['locked_at' => now()]);
    }
    $url = route('questionnaires.comparison', [$proposal->theme_id, 'login' => $target->login]);

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($owner)->get($url)->assertInertia(fn ($page) => $page->has('comparison.answers', 1));
    $target->update(['allows_comparison' => false]);
    $this->get($url)->assertInertia(fn ($page) => $page
        ->where('message', 'Ce profil n’autorise pas les comparaisons')->where('comparison', null));
    $target->update(['login' => 'nouveau']);
    $this->get($url)->assertInertia(fn ($page) => $page
        ->where('message', 'Utilisateur inconnu')->where('comparison', null));
});

it('withholds all results unless both profiles have locked every active answer', function (bool $originLocked) {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $proposal = Proposal::factory()->create();
    ProposalRating::factory()->for($owner)->for($proposal)->create(['locked_at' => $originLocked ? now() : null]);
    ProposalRating::factory()->for($target)->for($proposal)->create(['locked_at' => $originLocked ? null : now()]);

    $this->actingAs($owner)->get(route('questionnaires.comparison', [$proposal->theme_id, 'login' => $target->login]))
        ->assertInertia(fn ($page) => $page->where('comparison', null)
            ->where('message', 'Les deux profils doivent avoir validé ce questionnaire.'));
})->with(['origin still editing' => false, 'target still editing' => true]);

it('limits each distance extreme to three ties without filling from other distances', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $theme = Theme::factory()->create();
    $ids = [];
    foreach ([1, 1, 1, 1, 2, 3] as $score) {
        $proposal = Proposal::factory()->for($theme)->create();
        $ids[] = $proposal->id;
        ProposalRating::factory()->for($owner)->for($proposal)->create(['score' => 0, 'locked_at' => now()]);
        ProposalRating::factory()->for($target)->for($proposal)->create(['score' => $score, 'locked_at' => now()]);
    }

    $this->actingAs($owner)->get(route('questionnaires.comparison', [$theme, 'login' => $target->login]))
        ->assertInertia(fn ($page) => $page->where('comparison.agreements', [$ids[0], $ids[1], $ids[2]])
            ->where('comparison.disagreements', [$ids[5]]));
});

it('compares a shared sample as a guest only while the token is valid', function () {
    $token = str_repeat('a', 64);
    $owner = User::factory()->create(['profile_read_token' => $token]);
    $target = User::factory()->create(['allows_comparison' => true]);
    $sample = QuestionnaireSample::factory()->create();
    $proposal = Proposal::factory()->create();
    $sample->proposals()->attach($proposal);
    $unfinished = QuestionnaireSample::factory()->create();
    $unfinished->proposals()->attach([$proposal->id, Proposal::factory()->create()->id]);
    foreach ([$owner, $target] as $user) {
        ProposalRating::factory()->for($user)->for($proposal)->create(['locked_at' => now()]);
    }
    $url = route('samples.comparison', [$sample, 'shared' => 1, 'login' => $target->login]);

    $this->post(route('shared-profile.store'), ['login' => $owner->login, 'token' => $token]);
    $this->get(route('shared-profile.show'))->assertInertia(fn ($page) => $page
        ->has('profile.samples', 1)->where('profile.samples.0.id', $sample->id)->where('profile.themes.0.id', $proposal->theme_id));
    $this->get($url)->assertInertia(fn ($page) => $page->where('origin', $owner->login)
        ->where('transversal', true)->has('comparison.answers', 1));
    $owner->forceFill(['profile_read_token' => null])->save();
    $this->actingAs($target)->get($url)->assertRedirect(route('shared-profile.show'));
});

it('keeps the three displayed rates at a combined 100 percent for thirds', function () {
    $owner = User::factory()->create();
    $target = User::factory()->create(['allows_comparison' => true]);
    $theme = Theme::factory()->create();
    foreach ([-1, 0, 1] as $score) {
        $proposal = Proposal::factory()->for($theme)->create();
        ProposalRating::factory()->for($owner)->for($proposal)->create(['score' => 1, 'locked_at' => now()]);
        ProposalRating::factory()->for($target)->for($proposal)->create(['score' => $score, 'locked_at' => now()]);
    }

    $this->actingAs($owner)->get(route('questionnaires.comparison', [$theme, 'login' => $target->login]))
        ->assertInertia(fn ($page) => $page->where('comparison.concordance', 33.3)
            ->where('comparison.opposition', 33.4)->where('comparison.divergentNeutrality', 33.3));
});

it('requires a distinct second profile even when the owner allows comparisons', function () {
    $owner = User::factory()->create(['allows_comparison' => true]);
    $proposal = Proposal::factory()->create();
    ProposalRating::factory()->for($owner)->for($proposal)->create(['locked_at' => now()]);

    $this->actingAs($owner)->get(route('questionnaires.comparison', [$proposal->theme_id, 'login' => $owner->login]))
        ->assertInertia(fn ($page) => $page->where('comparison', null)
            ->where('message', 'Choisissez un autre profil.'));
});

it('rejects a malformed login before looking up the target', function () {
    $proposal = Proposal::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('questionnaires.comparison', [$proposal->theme_id, 'login' => 'bad login']))
        ->assertSessionHasErrors('login');
});

it('excludes unavailable and empty questionnaires from comparisons', function (bool $active) {
    $theme = Theme::factory()->create(['is_active' => $active]);
    $target = User::factory()->create(['allows_comparison' => true]);
    if (! $active) {
        Proposal::factory()->for($theme)->create();
    }

    $response = $this->actingAs(User::factory()->create())->get(route('questionnaires.comparison', [$theme, 'login' => $target->login]));
    if ($active) {
        $response->assertRedirect(route('questionnaires.index'));
    } else {
        $response->assertNotFound();
    }
})->with(['empty' => true, 'disabled' => false]);
