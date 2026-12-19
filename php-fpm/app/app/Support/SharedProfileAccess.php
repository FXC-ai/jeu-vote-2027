<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SharedProfileAccess
{
    public function resolve(Request $request): ?User
    {
        $access = $request->session()->get('shared_profile');
        if ($access === null) {
            return null;
        }

        $user = User::query()->whereKey($access['user_id'])->first();
        $token = $user?->profile_read_token;
        if ($user !== null && $token !== null && $user->login === $access['login']
            && hash_equals(hash('sha256', $token), $access['fingerprint'])) {
            return $user;
        }

        $request->session()->forget('shared_profile');
        Inertia::clearHistory();

        return null;
    }
}
