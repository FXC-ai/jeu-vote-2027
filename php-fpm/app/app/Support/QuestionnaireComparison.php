<?php

namespace App\Support;

use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Models\User;

/**
 * @phpstan-type CandidateSummary array{id: int, name: string, average: float|int|null, total: int, positive: int, neutral: int, negative: int}
 */
class QuestionnaireComparison
{
    /**
     * @return array{
     *     agreements: list<int>, disagreements: list<int>,
     *     affinity: float|int, concordance: float, opposition: float, divergentNeutrality: float,
     *     answers: list<array{id: int, text: string, scores: array{int, int}, distance: int}>,
     *     candidates: list<array{CandidateSummary, CandidateSummary}>
     * }|null
     */
    public function compare(Theme|QuestionnaireSample $questionnaire, User $origin, User $target): ?array
    {
        $proposals = $questionnaire->activeProposals()->with([
            'candidate:id,first_name,last_name',
            'ratings' => fn ($query) => $query->whereIn('user_id', [$origin->id, $target->id])->whereNotNull('locked_at'),
        ])->orderBy('proposals.id')->get();

        $answers = [];
        $scores = [];
        $concordant = $opposed = 0;
        foreach ($proposals as $proposal) {
            $ratings = $proposal->ratings->pluck('score', 'user_id');
            $first = $ratings->get($origin->id);
            $second = $ratings->get($target->id);
            if ($first === null || $second === null) {
                return null;
            }

            if (($first <=> 0) === ($second <=> 0)) {
                $concordant++;
            } elseif ($first * $second < 0) {
                $opposed++;
            }
            $answers[] = [
                'id' => $proposal->id,
                'text' => $proposal->text,
                'scores' => [$first, $second],
                'distance' => abs($first - $second),
            ];
            $scores[$proposal->candidate_id][0][] = $first;
            $scores[$proposal->candidate_id][1][] = $second;
        }

        $total = count($answers);
        abort_if($total === 0, 404);
        $candidates = [];
        foreach ($proposals->unique('candidate_id') as $proposal) {
            $candidate = $proposal->candidate;
            $candidates[] = [
                CandidateResults::summarize($candidate, $scores[$candidate->id][0]),
                CandidateResults::summarize($candidate, $scores[$candidate->id][1]),
            ];
        }

        $distances = array_column($answers, 'distance', 'id');
        $extremes = static fn (int $distance): array => array_slice(array_keys($distances, $distance, true), 0, 3);

        // Round cumulative boundaries in tenths so the three displayed rates sum to 100%.
        $concordantEnd = round(1000 * $concordant / $total);
        $opposedEnd = round(1000 * ($concordant + $opposed) / $total);

        return [
            'agreements' => $extremes(min($distances)),
            'disagreements' => $extremes(max($distances)),
            'affinity' => 100 * (1 - array_sum($distances) / (6 * $total)),
            'concordance' => $concordantEnd / 10,
            'opposition' => ($opposedEnd - $concordantEnd) / 10,
            'divergentNeutrality' => (1000 - $opposedEnd) / 10,
            'answers' => $answers,
            'candidates' => $candidates,
        ];
    }
}
