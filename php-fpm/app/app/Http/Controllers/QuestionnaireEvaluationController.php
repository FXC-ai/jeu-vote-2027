<?php

namespace App\Http\Controllers;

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
    public function show(Request $request, Theme $theme): Response
    {
        $this->ensureActive($theme);
        $proposals = $theme->activeProposals()->orderBy('id')->get(['id', 'text']);
        $ratings = $request->user()->proposalRatings()->whereIn('proposal_id', $proposals->modelKeys())->get()->keyBy('proposal_id');

        Inertia::encryptHistory();

        return Inertia::render('public/evaluation', [
            'theme' => $theme->only('id', 'name'),
            'proposals' => $proposals->map(function ($proposal) use ($ratings): array {
                $rating = $ratings->get($proposal->id);

                return ['id' => $proposal->id, 'text' => $proposal->text, 'score' => $rating?->score, 'locked' => $rating?->locked_at !== null];
            }),
        ]);
    }

    public function rate(Request $request, Theme $theme, int $proposal): RedirectResponse
    {
        $this->ensureActive($theme);
        $data = $request->validate(['score' => ['required', 'integer:strict', 'between:-3,3']]);
        DB::transaction(function () use ($request, $theme, $proposal, $data): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $theme->activeProposals()->findOrFail($proposal);
            $rating = $user->proposalRatings()->firstOrNew(['proposal_id' => $proposal]);
            if ($rating->locked_at !== null) {
                throw ValidationException::withMessages(['score' => 'Cette note est verrouillée.']);
            }
            $rating->score = (int) $data['score'];
            $rating->save();
        });

        return to_route('questionnaires.show', $theme);
    }

    public function complete(Request $request, Theme $theme): RedirectResponse
    {
        $this->ensureActive($theme);
        DB::transaction(function () use ($request, $theme): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $ids = $theme->activeProposals()->pluck('id');
            $ratings = $user->proposalRatings()->whereIn('proposal_id', $ids);
            if ($ids->isEmpty() || $ratings->count() !== $ids->count()) {
                throw ValidationException::withMessages(['questionnaire' => 'Notez toutes les propositions actives avant de valider.']);
            }
            $ratings->whereNull('locked_at')->update(['locked_at' => now()]);
        });

        return to_route('questionnaires.index')->with('status', 'Félicitations, votre questionnaire est validé.');
    }

    private function ensureActive(Theme $theme): void
    {
        abort_unless($theme->is_active && $theme->generalTheme()->where('is_active', true)->exists(), 404);
    }
}
