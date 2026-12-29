<?php

namespace App\Http\Controllers;

use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class QuestionnaireEvaluationController extends Controller
{
    public function show(Request $request, Theme|QuestionnaireSample $questionnaire): Response|RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);
        $proposals = $questionnaire->activeProposals()->orderBy('id')->get(['id', 'text', 'content_changed_at']);
        if ($proposals->isEmpty()) {
            return to_route($questionnaire instanceof QuestionnaireSample ? 'samples.index' : 'questionnaires.index');
        }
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
            $staleByProposalId = $this->checkContentChanges($request, $questionnaire);
            abort_unless($staleByProposalId->has($proposal), 404);
            if ($staleByProposalId->get($proposal)) {
                return $this->showAfterSaving($questionnaire, true);
            }
            $rating = $user->proposalRatings()->firstOrNew(['proposal_id' => $proposal]);
            if ($rating->locked_at !== null) {
                throw ValidationException::withMessages(['score' => 'Cette note est verrouillée.']);
            }
            $rating->score = (int) $data['score'];
            $rating->save();

            return $this->showAfterSaving($questionnaire, $staleByProposalId->containsStrict(true));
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
            $staleByProposalId = $this->checkContentChanges($request, $questionnaire);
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
                if (! $staleByProposalId->has($proposalId)) {
                    $unavailableCount++;

                    continue;
                }
                if ($staleByProposalId->get($proposalId)) {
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

            if ($staleByProposalId->containsStrict(true)) {
                return $this->showAfterSaving($questionnaire, true);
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

            return $this->showAfterSaving($questionnaire, false)->with('status', $message);
        });
    }

    public function complete(Request $request, Theme|QuestionnaireSample $questionnaire): RedirectResponse
    {
        abort_unless($questionnaire->isAvailable(), 404);

        if ($request->input('round') !== session('current_round', config('app.election_round'))) {
            return $this->showAfterSaving($questionnaire, false);
        }

        return DB::transaction(function () use ($request, $questionnaire): RedirectResponse {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $staleByProposalId = $this->checkContentChanges($request, $questionnaire);
            if ($staleByProposalId->containsStrict(true)) {
                return $this->showAfterSaving($questionnaire, true);
            }
            $activeProposalIds = $staleByProposalId->keys();
            $ratings = $user->proposalRatings()->whereIn('proposal_id', $activeProposalIds);
            if ($activeProposalIds->isEmpty() || $ratings->count() !== $activeProposalIds->count()) {
                throw ValidationException::withMessages(['questionnaire' => 'Notez toutes les propositions actives avant de valider.']);
            }
            $ratings->whereNull('locked_at')->update(['locked_at' => now()]);

            $resultsRouteName = $request->routeIs('samples.*') ? 'samples.results' : 'questionnaires.results';

            return to_route($resultsRouteName, $questionnaire)->with('status', 'Félicitations, votre questionnaire est validé.');
        });
    }

    /**
     * Keep each displayed text stable until the ratings transaction commits.
     *
     * @return Collection<int, bool>
     */
    private function checkContentChanges(Request $request, Theme|QuestionnaireSample $questionnaire): Collection
    {
        return $questionnaire->activeProposals()->sharedLock()
            ->pluck('content_changed_at', 'proposals.id')
            ->map(fn (?string $changedAt, int $proposalId): bool => $changedAt !== $request->input("contentChanges.$proposalId"));
    }

    private function showAfterSaving(Theme|QuestionnaireSample $questionnaire, bool $catalogueChanged): RedirectResponse
    {
        $response = to_route($questionnaire instanceof QuestionnaireSample ? 'samples.show' : 'questionnaires.show', $questionnaire);

        return $catalogueChanged ? $response->with('catalogueChanged', true) : $response;
    }
}
