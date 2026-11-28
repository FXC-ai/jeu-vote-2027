<?php

namespace App\Http\Controllers;

use App\Models\GeneralTheme;
use App\Models\Theme;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionnaireCatalogController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $userId = $request->user()?->id;
        $generalThemes = GeneralTheme::query()
            ->where('is_active', true)
            ->with([
                'activeThemes' => fn ($query) => $query
                    ->withCount('activeProposals')
                    ->when($userId, fn ($query) => $query->withCount([
                        'activeProposals as rated' => fn ($query) => $query->whereHas('ratings', fn ($query) => $query->where('user_id', $userId)),
                        'activeProposals as locked' => fn ($query) => $query->whereHas('ratings', fn ($query) => $query->where('user_id', $userId)->whereNotNull('locked_at')),
                    ]))
                    ->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (GeneralTheme $generalTheme): array => [
                'name' => $generalTheme->name,
                'questionnaires' => $generalTheme->activeThemes
                    ->map(fn (Theme $theme): array => [
                        'id' => $theme->id,
                        'name' => $theme->name,
                        'rated' => $userId ? (int) $theme->getAttribute('rated') : null,
                        'status' => $userId ? match (true) {
                            $theme->active_proposals_count === 0 => 'Hors périmètre',
                            (int) $theme->getAttribute('locked') === $theme->active_proposals_count => 'Terminé',
                            (int) $theme->getAttribute('rated') > 0 => 'En cours',
                            default => 'À faire',
                        } : null,
                        'activeProposalCount' => $theme->active_proposals_count,
                    ])
                    ->values(),
            ]);

        return Inertia::render('public/questionnaires', [
            'generalThemes' => $generalThemes,
        ]);
    }
}
