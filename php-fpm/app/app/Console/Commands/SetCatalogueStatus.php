<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Models\Proposal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalogue:status {type : candidate ou proposal} {id} {status : active ou inactive}')]
#[Description('Désactiver ou réactiver un candidat ou une proposition sans modifier ses notes')]
class SetCatalogueStatus extends Command
{
    public function handle(): int
    {
        $model = match ($this->argument('type')) {
            'candidate' => Candidate::class,
            'proposal' => Proposal::class,
            default => null,
        };
        $status = $this->argument('status');
        $id = $this->argument('id');
        if ($model === null || ! in_array($status, ['active', 'inactive'], true) || ! ctype_digit((string) $id)) {
            $this->error('Type, identifiant ou état invalide.');

            return self::INVALID;
        }

        if (! $model::query()->whereKey($id)->update(['is_active' => $status === 'active'])) {
            $this->error('Candidat ou proposition introuvable.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
