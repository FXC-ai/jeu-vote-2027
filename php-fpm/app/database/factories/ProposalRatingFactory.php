<?php

namespace Database\Factories;

use App\Models\Proposal;
use App\Models\ProposalRating;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProposalRating> */
class ProposalRatingFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'proposal_id' => Proposal::factory(),
            'score' => fake()->numberBetween(-3, 3),
        ];
    }
}
