<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{9,15}$/'],
            'company' => ['nullable', 'string', 'max:150'],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], ['terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan.', 'phone.regex' => 'Nomor WhatsApp tidak valid.'])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => strtolower($input['email']),
            'phone' => $input['phone'],
            'company' => $input['company'] ?? null,
            'password' => Hash::make($input['password']),
        ]);
    }
}
