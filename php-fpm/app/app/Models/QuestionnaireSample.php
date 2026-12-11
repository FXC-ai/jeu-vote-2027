<?php

namespace App\Models;

use Database\Factories\QuestionnaireSampleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class QuestionnaireSample extends Model
{
    /** @use HasFactory<QuestionnaireSampleFactory> */
    use HasFactory;

    public function isAvailable(): bool
    {
        return $this->is_active;
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsToMany<Proposal, $this> */
    public function proposals(): BelongsToMany
    {
        return $this->belongsToMany(Proposal::class);
    }

    /** @return BelongsToMany<Proposal, $this> */
    public function activeProposals(): BelongsToMany
    {
        return $this->proposals()
            ->where('proposals.is_active', true)
            ->whereHas('candidate', fn ($query) => $query->where('is_active', true))
            ->whereHas('theme', fn ($query) => $query->where('is_active', true)
                ->whereHas('generalTheme', fn ($query) => $query->where('is_active', true)));
    }
}
