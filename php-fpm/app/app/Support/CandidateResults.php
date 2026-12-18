<?php

namespace App\Support;

use App\Models\Candidate;

class CandidateResults
{
    /**
     * @param  list<int>  $scores
     * @return array{id: int, name: string, average: float|int|null, total: int, positive: int, neutral: int, negative: int}
     */
    public static function summarize(Candidate $candidate, array $scores): array
    {
        $total = count($scores);

        return [
            'id' => $candidate->id,
            'name' => $candidate->first_name.' '.$candidate->last_name,
            'average' => $total ? array_sum($scores) / $total : null,
            'total' => $total,
            'positive' => count(array_filter($scores, fn (int $score): bool => $score > 0)),
            'neutral' => count(array_filter($scores, fn (int $score): bool => $score === 0)),
            'negative' => count(array_filter($scores, fn (int $score): bool => $score < 0)),
        ];
    }

    /**
     * @param  list<array{name: string, average: float|int|null, positive: int, total: int}>  $results
     * @return list<string>
     */
    public static function podium(array $results): array
    {
        $leaders = collect($results)->where('total', '>', 0)
            ->sortBy([['average', 'desc'], ['positive', 'desc'], ['total', 'desc']])
            ->take(2);

        return array_column($leaders->all(), 'name');
    }
}
