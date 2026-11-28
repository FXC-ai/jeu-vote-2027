<?php

namespace App\Http\Resources;

use App\Models\ProposalRating;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ProposalRating */
class ProfileRatingResource extends JsonResource
{
    /** @return array{id: int, text: string, score: int} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->proposal->text,
            'score' => $this->score,
        ];
    }
}
