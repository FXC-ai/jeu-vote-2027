<?php

namespace App\Http\Controllers;

use App\Concerns\ProfileValidationRules;
use App\Http\Resources\ProfileRatingResource;
use App\Models\GeneralTheme;
use App\Models\QuestionnaireSample;
use App\Models\Theme;
use App\Models\User;
use App\Support\SharedProfileAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class SharedProfileController extends Controller
{
    use ProfileValidationRules;

    public function show(Request $request, SharedProfileAccess $access): Response
    {
        Log::channel('mylog')->debug('SharedProfileController', ['show']);
        Inertia::encryptHistory();
        $user = $access->resolve($request);
        $profile = null;
        if ($user !== null) {
            $unlocked = fn ($proposals) => $proposals->whereDoesntHave('ratings',
                fn ($ratings) => $ratings->where('user_id', $user->id)->whereNotNull('locked_at'));
            $profile = [
                'login' => $user->login,
                'generalThemes' => GeneralTheme::query()->where('is_active', true)
                    ->has('activeThemes.activeProposals')
                    ->whereDoesntHave('activeThemes.activeProposals', $unlocked)
                    ->orderBy('name')->get(['id', 'name']),
                'themes' => Theme::query()->where('is_active', true)
                    ->whereHas('generalTheme', fn ($query) => $query->where('is_active', true))
                    ->has('activeProposals')->whereDoesntHave('activeProposals', $unlocked)
                    ->orderBy('name')->get(['id', 'name']),
                'samples' => QuestionnaireSample::query()->where('is_active', true)
                    ->has('activeProposals')->whereDoesntHave('activeProposals', $unlocked)
                    ->orderBy('name')->get(['id', 'name']),
                'ratings' => ProfileRatingResource::collection(
                    $user->visibleProposalRatings()->with('proposal:id,text')->orderBy('id')->get(),
                )->resolve($request),
            ];
        }

        $response = Inertia::render('public/shared-profile', ['profile' => $profile])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => $this->loginFormatRules(),
            'token' => ['required', 'string', 'size:64'],
        ]);

        $login = Str::lower($credentials['login']);
        $user = User::where('login', $login)->first();
        $token = $user?->profile_read_token;

        if ($user === null || $token === null || ! hash_equals($token, $credentials['token'])) {
            return to_route('shared-profile.show')->withErrors(['token' => 'Login ou jeton invalide.']);
        }

        $request->session()->regenerate(true);
        $request->session()->put('shared_profile', [
            'user_id' => $user->id,
            'login' => $login,
            'fingerprint' => hash('sha256', $token),
        ]);

        return to_route('shared-profile.show');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget('shared_profile');
        Inertia::clearHistory();

        return to_route('shared-profile.show');
    }
}
