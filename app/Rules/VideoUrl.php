<?php

namespace App\Rules;

use App\Support\Video;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class VideoUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $video = is_string($value) && str_starts_with($value, 'https://') ? Video::from($value) : null;
        if (! $video || ($video->isChannel && $attribute !== 'video')) {
            $fail($attribute === 'video'
                ? 'Gebruik een HTTPS-link naar een YouTube-video of -kanaal, Vimeo-video of MP4-bestand.'
                : 'Gebruik een geldige HTTPS-link naar een openbare YouTube-video, Vimeo-video of een MP4-bestand.');
        }
    }
}
