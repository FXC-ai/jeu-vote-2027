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
        $proposals = $questionnaire->activeProposals()->orderBy('id')->get(['id', 'text', 'content_changed_at']);
        $ratings = $request->user()->proposalRatings()->whereIn('proposal_id', $proposals->modelKeys())->get()->keyBy('proposal_id');

        Inertia::encryptHistory();

        return Inertia::render('public/evaluation', [
            'questionnaire' => $questionnaire->only('id', 'name'),
            'transversal' => $questionnaire instanceof QuestionnaireSample,
            'contentChanges' => $proposals->pluck('content_changed_at', 'id')->filter(),
            'catalogueChanged' => $request->session()->get('catalogueChanged', false),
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

        return DB::transaction(function () use ($request, $questionnaire, $proposal, $data): RedirectResponse {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $currentProposal = $questionnaire->activeProposals()->sharedLock()->findOrFail($proposal);
            if ($currentProposal->content_changed_at !== $request->input("contentChanges.$proposal")) {
                return $this->refreshQuestionnaire($questionnaire);
            }
            $rating = $user->proposalRatings()->firstOrNew(['proposal_id' => $proposal]);
            if ($rating->locked_at !== null) {
                throw ValidationException::withMessages(['score' => 'Cette note est verrouillée.']);
            }
            $rating->score = (int) $data['score'];
            $rating->save();

            return to_route($request->routeIs('samples.*') ? 'samples.show' : 'questionnaires.show', $questionnaire);
        });
    }

    public function rate_batch(Request $request, Theme|QuestionnaireSample $questionnaire): RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);

        $data = $request->validate([
            'answers' => ['required', 'array', 'list', 'min:1'],
        ]);

        return DB::transaction(function () use ($request, $questionnaire, $data): RedirectResponse {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $changes = $questionnaire->activeProposals()->sharedLock()->pluck('content_changed_at', 'proposals.id');
            $stale = $changes->filter(fn ($changedAt, $id) => $changedAt !== $request->input("contentChanges.$id"));
            $savedCount = $lockedCount = $unavailableCount = $invalidCount = 0;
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
                if (! $changes->has($proposalId)) {
                    $unavailableCount++;

                    continue;
                }
                if ($stale->has($proposalId)) {
                    continue;
                }

                $rating = $user->proposalRatings()->firstOrNew(['proposal_id' => $proposalId]);
                if ($rating->locked_at !== null) {
                    $lockedCount++;

                    continue;
                }
                $rating->score = $answer['score'];
                $rating->save();
                $savedCount++;
            }

            if ($stale->isNotEmpty()) {
                return $this->refreshQuestionnaire($questionnaire);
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
        });
    }

    public function complete(Request $request, Theme|QuestionnaireSample $questionnaire): RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);

        return DB::transaction(function () use ($request, $questionnaire): RedirectResponse {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $changes = $questionnaire->activeProposals()->sharedLock()->pluck('content_changed_at', 'proposals.id');
            if ($changes->contains(fn ($changedAt, $id) => $changedAt !== $request->input("contentChanges.$id"))) {
                return $this->refreshQuestionnaire($questionnaire);
            }
            $ids = $changes->keys();
            $ratings = $user->proposalRatings()->whereIn('proposal_id', $ids);
            if ($ids->isEmpty() || $ratings->count() !== $ids->count()) {
                throw ValidationException::withMessages(['questionnaire' => 'Notez toutes les propositions actives avant de valider.']);
            }
            $ratings->whereNull('locked_at')->update(['locked_at' => now()]);

            return to_route($request->routeIs('samples.*') ? 'samples.index' : 'questionnaires.index')->with('status', 'Félicitations, votre questionnaire est validé.');
        });
    }

    private function refreshQuestionnaire(Theme|QuestionnaireSample $questionnaire): RedirectResponse
    {
        return to_route($questionnaire instanceof QuestionnaireSample ? 'samples.show' : 'questionnaires.show', $questionnaire)
            ->with('catalogueChanged', true);
    }
}
