<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoundController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['round' => ['required', 'integer', 'in:1,2', 'max:'.config('app.election_round')]]);
        $selectedRound = $request->integer('round');
        if ($selectedRound === config('app.election_round')) {
            $request->session()->forget('current_round');
        } else {
            $request->session()->put('current_round', $selectedRound);
        }

        return to_route('home');
    }
}
