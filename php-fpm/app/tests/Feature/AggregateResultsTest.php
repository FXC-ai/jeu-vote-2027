<?php

use App\Models\Candidate;
use App\Models\GeneralTheme;
use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\Theme;
use App\Models\User;

it('opens a general theme only when all its eligible proposals are locked and weights each proposal equally', function () {
    $group = GeneralTheme::factory()->create();
    [$first, $second, $empty] = Theme::factory()->count(3)->for($group)->sequence(['sort_order' => 1], ['sort_order' => 2], ['sort_order' => 3])->create();
    $candidate = Candidate::factory()->create(['first_name' => 'Camille', 'last_name' => 'Martin']);
    $user = User::factory()->create();
    $url = route('results.theme', $group);
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($user)->get($url)->assertNotFound();

    foreach ([[$first, 3], [$second, -3], [$second, 0], [$second, 0]] as [$theme, $score]) {
        $proposal = Proposal::factory()->for($theme)->for($candidate)->create();
        $this->get($url)->assertForbidden();
        ProposalRating::factory()->for($user)->for($proposal)->create(['score' => $score, 'locked_at' => now()]);
    }

    Proposal::factory()->for($candidate)->create();
    $this->get($url)->assertInertia(fn ($page) => $page->component('public/aggregate-results')
        ->where('candidates.0.average', 0)->where('candidates.0.total', 4)
        ->has('podiums', 2)->where('podiums.0.name', $first->name)->where('podiums.1.names', ['Camille Martin']));
});

it('shows the global coverage and partial theme podiums using only the current profile’s eligible locked ratings', function () {
    $user = User::factory()->create();
    $url = route('results.global');
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($user)->get($url)->assertInertia(fn ($page) => $page->where('coverage.total', 0)->where('coverage.locked', 0)->where('coverage.ratio', null));

    $first = Proposal::factory()->create();
    $pending = Proposal::factory()->for($first->theme)->for($first->candidate)->create();
    ProposalRating::factory()->for($user)->for($first)->create(['locked_at' => now(), 'score' => -2]);
    ProposalRating::factory()->for($user)->for($pending)->create(['score' => 3]);
    ProposalRating::factory()->for($pending)->create(['locked_at' => now()]);
    ProposalRating::factory()->for($user)->for(Proposal::factory()->inactive())->create(['locked_at' => now()]);

    Proposal::factory()->create();
    $this->get($url)->assertInertia(fn ($page) => $page
        ->where('coverage.total', 3)->where('coverage.locked', 1)->where('coverage.ratio', 1 / 3)
        ->where('coverage.candidates', ['represented' => 1, 'total' => 2])
        ->where('coverage.generalThemes', ['represented' => 1, 'total' => 2])
        ->where('podiums', fn ($rows) => collect($rows)->contains('names', [$first->candidate->first_name.' '.$first->candidate->last_name]))
        ->has('candidates', 3)->where('candidates', fn ($rows) => collect($rows)->firstWhere('id', $first->candidate_id)['average'] === -2));
});

it('keeps podiums separate across general themes while combining their ratings globally', function () {
    $user = User::factory()->create();
    [$first, $second] = GeneralTheme::factory()->count(2)
        ->sequence(['sort_order' => 1], ['sort_order' => 2])->create();
    $alice = Candidate::factory()->create(['first_name' => 'Alice', 'last_name' => 'A']);
    $bob = Candidate::factory()->create(['first_name' => 'Bob', 'last_name' => 'B']);

    foreach ([[$first, $alice, 3], [$first, $bob, 1], [$second, $alice, -1], [$second, $bob, 0]] as [$group, $candidate, $score]) {
        $proposal = Proposal::factory()->for(Theme::factory()->for($group))->for($candidate)->create();
        ProposalRating::factory()->for($user)->for($proposal)->create(['score' => $score, 'locked_at' => now()]);
    }

    $this->actingAs($user)->get(route('results.global'))->assertInertia(fn ($page) => $page
        ->where('coverage.ratio', 1)
        ->where('candidates.0.average', 1)
        ->where('candidates.0.positive', 1)
        ->where('candidates.0.negative', 1)
        ->where('candidates.1.average', 0.5)
        ->where('candidates.1.neutral', 1)
        ->has('podiums', 2)
        ->where('podiums.0.names', ['Alice A', 'Bob B'])
        ->where('podiums.1.names', ['Bob B', 'Alice A']));
});
