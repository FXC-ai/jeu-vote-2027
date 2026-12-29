<?php

namespace App\Console\Commands;

use App\Models\Party;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('party:add {name} {website_url}')]
#[Description('Ajouter un partie politique')]
class AddParty extends Command
{
    public function handle(): int
    {
        $validator = validator($this->arguments(), [
            'name' => ['required', 'string'],
            'website_url' => ['required', 'url:http,https'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::INVALID;
        }

        $data = $validator->validated();
        $party = new Party;
        $party->name = $data['name'];
        $party->website_url = $data['website_url'];
        $party->save();
        $this->info("Partie ajouté (n°{$party->id}).");

        return self::SUCCESS;
    }
}
