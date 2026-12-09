<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CaptchaCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // pull() = ambil lalu hapus, jadi satu kode hanya berlaku sekali
        $expected = session()->pull('captcha_code');

        if (! $expected || strtoupper(trim((string) $value)) !== $expected) {
            $fail('Kode keamanan salah, silakan coba lagi.');
        }
    }
}