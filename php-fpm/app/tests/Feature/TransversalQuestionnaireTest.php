<?php

use App\Models\Proposal;
use App\Models\QuestionnaireSample;
use App\Models\User;

it('offers the same cross-theme proposals to each profile with individual progress', function () {
    $sample = QuestionnaireSample::factory()->create();
    $first = Proposal::factory()->create();
    $second = Proposal::factory()->create();
    $sample->proposals()->attach([$first->id, $second->id]);
    $owner = User::factory()->create();
    $owner->proposalRatings()->create(['proposal_id' => $first->id, 'score' => 0]);

    foreach ([[$owner, 1, 'En cours'], [User::factory()->create(), 0, 'À faire']] as [$user, $rated, $status]) {
        $this->actingAs($user)->get(route('samples.index'))->assertInertia(fn ($page) => $page
            ->where('transversal', true)->where('generalThemes.0.questionnaires.0.name', $sample->name)
            ->where('generalThemes.0.questionnaires.0.activeProposalCount', 2)
            ->where('generalThemes.0.questionnaires.0.rated', $rated)
            ->where('generalThemes.0.questionnaires.0.status', $status));
        $this->get(route('samples.show', $sample))->assertInertia(fn ($page) => $page
            ->where('transversal', true)->has('proposals', 2)->where('proposals.0.id', $first->id)->where('proposals.1.id', $second->id)
            ->missing('proposals.0.candidate')->missing('proposals.0.sourceUrl'));
    }
});

it('validates a sample using shared ratings and reveals only its active members', function () {
    $sample = QuestionnaireSample::factory()->create();
    $first = Proposal::factory()->create();
    $second = Proposal::factory()->create();
    $outside = Proposal::factory()->for($second->theme)->create();
    $inactive = Proposal::factory()->inactive()->create();
    $sample->proposals()->attach([$first->id, $second->id, $inactive->id]);
    $results = route('samples.results', $sample);

    $this->get($results)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get($results)->assertForbidden();
    $this->put(route('questionnaires.rate', [$first->theme, $first]), ['score' => -2])->assertSessionHasNoErrors();
    $this->post(route('samples.validate', $sample), ['round' => 1])->assertSessionHasErrors('questionnaire');
    $this->put(route('samples.rate', [$sample, $outside]), ['score' => 1])->assertNotFound();
    $this->put(route('samples.rate_batch', $sample), ['answers' => [['proposal_id' => $second->id, 'score' => 3]]])
        ->assertRedirect(route('samples.show', $sample));
    $this->get($results)->assertForbidden();
    $this->post(route('samples.validate', $sample), ['round' => 1])->assertRedirect(route('samples.index'));
    $this->get($results)->assertInertia(fn ($page) => $page->where('transversal', true)->has('answers', 2)
        ->where('answers', fn ($answers) => $answers->pluck('score', 'id')->sortKeys()->all() === [$first->id => -2, $second->id => 3]));
    $this->put(route('questionnaires.rate', [$second->theme, $second]), ['score' => 0])->assertSessionHasErrors('score');
    $this->get(route('questionnaires.results', $first->theme))->assertOk();
    $this->get(route('questionnaires.results', $second->theme))->assertForbidden();
    $this->get(route('samples.index'))->assertInertia(fn ($page) => $page->where('generalThemes.0.questionnaires.0.status', 'Terminé'));
});

it('keeps withdrawn and empty samples out of the evaluation results', function () {
    $empty = QuestionnaireSample::factory()->create();
    $withdrawn = QuestionnaireSample::factory()->create(['is_active' => false]);
    $proposal = Proposal::factory()->create();
    $generalTheme = $proposal->theme->generalTheme;
    $generalTheme->is_active = false;
    $generalTheme->save();
    $empty->proposals()->attach($proposal);

    $this->actingAs(User::factory()->create())->get(route('samples.index'))->assertInertia(fn ($page) => $page
        ->has('generalThemes.0.questionnaires', 1)
        ->where('generalThemes.0.questionnaires.0.status', 'Hors périmètre'));
    $this->get(route('samples.results', $empty))->assertRedirect(route('samples.index'));
    $this->post(route('samples.validate', $empty), ['round' => 1])->assertSessionHasErrors('questionnaire');
    $this->get(route('samples.show', $withdrawn))->assertNotFound();
    $this->get(route('samples.results', $withdrawn))->assertNotFound();
});
