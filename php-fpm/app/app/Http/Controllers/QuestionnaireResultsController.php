<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\QuestionnaireSample;
use App\Models\Theme;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionnaireResultsController extends Controller
{
    public function __invoke(Request $request, Theme|QuestionnaireSample $questionnaire): Response
    {
        abort_unless($questionnaire->isAvailable(), 404);
        $candidates = Candidate::query()->where('is_active', true)
            ->with(['party:id,name', 'activeProposals' => fn ($query) => $query->whereIn('proposals.id', $questionnaire->activeProposals()->select('proposals.id')->getQuery())->orderBy('id')->with(['ratings' => fn ($ratings) => $ratings->where('user_id', $request->user()->id)->whereNotNull('locked_at')])])
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')->get();

        $answers = [];
        $results = [];
        foreach ($candidates as $candidate) {
            $scores = [];
            $name = $candidate->first_name.' '.$candidate->last_name;
            foreach ($candidate->activeProposals as $proposal) {
                $rating = $proposal->ratings->first();
                abort_if($rating === null, 403);
                $scores[] = $rating->score;
                $answers[] = ['id' => $proposal->id, 'text' => $proposal->text, 'score' => $rating->score, 'candidate' => $name, 'party' => $candidate->party->name, 'sourceTitle' => $proposal->source_title, 'sourceUrl' => $proposal->source_url];
            }
            $total = count($scores);
            $results[] = ['id' => $candidate->id, 'name' => $name, 'average' => $total ? array_sum($scores) / $total : null, 'total' => $total, 'positive' => count(array_filter($scores, fn (int $score): bool => $score > 0)), 'neutral' => count(array_filter($scores, fn (int $score): bool => $score === 0)), 'negative' => count(array_filter($scores, fn (int $score): bool => $score < 0))];
        }
        abort_if($answers === [], 404);
        $podium = collect($results)->where('total', '>', 0)->sortBy([['average', 'desc'], ['positive', 'desc'], ['total', 'desc']])->take(2)->pluck('name')->values()->all();
        Inertia::encryptHistory();

        return Inertia::render('public/questionnaire-results', ['transversal' => $questionnaire instanceof QuestionnaireSample, 'questionnaire' => $questionnaire->only('id', 'name'), 'answers' => $answers, 'candidates' => $results, 'podium' => $podium]);
    }
}
