<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProfileRatingResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Inertia::encryptHistory();

        return Inertia::render('dashboard', [
            'ratings' => ProfileRatingResource::collection(
                $request->user()->visibleProposalRatings()->with('proposal:id,text')->orderBy('id')->get(),
            )->resolve($request),
        ]);
    }
}
