<?php

namespace App\Console\Commands;

use App\Models\Proposal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalogue:add {candidate} {theme} {text} {source_title} {source_url}')]
#[Description('Ajouter une proposition à un questionnaire thématique')]
class AddCatalogueProposal extends Command
{
    public function handle(): int
    {
        $validator = validator($this->arguments(), [
            'candidate' => ['bail', 'required', 'integer', 'exists:candidates,id'],
            'theme' => ['bail', 'required', 'integer', 'exists:themes,id'],
            'text' => ['required', 'string'],
            'source_title' => ['required', 'string', 'max:255'],
            'source_url' => ['required', 'url:http,https'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::INVALID;
        }

        $data = $validator->validated();
        $proposal = new Proposal;
        $proposal->candidate_id = $data['candidate'];
        $proposal->theme_id = $data['theme'];
        $proposal->text = $data['text'];
        $proposal->source_title = $data['source_title'];
        $proposal->source_url = $data['source_url'];
        $proposal->save();
        $this->info("Proposition ajoutée (n°{$proposal->id}).");

        return self::SUCCESS;
    }
}
