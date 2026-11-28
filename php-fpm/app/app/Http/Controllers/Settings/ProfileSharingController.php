<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileComparisonRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProfileSharingController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->login === null) {
            return to_route('profile.edit')->withErrors(['login' => 'Choisissez un login avant de partager votre profil.']);
        }

        $user->profile_read_token = Str::random(64);
        $user->save();

        return to_route('profile.edit');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->profile_read_token = null;
        $user->save();

        return to_route('profile.edit');
    }

    public function update(ProfileComparisonRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return to_route('profile.edit');
    }
}
