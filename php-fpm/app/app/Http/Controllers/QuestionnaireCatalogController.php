<?php

namespace App\Http\Controllers;

use App\Models\GeneralTheme;
use App\Models\QuestionnaireSample;
use App\Models\Theme;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuestionnaireCatalogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $userId = $request->user()?->id;
        $groups = GeneralTheme::query()->where('is_active', true)
            ->with(['activeThemes' => fn ($query) => $query
                ->withCount($this->progressCounts($userId))->orderBy('sort_order')])
            ->orderBy('sort_order')->get()
            ->map(fn (GeneralTheme $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'questionnaires' => $group->activeThemes->map(fn (Theme $theme): array => $this->summary($theme, $userId)),
            ]);

        return Inertia::render('public/questionnaires', ['generalThemes' => $groups, 'transversal' => false]);
    }

    public function samples(Request $request): Response
    {
        $userId = $request->user()?->id;
        $samples = QuestionnaireSample::query()->where('is_active', true)
            ->withCount($this->progressCounts($userId))->orderBy('id')->get()
            ->map(fn (QuestionnaireSample $sample): array => $this->summary($sample, $userId));

        return Inertia::render('public/questionnaires', [
            'transversal' => true,
            'generalThemes' => $samples->isEmpty() ? [] : [['name' => 'Échantillons', 'questionnaires' => $samples]],
        ]);
    }

    /** @return array<int|string, string|\Closure> */
    private function progressCounts(?int $userId): array
    {
        $counts = ['activeProposals'];
        if ($userId !== null) {
            $counts['activeProposals as rated'] = fn ($query) => $query->whereHas('ratings', fn ($query) => $query->where('user_id', $userId));
            $counts['activeProposals as locked'] = fn ($query) => $query->whereHas('ratings', fn ($query) => $query->where('user_id', $userId)->whereNotNull('locked_at'));
        }

        return $counts;
    }

    /** @return array{id: int, name: string, rated: int|null, activeProposalCount: int, status: string|null} */
    private function summary(Theme|QuestionnaireSample $questionnaire, ?int $userId): array
    {
        $total = (int) $questionnaire->getAttribute('active_proposals_count');
        $rated = $userId === null ? null : (int) $questionnaire->getAttribute('rated');

        return [
            'id' => $questionnaire->id,
            'name' => $questionnaire->name,
            'rated' => $rated,
            'activeProposalCount' => $total,
            'status' => $rated === null ? null : match (true) {
                $total === 0 => 'Hors périmètre',
                (int) $questionnaire->getAttribute('locked') === $total => 'Terminé',
                $rated > 0 => 'En cours',
                default => 'À faire',
            },
        ];
    }
}
