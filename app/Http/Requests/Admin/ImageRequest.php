<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;

abstract class ImageRequest extends FormRequest
{
    /** @return array<string, list<string|Closure>> */
    protected function imageRules(string $field): array
    {
        return [
            $field => [
                'bail', 'nullable', 'string', 'max:2048', 'url:https',
                function (string $attribute, string $value, Closure $fail): void {
                    if (parse_url($value, PHP_URL_USER) !== null || ! filter_var($value, FILTER_VALIDATE_URL)) {
                        $fail('Gebruik een geldige, openbare HTTPS-link zonder inloggegevens.');
                    }
                },
            ],
            $field.'_upload' => [
                'nullable', ...$this->uploadRules(),
                'prohibits:'.$field,
            ],
            'remove_'.$field => ['sometimes', 'accepted', 'prohibits:'.$field.','.$field.'_upload'],
        ];
    }

    /** @return list<string> */
    protected function uploadRules(): array
    {
        return [
            'bail', 'file', 'max:2048', 'extensions:jpg,jpeg,png,webp',
            'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=4096,max_height=4096',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            '*.prohibits' => 'Kies één actie per afbeelding. Upload, vul een link in of verwijder de afbeelding.',
            '*.uploaded' => 'Uploaden mislukt. Kies een bestand van maximaal 2 MB.',
        ];
    }
}
