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
        $podiums = [];
        $total = 0;
        $locked = 0;
        foreach ($groups as $group) {
            $groupScores = [];
            $groupTotal = 0;
            foreach ($group->activeThemes as $theme) {
                $themeScores = [];
                $groupTotal += $theme->activeProposals->count();
                foreach ($theme->activeProposals as $proposal) {
                    $rating = $proposal->ratings->first();
                    if ($rating === null) {
                        abort_if($generalTheme !== null, 403);

                        continue;
                    }
                    $locked++;
                    $allScores[$proposal->candidate_id][] = $rating->score;
                    $groupScores[$proposal->candidate_id][] = $rating->score;
                    $themeScores[$proposal->candidate_id][] = $rating->score;
                }
                if ($generalTheme !== null && $themeScores !== []) {
                    $podiums[] = ['name' => $theme->name, 'names' => CandidateResults::podium($this->summaries($candidates, $themeScores))];
                }
            }
            $total += $groupTotal;
            if ($generalTheme === null && $groupTotal > 0) {
                $podiums[] = ['name' => $group->name, 'names' => CandidateResults::podium($this->summaries($candidates, $groupScores))];
            }
        }
        abort_if($generalTheme !== null && $total === 0, 404);
        Inertia::encryptHistory();

        return Inertia::render('public/aggregate-results', [
            'themeName' => $generalTheme?->name,
            'coverage' => $generalTheme === null ? [
                'locked' => $locked,
                'total' => $total,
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
