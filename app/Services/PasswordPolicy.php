<?php

namespace App\Services;

use Illuminate\Validation\Rules\Password;

final class PasswordPolicy
{
    public const HELP = 'Minimal 12 karakter, huruf besar, huruf kecil, angka dan simbol; maksimal 72 byte.';

    public static function rules(): array
    {
        return ['string', 'max:72', Password::min(12)->mixedCase()->numbers()->symbols(),
            static function ($attribute, $value, $fail) {
                if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                    $fail('Kata sandi maksimal 72 byte dan tidak boleh mengandung karakter NUL.');
                }
            }];
    }
}
