<?php

namespace App\Console\Commands;

use App\Models\Proposal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('catalogue:edit {proposal} {action : correct (conserver les notes) ou rewrite (supprimer les notes)}
    {--text=} {--source-title=} {--source-url=} {--force : Confirmer la suppression sans interaction}')]
#[Description('Corriger ou réécrire une proposition et mettre à jour ses sources')]
class EditCatalogueProposal extends Command
{
    public function handle(): int
    {
        $action = $this->argument('action');
        $changes = array_filter([
            'text' => $this->option('text'),
            'source_title' => $this->option('source-title'),
            'source_url' => $this->option('source-url'),
        ], static fn (?string $value): bool => $value !== null);
        $validator = validator($changes, [
            'text' => $action === 'rewrite' ? ['required', 'string'] : ['sometimes', 'required', 'string'],
            'source_title' => ['sometimes', 'required', 'string', 'max:255'],
            'source_url' => ['sometimes', 'required', 'url:http,https'],
        ]);
        if (! ctype_digit((string) $this->argument('proposal')) || ! in_array($action, ['correct', 'rewrite'], true) || ! $changes || $validator->fails()) {
            $this->error('Vérifiez la proposition, le type de modification et les champs à modifier.');

            return self::INVALID;
        }

        $proposal = Proposal::query()->findOrFail($this->argument('proposal'));
        $changes = $validator->validated();
        if ($action === 'correct') {
            $proposal->forceFill($changes)->save();

            return self::SUCCESS;
        }

        if ($proposal->text === $changes['text']) {
            $this->error('Le texte proposé est identique.');

            return self::INVALID;
        }

        $ratingCount = $proposal->ratings()->count();
        $questionnaireCount = 1 + $proposal->samples()->count();
        $this->line("Texte actuel : {$proposal->text}");
        $this->line("Texte proposé : {$changes['text']}");
        $this->line("Notes à supprimer : {$ratingCount}");
        $this->line("Questionnaires concernés : {$questionnaireCount}");
        if ($ratingCount > 0 && ! $this->option('force') && ! $this->confirm('Supprimer définitivement ces notes ?')) {
            return self::FAILURE;
        }

        return DB::transaction(function () use ($proposal, $changes, $ratingCount): int {
            $current = Proposal::query()->lockForUpdate()->findOrFail($proposal->id);
            if ($current->text !== $proposal->text || $current->ratings()->count() !== $ratingCount) {
                $this->error('Le texte ou le nombre de notes a changé. Relancez la commande.');

                return self::FAILURE;
            }
            $current->content_changed_at = now()->format('Y-m-d H:i:s.u');
            $current->ratings()->delete();
            $current->forceFill($changes)->save();

            return self::SUCCESS;
        });
    }
}
