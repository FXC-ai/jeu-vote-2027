<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\GeneralTheme;
use App\Support\CandidateResults;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AggregateResultsController extends Controller
{
    public function __invoke(Request $request, ?GeneralTheme $generalTheme = null): Response
    {
        $groups = GeneralTheme::query()->where('is_active', true)
            ->when($generalTheme, fn ($query) => $query->whereKey($generalTheme->id))
            ->with([
                'activeThemes' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'activeThemes.activeProposals:id,theme_id,candidate_id',
                'activeThemes.activeProposals.ratings' => fn ($query) => $query
                    ->select('id', 'proposal_id', 'score')->where('user_id', $request->user()->id)->whereNotNull('locked_at'),
            ])->orderBy('sort_order')->orderBy('id')->get();

        $candidates = Candidate::query()->where('is_active', true)
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')->get(['id', 'first_name', 'last_name']);
        $allScores = [];
        $eligibleCandidates = [];
        $podiumScores = [];
        $total = 0;
        $locked = 0;
        foreach ($groups as $group) {
            foreach ($group->activeThemes as $theme) {
                if ($theme->activeProposals->isEmpty()) {
                    continue;
                }

                $scope = $generalTheme === null ? $group : $theme;
                $podiumScores[$scope->id] ??= ['name' => $scope->name, 'scores' => []];
                foreach ($theme->activeProposals as $proposal) {
                    $total++;
                    $eligibleCandidates[$proposal->candidate_id] = true;
                    $rating = $proposal->ratings->first();
                    if ($rating === null) {
                        abort_if($generalTheme !== null, 403);

                        continue;
                    }

                    $locked++;
                    $allScores[$proposal->candidate_id][] = $rating->score;
                    $podiumScores[$scope->id]['scores'][$proposal->candidate_id][] = $rating->score;
                }
            }
        }

        $podiums = [];
        $represented = 0;
        foreach ($podiumScores as $scopeScores) {
            if ($scopeScores['scores'] !== []) {
                $represented++;
            }
            $podiums[] = [
                'name' => $scopeScores['name'],
                'names' => CandidateResults::podium($this->summaries($candidates, $scopeScores['scores'])),
            ];
        }

        abort_if($generalTheme !== null && $total === 0, 404);
        Inertia::encryptHistory();

        return Inertia::render('public/aggregate-results', [
            'generalThemeId' => $generalTheme?->id,
            'themeName' => $generalTheme?->name,
            'coverage' => $generalTheme === null ? [
                'locked' => $locked,
                'total' => $total,
                'candidates' => ['represented' => count($allScores), 'total' => count($eligibleCandidates)],
                'generalThemes' => ['represented' => $represented, 'total' => count($podiums)],
                'ratio' => $total > 0 ? $locked / $total : null,
            ] : null,
            'candidates' => $this->summaries($candidates, $allScores),
            'podiums' => $podiums,
        ]);
    }

    /**
     * @param  iterable<Candidate>  $candidates
     * @param  array<int, list<int>>  $scores
     * @return list<array{id: int, name: string, average: float|int|null, positive: int, neutral: int, negative: int, total: int}>
     */
    private function summaries(iterable $candidates, array $scores): array
    {
        $results = [];
        foreach ($candidates as $candidate) {
            $results[] = CandidateResults::summarize($candidate, $scores[$candidate->id] ?? []);
        }

        return $results;
    }
}
