<?php

use App\Models\Proposal;
use App\Models\User;

it('opens an anonymous proposal for evaluation', function () {
    $proposal = Proposal::factory()->create();
    $this->actingAs(User::factory()->create())->get(route('questionnaires.show', $proposal->theme_id))
        ->assertInertia(fn ($page) => $page->component('public/evaluation')->where('transversal', false)
            ->where('proposals.0', ['id' => $proposal->id, 'text' => $proposal->text, 'score' => null, 'locked' => false]));
});

it('saves and edits scores until validation locks every active proposal', function () {
    $proposal = Proposal::factory()->create();
    $other = Proposal::factory()->for($proposal->theme)->create();
    $theme = $proposal->theme_id;
    $this->actingAs(User::factory()->create());
    $rate = route('questionnaires.rate', [$theme, $proposal]);
    $validate = route('questionnaires.validate', $theme);
    $this->put($rate, ['score' => -3])->assertSessionHasNoErrors();
    $this->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'En cours')->where('generalThemes.0.questionnaires.0.rated', 1));
    $this->post($validate, ['round' => 1])->assertSessionHasErrors('questionnaire');
    $this->put($rate, ['score' => 0])->assertSessionHasNoErrors();
    $this->get(route('questionnaires.show', $theme))->assertInertia(fn ($page) => $page->where('proposals.0.score', 0));
    $this->put(route('questionnaires.rate', [$theme, $other]), ['score' => 3])->assertSessionHasNoErrors();
    $this->post($validate, ['round' => 1])->assertRedirect(route('questionnaires.results', $theme));
    $this->put($rate, ['score' => 2])->assertSessionHasErrors('score');
    $this->get(route('questionnaires.show', $theme))->assertInertia(fn ($page) => $page
        ->where('proposals.0.score', 0)->where('proposals.0.locked', true)->where('proposals.1.locked', true));
});

it('derives completion from the current user’s existing locks', function () {
    $proposal = Proposal::factory()->create();
    $user = User::factory()->create();
    $user->proposalRatings()->create(['proposal_id' => $proposal->id, 'score' => 2])
        ->forceFill(['locked_at' => now()])->save();
    $this->actingAs($user)->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'Terminé')->where('generalThemes.0.questionnaires.0.rated', 1));
    $this->actingAs(User::factory()->create())->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'À faire')->where('generalThemes.0.questionnaires.0.rated', 0));
});

it('rejects invalid scores without creating an answer', function (mixed $score) {
    $proposal = Proposal::factory()->create();
    $this->actingAs(User::factory()->create())->put(route('questionnaires.rate', [$proposal->theme_id, $proposal]), ['score' => $score])
        ->assertSessionHasErrors('score');
    $this->get(route('questionnaires.show', $proposal->theme_id))->assertInertia(fn ($page) => $page->where('proposals.0.score', null));
})->with([-4, 4, 0.5, 'texte', true, null]);

it('protects the evaluation and excludes out-of-scope proposals', function () {
    $proposal = Proposal::factory()->inactive()->create();
    $theme = $proposal->theme;
    $rate = route('questionnaires.rate', [$theme, $proposal]);
    $complete = route('questionnaires.validate', $theme);
    $this->get(route('questionnaires.show', $theme))->assertRedirect(route('login'));
    $this->put($rate, ['score' => 1])->assertRedirect(route('login'));
    $this->post($complete, ['round' => 1])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create());
    $this->put($rate, ['score' => 1])->assertNotFound();
    $this->get(route('questionnaires.index'))->assertInertia(fn ($page) => $page
        ->where('generalThemes.0.questionnaires.0.status', 'Hors périmètre'));
    $other = Proposal::factory()->create();
    $this->put(route('questionnaires.rate', [$theme, $other]), ['score' => 1])->assertNotFound();
    $this->post($complete, ['round' => 1])->assertSessionHasErrors('questionnaire');
    $theme->generalTheme()->update(['is_active' => false]);
    $this->get(route('questionnaires.show', $theme))->assertNotFound();
});

it('keeps another user’s draft editable when the same proposal is locked', function () {
    $proposal = Proposal::factory()->create();
    $rate = route('questionnaires.rate', [$proposal->theme_id, $proposal]);
    $otherUser = User::factory()->create();
    $this->actingAs($otherUser)->put($rate, ['score' => 1])->assertSessionHasNoErrors();
    $this->actingAs(User::factory()->create())->put($rate, ['score' => -2])->assertSessionHasNoErrors();
    $this->post(route('questionnaires.validate', $proposal->theme_id), ['round' => 1])->assertSessionHasNoErrors();
    $this->actingAs($otherUser)->put($rate, ['score' => 3])->assertSessionHasNoErrors();
    $this->get(route('questionnaires.show', $proposal->theme_id))->assertInertia(fn ($page) => $page
        ->where('proposals.0.score', 3)->where('proposals.0.locked', false));
});
