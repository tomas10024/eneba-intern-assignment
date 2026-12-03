<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class AllowedPassword implements ValidationRule
{
    public function __construct(private string $email) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Counted in bytes, because bcrypt ignores the rest. Letters like "ą" take two.
        if (strlen($value) > 72) {
            $fail('Use at most 72 characters. Special letters count as more than one.');

            return;
        }

        // Bcrypt cannot hash a null byte.
        if (str_contains($value, "\0")) {
            $fail('The password contains a character that cannot be used.');

            return;
        }

        $password = Str::lower($value);

        if ($password === $this->email || $password === Str::before($this->email, '@')) {
            $fail('The password must not be your email.');

            return;
        }

        if (in_array($password, require resource_path('data/common-passwords.php'), true)) {
            $fail('This password is too common.');
        }
    }
}
