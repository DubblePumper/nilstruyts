<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class CategoryName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/\p{Cc}/u', $value) !== 0 || ! preg_match('/[^\p{C}\s]/u', Str::squish($value))) {
            $fail('Vul een categorienaam in op één regel.');
        } elseif (Str::lower(Str::squish($value)) === 'alles') {
            $fail('Kies een andere naam. “Alles” is gereserveerd voor het volledige portfolio.');
        }
    }
}
