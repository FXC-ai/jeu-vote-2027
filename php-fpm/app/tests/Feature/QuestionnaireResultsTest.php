<?php

test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});

use App\Models\Candidate;
use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\Theme;
use App\Models\User;

it('reveals results after every active answer is locked', function () {
    $proposal = Proposal::factory()->create();
    $user = User::factory()->create();
    $url = route('questionnaires.results', $proposal->theme_id);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($user)->get($url)->assertForbidden();
    ProposalRating::factory()->for($user)->for($proposal)->create(['score' => 2, 'locked_at' => now()]);
    $this->get($url)->assertInertia(fn ($page) => $page->component('public/questionnaire-results')->where('transversal', false)
        ->where('answers.0.text', $proposal->text)->where('answers.0.candidate', $proposal->candidate->first_name.' '.$proposal->candidate->last_name)
        ->where('answers.0.sourceUrl', $proposal->source_url)->where('answers.0.score', 2));
});

it('calculates proportions and excludes inactive proposals and candidates', function () {
    $theme = Theme::factory()->create();
    $user = User::factory()->create();
    $candidate = Candidate::factory()->create();
    foreach ([2, 0, -2, 0] as $score) {
        $proposal = Proposal::factory()->for($theme)->for($candidate)->create();
        ProposalRating::factory()->for($proposal)->for($user)->create(['score' => $score, 'locked_at' => now()]);
    }
    Proposal::factory()->inactive()->for($theme)->for($candidate)->create();
    Proposal::factory()->for($theme)->for(Candidate::factory()->inactive())->create();
    $this->actingAs($user)->get(route('questionnaires.results', $theme))->assertInertia(fn ($page) => $page
        ->has('answers', 4)->where('candidates.0.total', 4)->where('candidates.0.average', 0)
        ->where('candidates.0.positive', 1)->where('candidates.0.neutral', 2)->where('candidates.0.negative', 1));
});

it('ranks candidates by average then favorable count then total proposals', function () {
    $theme = Theme::factory()->create();
    $user = User::factory()->create();
    foreach (['A' => [1, -1], 'B' => [1, -1, 0], 'C' => [0]] as $lastName => $scores) {
        $candidate = Candidate::factory()->create(['first_name' => 'Alex', 'last_name' => $lastName]);
        foreach ($scores as $score) {
            $proposal = Proposal::factory()->for($theme)->for($candidate)->create();
            ProposalRating::factory()->for($proposal)->for($user)->create(['score' => $score, 'locked_at' => now()]);
        }
    }
    $this->actingAs($user)->get(route('questionnaires.results', $theme))->assertInertia(fn ($page) => $page
        ->where('podium', ['Alex B', 'Alex A']));
});
