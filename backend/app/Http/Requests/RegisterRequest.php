<?php

namespace App\Http\Requests;

use App\Rules\AllowedPassword;

class RegisterRequest extends SignInRequest
{
    /** Whether the email is taken is decided by the database, after the attempt is counted. */
    public function rules(): array
    {
        $email = $this->input('email');

        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['bail', 'required', 'string', 'min:8', new AllowedPassword(is_string($email) ? $email : ''), 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The two passwords are different.',
        ];
    }
}
