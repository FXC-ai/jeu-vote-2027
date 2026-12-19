<?php

namespace App\Http\Controllers;

use App\Concerns\ProfileValidationRules;
use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Models\User;
use App\Support\QuestionnaireComparison;
use App\Support\SharedProfileAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class QuestionnaireComparisonController extends Controller
{
    use ProfileValidationRules;

    public function __invoke(Request $request, SharedProfileAccess $access, QuestionnaireComparison $comparison, Theme|QuestionnaireSample $questionnaire): Response
    {
        $shared = $request->boolean('shared');
        $origin = $shared ? $access->resolve($request) : $request->user();
        if ($origin === null) {
            return to_route($shared ? 'shared-profile.show' : 'login');
        }

        abort_unless($questionnaire->isAvailable(), 404);
        $validated = $request->validate(['login' => $this->loginFormatRules()]);
        $login = Str::lower($validated['login']);
        $target = User::query()->where('login', $login)->first();
        $result = null;
        $message = match (true) {
            $target === null => 'Utilisateur inconnu',
            $target->is($origin) => 'Choisissez un autre profil.',
            ! $target->allows_comparison => 'Ce profil n’autorise pas les comparaisons',
            default => null,
        };
        if ($message === null) {
            $result = $comparison->compare($questionnaire, $origin, $target);
            if ($result === null) {
                $message = 'Les deux profils doivent avoir validé ce questionnaire.';
            }
        }

        Inertia::encryptHistory();
        $response = Inertia::render('public/questionnaire-comparison', [
            'questionnaire' => $questionnaire->only('id', 'name'),
            'transversal' => $questionnaire instanceof QuestionnaireSample,
            'shared' => $shared,
            'origin' => $origin->login ?? 'Mon profil',
            'login' => $login,
            'message' => $message,
            'comparison' => $result,
        ])->flash('comparisonChecked', true)->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
