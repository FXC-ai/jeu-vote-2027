<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoundController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['round' => ['required', 'integer:strict', 'in:1,2', 'max:'.config('app.election_round')]]);
        $request->session()->put('current_round', $request->integer('round'));

        return to_route('home');
    }
}
