<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('candidate:add {party_id} {first_name} {last_name} {birth_date}')]
#[Description('Ajouter une proposition à un questionnaire thématique')]
class AddCandidate extends Command
{
    public function handle(): int
    {
        $validator = validator($this->arguments(), [
            'party_id' => ['int', 'required', 'exists:parties,id'],
            'first_name' => ['string', 'required'],
            'last_name' => ['required', 'string'],
            'birth_date' => ['required', 'date', 'date_format:Y-m-d', 'before:today'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::INVALID;
        }

        $data = $validator->validated();
        $candidate = new Candidate();
        $candidate->party_id = $data['party_id'];
        $candidate->first_name = $data['first_name'];
        $candidate->last_name = $data['last_name'];
        $candidate->birth_date = $data['birth_date'];
        $candidate->is_active = true;
        $candidate->save();
        $this->info("Candidat ajoutée (n°{$candidate->id}).");

        return self::SUCCESS;
    }
}
