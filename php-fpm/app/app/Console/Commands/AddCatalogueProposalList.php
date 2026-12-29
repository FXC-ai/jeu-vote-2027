<?php

namespace App\Console\Commands;

use App\Models\Proposal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalogue:addList')]
#[Description('Ajouter une liste de propositions')]
class AddCatalogueProposalList extends Command
{
    public function handle(): int
    {

        $handle = fopen('data.csv', 'r');

        if ($handle !== false) {
            $headers = fgetcsv($handle, null, ';', '"', '\\'); // En-têtes (souvent ';' en France)

            while (($row = fgetcsv($handle, null, ';', '"', '\\')) !== false) {
                if ($row === [null]) {
                    continue; // Ignore les lignes vides
                }

                $record = array_combine($headers, $row);
                print_r(explode(",", $row[0]));
            }

            fclose($handle);
        }

        /*         $validator = validator($this->arguments(), [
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
        $this->info("Proposition ajoutée (n°{$proposal->id})."); */

        return self::SUCCESS;
    }
}
