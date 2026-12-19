<?php

namespace App\Models;

use Database\Factories\ProposalFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proposal extends Model
{
    /** @use HasFactory<ProposalFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @param Builder<Proposal> $query */
    #[Scope]
    protected function eligibleForEvaluation(Builder $query): void
    {
        $query->where('proposals.is_active', true)
            ->whereHas('candidate', fn ($query) => $query->where('is_active', true));
    }

    /** @param Builder<Proposal> $query */
    #[Scope]
    protected function inActiveThemes(Builder $query, ?GeneralTheme $generalTheme = null): void
    {
        $query->whereHas('theme', fn ($query) => $query->where('is_active', true)
            ->whereHas('generalTheme', fn ($query) => $query->where('is_active', true)
                ->when($generalTheme, fn ($query) => $query->whereKey($generalTheme->id))));
    }

    /** @return BelongsToMany<QuestionnaireSample, $this> */
    public function samples(): BelongsToMany
    {
        return $this->belongsToMany(QuestionnaireSample::class);
    }

    /** @return HasMany<ProposalRating, $this> */
    public function ratings(): HasMany
    {
        return $this->hasMany(ProposalRating::class);
    }

    /** @return BelongsTo<Candidate, $this> */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    /** @return BelongsTo<Theme, $this> */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }
}
