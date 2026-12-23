<?php

namespace App\Http\Controllers;

use App\Concerns\ProfileValidationRules;
use App\Models\GeneralTheme;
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

    public function __invoke(Request $request, SharedProfileAccess $access, QuestionnaireComparison $comparison, Theme|QuestionnaireSample|GeneralTheme|null $scope = null): Response
    {
        $shared = $request->boolean('shared');
        $origin = $shared ? $access->resolve($request) : $request->user();
        if ($origin === null) {
            return to_route($shared ? 'shared-profile.show' : 'login');
        }

        abort_unless($scope instanceof GeneralTheme ? $scope->is_active : ($scope?->isAvailable() ?? true), 404);
        if (($scope instanceof Theme || $scope instanceof QuestionnaireSample) && ! $scope->activeProposals()->exists()) {
            return to_route($scope instanceof QuestionnaireSample ? 'samples.index' : 'questionnaires.index');
        }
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
            $result = $comparison->compare($scope, $origin, $target);
            if ($result === null) {
                $message = match (true) {
                    $scope === null => 'Aucune proposition verrouillée en commun.',
                    $scope instanceof GeneralTheme => 'Les deux profils doivent avoir validé tous les questionnaires actifs de ce grand thème.',
                    default => 'Les deux profils doivent avoir validé ce questionnaire.',
                };
            }
        }

        Inertia::encryptHistory();
        $response = Inertia::render('public/questionnaire-comparison', [
            'generalTheme' => $scope instanceof GeneralTheme ? $scope->only('id', 'name') : null,
            'questionnaire' => $scope instanceof GeneralTheme ? null : $scope?->only('id', 'name'),
            'transversal' => $scope instanceof QuestionnaireSample,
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
