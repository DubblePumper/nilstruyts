<?php

namespace App\Rules;

use App\Support\Video;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class VideoUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Video::from($value)) {
            $fail('Gebruik een geldige HTTPS-link naar een openbare YouTube-video, Vimeo-video of een MP4-bestand.');
        }
    }
}
