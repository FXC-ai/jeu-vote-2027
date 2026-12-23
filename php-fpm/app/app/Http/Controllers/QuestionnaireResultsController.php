<?php

namespace App\Http\Controllers;

use App\Models\Candidate;
use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Support\CandidateResults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionnaireResultsController extends Controller
{
    public function __invoke(Request $request, Theme|QuestionnaireSample $questionnaire): Response|RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);
        $candidates = Candidate::query()->participating()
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
            $results[] = CandidateResults::summarize($candidate, $scores);
        }
        if ($answers === []) {
            return to_route($questionnaire instanceof QuestionnaireSample ? 'samples.index' : 'questionnaires.index');
        }
        $podium = CandidateResults::podium($results);
        Inertia::encryptHistory();

        return Inertia::render('public/questionnaire-results', ['transversal' => $questionnaire instanceof QuestionnaireSample, 'questionnaire' => $questionnaire->only('id', 'name'), 'answers' => $answers, 'candidates' => $results, 'podium' => $podium]);
    }
}
