<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user logins.
     *
     * @return array<int, Unique|ValidationRule|array<mixed>|string>
     */
    protected function loginRules(?int $userId = null): array
    {
        return [
            ...$this->loginFormatRules(),
            $userId === null
                ? Rule::unique(User::class)
                : Rule::unique(User::class)->ignore($userId),
        ];
    }

    /** @return list<string> */
    protected function loginFormatRules(): array
    {
        return ['required', 'string', 'alpha_dash:ascii', 'max:64'];
    }
}
