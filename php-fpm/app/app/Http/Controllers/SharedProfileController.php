<?php

namespace App\Http\Controllers;

use App\Concerns\ProfileValidationRules;
use App\Http\Resources\ProfileRatingResource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class SharedProfileController extends Controller
{
    use ProfileValidationRules;

    public function show(Request $request): Response
    {
        Log::channel("mylog")->debug("SharedProfileController", ["show"]);
        Inertia::encryptHistory();
        $access = $request->session()->get('shared_profile');
        $profile = null;

        if ($access !== null) {
            $user = User::query()->whereKey($access['user_id'])->first();
            $token = $user?->profile_read_token;

            if (
                $user !== null && $token !== null && $user->login === $access['login']
                && hash_equals(hash('sha256', $token), $access['fingerprint'])
            ) {
                $profile = [
                    'login' => $user->login,
                    'ratings' => ProfileRatingResource::collection(
                        $user->proposalRatings()->with('proposal:id,text')->orderBy('id')->get(),
                    )->resolve($request),
                ];
            } else {
                $request->session()->forget('shared_profile');
                Inertia::clearHistory();
            }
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
