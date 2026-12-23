<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('election:second-round {firstCandidate} {secondCandidate}')]
#[Description('Désigner les deux finalistes sans ouvrir le second tour')]
class SelectFinalists extends Command
{
    public function handle(): int
    {
        $candidateIds = [$this->argument('firstCandidate'), $this->argument('secondCandidate')];
        foreach ($candidateIds as $candidateId) {
            if (! ctype_digit((string) $candidateId)) {
                $this->error('Identifiant de candidat invalide.');

                return self::INVALID;
            }
        }

        $finalists = Candidate::query()->whereKey($candidateIds)->where('is_active', true)->orderBy('id')->get();
        if ($finalists->count() !== 2) {
            $this->error('Choisissez deux candidats actifs et distincts.');

            return self::INVALID;
        }

        foreach ($finalists as $finalist) {
            $this->line("$finalist->first_name $finalist->last_name");
        }

        if (! $this->confirm('Confirmer ces deux finalistes ?')) {
            return self::FAILURE;
        }

        return DB::transaction(function () use ($finalists): int {
            $activeIds = Candidate::query()->where('is_active', true)->orderBy('id')->lockForUpdate()->pluck('id');
            if (array_diff($finalists->modelKeys(), $activeIds->all())) {
                $this->error('La sélection a changé. Vérifiez les candidats actifs.');

                return self::FAILURE;
            }

            Candidate::query()->where('last_round', '!=', 1)->update(['last_round' => 1]);
            Candidate::query()->whereKey($finalists->modelKeys())->update(['last_round' => 2]);

            return self::SUCCESS;
        });
    }
}
