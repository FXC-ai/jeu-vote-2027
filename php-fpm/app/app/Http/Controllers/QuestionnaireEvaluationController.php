<?php

namespace App\Http\Controllers;

use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class QuestionnaireEvaluationController extends Controller
{
    public function show(Request $request, Theme|QuestionnaireSample $questionnaire): Response
    {
        abort_unless($questionnaire->isAvailable(), 404);
        $proposals = $questionnaire->activeProposals()->orderBy('id')->get(['id', 'text']);
        $ratings = $request->user()->proposalRatings()->whereIn('proposal_id', $proposals->modelKeys())->get()->keyBy('proposal_id');

        Inertia::encryptHistory();

        return Inertia::render('public/evaluation', [
            'questionnaire' => $questionnaire->only('id', 'name'),
            'transversal' => $questionnaire instanceof QuestionnaireSample,
            'proposals' => $proposals->map(function ($proposal) use ($ratings): array {
                $rating = $ratings->get($proposal->id);

                return ['id' => $proposal->id, 'text' => $proposal->text, 'score' => $rating?->score, 'locked' => $rating?->locked_at !== null];
            }),
        ]);
    }

    public function rate(Request $request, Theme|QuestionnaireSample $questionnaire, int $proposal): RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);
        $data = $request->validate(['score' => ['required', 'integer:strict', 'between:-3,3']]);
        DB::transaction(function () use ($request, $questionnaire, $proposal, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $questionnaire->activeProposals()->findOrFail($proposal);
            $rating = $user->proposalRatings()->firstOrNew(['proposal_id' => $proposal]);
            if ($rating->locked_at !== null) {
                throw ValidationException::withMessages(['score' => 'Cette note est verrouillée.']);
            }
            $rating->score = (int) $data['score'];
            $rating->save();
        });

        return to_route($request->routeIs('samples.*') ? 'samples.show' : 'questionnaires.show', $questionnaire);
    }

    public function rate_batch(Request $request, Theme|QuestionnaireSample $questionnaire): RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);

        $data = $request->validate([
            'answers' => ['required', 'array', 'list', 'min:1'],
        ]);

        $userId = $request->user()->id;
        $savedCount = 0;
        $lockedCount = 0;
        $unavailableCount = 0;
        $invalidCount = 0;

        foreach ($data['answers'] as $answer) {
            $validator = validator(['answer' => $answer], [
                'answer' => ['required', 'array:proposal_id,score'],
                'answer.proposal_id' => ['required', 'integer:strict', 'min:1'],
                'answer.score' => ['required', 'integer:strict', 'between:-3,3'],
            ]);

            if ($validator->fails()) {
                $invalidCount++;

                continue;
            }

            $proposalId = $answer['proposal_id'];
            $score = $answer['score'];

            $result = DB::transaction(function () use ($userId, $questionnaire, $proposalId, $score): string {
                $user = User::query()
                    ->lockForUpdate()
                    ->findOrFail($userId);

                $proposal = $questionnaire->activeProposals()->find($proposalId);

                if ($proposal === null) {
                    return 'unavailable';
                }

                $rating = $user->proposalRatings()->firstOrNew([
                    'proposal_id' => $proposalId,
                ]);

                if ($rating->locked_at !== null) {
                    return 'locked';
                }

                $rating->score = $score;
                $rating->save();

                return 'saved';
            });

            if ($result === 'saved') {
                $savedCount++;
            } elseif ($result === 'locked') {
                $lockedCount++;
            } elseif ($result === 'unavailable') {
                $unavailableCount++;
            }
        }

        $message = "Réponses enregistrées : {$savedCount}.";

        if ($lockedCount > 0) {
            $message .= " Déjà verrouillées : {$lockedCount}.";
        }

        if ($unavailableCount > 0) {
            $message .= " Propositions indisponibles : {$unavailableCount}.";
        }

        if ($invalidCount > 0) {
            $message .= " Réponses invalides : {$invalidCount}.";
        }

        return to_route($request->routeIs('samples.*') ? 'samples.show' : 'questionnaires.show', $questionnaire)->with('status', $message);
    }

    public function complete(Request $request, Theme|QuestionnaireSample $questionnaire): RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);
        DB::transaction(function () use ($request, $questionnaire): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $ids = $questionnaire->activeProposals()->pluck('id');
            $ratings = $user->proposalRatings()->whereIn('proposal_id', $ids);
            if ($ids->isEmpty() || $ratings->count() !== $ids->count()) {
                throw ValidationException::withMessages(['questionnaire' => 'Notez toutes les propositions actives avant de valider.']);
            }
            $ratings->whereNull('locked_at')->update(['locked_at' => now()]);
        });

        return to_route($request->routeIs('samples.*') ? 'samples.index' : 'questionnaires.index')->with('status', 'Félicitations, votre questionnaire est validé.');
    }
}
