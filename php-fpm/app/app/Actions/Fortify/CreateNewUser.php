<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        if (is_string($input['login'] ?? null)) {
            $input['login'] = Str::lower($input['login']);
        }

        Validator::make($input, [
            'login' => $this->loginRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['login'],
            'login' => $input['login'],
            'password' => $input['password'],
        ]);
    }
}
