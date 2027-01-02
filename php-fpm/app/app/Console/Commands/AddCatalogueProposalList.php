<?php

namespace App\Console\Commands;

use App\Models\Proposal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalogue:addList {filename}')]
#[Description('Ajouter une liste de propositions')]
class AddCatalogueProposalList extends Command
{
    public function handle(): int
    {

        $validator = validator($this->arguments(), [
            'filename' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            return self::INVALID;
        }

        $filename = $validator->validate()["filename"];

        $handle = fopen($filename, 'r');

        if ($handle !== false) {
            $headers = fgetcsv($handle, null, ';', '"', '\\');

            while (($row = fgetcsv($handle, null, ';', '"', '\\')) !== false) {
                if ($row === [null]) {
                    continue;
                }

                $current_row = explode(",", $row[0]);

                $proposal = new Proposal;
                $proposal->candidate_id = $current_row[0];
                $proposal->theme_id = $current_row[1];
                $proposal->text = $current_row[2];
                $proposal->source_title = $current_row[3];
                $proposal->source_title = $current_row[4];
                $proposal->source_url = $current_row[5];
                $proposal->save();
                $this->info("Proposition ajoutée (n°{$proposal->id}) : $proposal->text");
            }

            fclose($handle);
        }

        return self::SUCCESS;
    }
}
