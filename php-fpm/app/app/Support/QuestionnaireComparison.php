<?php

namespace App\Support;

use App\Models\GeneralTheme;
use App\Models\Proposal;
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
     *     agreements: list<int|array{text: string, distance: int}>, disagreements: list<int|array{text: string, distance: int}>,
     *     affinity: float|int, concordance: float, opposition: float, divergentNeutrality: float,
     *     podiums?: list<list<string>>, total: int, activeTotal: int, answers?: list<array{id: int, text: string, scores: array{int, int}, distance: int}>,
     *     candidates: list<array{CandidateSummary, CandidateSummary}>
     * }|null
     */
    public function compare(Theme|QuestionnaireSample|GeneralTheme|null $scope, User $origin, User $target): ?array
    {
        $isAggregate = $scope === null || $scope instanceof GeneralTheme;
        $proposalQuery = $isAggregate
            ? Proposal::query()->eligibleForEvaluation()->inActiveThemes($scope)
            : $scope->activeProposals();

        $lockedRatings = fn ($query) => $query->whereIn('user_id', [$origin->id, $target->id])->whereNotNull('locked_at');
        if ($scope === null) {
            $activeTotal = $proposalQuery->count();
            $proposalQuery->whereHas('ratings', $lockedRatings, '=', 2);
        }

        $proposals = $proposalQuery->with([
            'candidate:id,first_name,last_name',
            'ratings' => $lockedRatings,
        ])->orderBy('proposals.id')->get();

        $answers = [];
        $scoresByCandidate = [];
        $concordant = $opposed = 0;
        foreach ($proposals as $proposal) {
            $ratings = $proposal->ratings->pluck('score', 'user_id');
            $originScore = $ratings->get($origin->id);
            $targetScore = $ratings->get($target->id);
            if ($originScore === null || $targetScore === null) {
                if ($scope !== null) {
                    return null;
                }

                continue;
            }

            if (($originScore <=> 0) === ($targetScore <=> 0)) {
                $concordant++;
            } elseif ($originScore * $targetScore < 0) {
                $opposed++;
            }
            $answers[] = [
                'id' => $proposal->id,
                'text' => $proposal->text,
                'scores' => [$originScore, $targetScore],
                'distance' => abs($originScore - $targetScore),
            ];
            $scoresByCandidate[$proposal->candidate_id][0][] = $originScore;
            $scoresByCandidate[$proposal->candidate_id][1][] = $targetScore;
        }

        $total = count($answers);
        if ($scope === null && $total === 0) {
            return null;
        }
        abort_if($total === 0, 404);
        $candidates = [];
        foreach ($proposals->unique('candidate_id') as $proposal) {
            $candidate = $proposal->candidate;
            if (! isset($scoresByCandidate[$candidate->id])) {
                continue;
            }
            $candidates[] = [
                CandidateResults::summarize($candidate, $scoresByCandidate[$candidate->id][0]),
                CandidateResults::summarize($candidate, $scoresByCandidate[$candidate->id][1]),
            ];
        }

        $distances = array_column($answers, 'distance');
        $selectExtreme = static function (int $distance) use ($answers, $distances, $isAggregate): array {
            $answerIndexes = array_slice(array_keys($distances, $distance, true), 0, 3);

            return array_map(static fn (int $index): int|array => $isAggregate
                ? ['text' => $answers[$index]['text'], 'distance' => $distance]
                : $answers[$index]['id'], $answerIndexes);
        };

        // Round cumulative boundaries in tenths so the three displayed rates sum to 100%.
        $concordantEnd = round(1000 * $concordant / $total);
        $opposedEnd = round(1000 * ($concordant + $opposed) / $total);

        return [
            'total' => $total,
            'activeTotal' => $activeTotal ?? $proposals->count(),
            'agreements' => $selectExtreme(min($distances)),
            'disagreements' => $selectExtreme(max($distances)),
            'affinity' => 100 * (1 - array_sum($distances) / (6 * $total)),
            'concordance' => $concordantEnd / 10,
            'opposition' => ($opposedEnd - $concordantEnd) / 10,
            'divergentNeutrality' => (1000 - $opposedEnd) / 10,
            ...($isAggregate ? [] : ['answers' => $answers]),
            'candidates' => $candidates,
            ...($scope instanceof GeneralTheme ? ['podiums' => [
                CandidateResults::podium(array_column($candidates, 0)),
                CandidateResults::podium(array_column($candidates, 1)),
            ]] : []),
        ];
    }
}
