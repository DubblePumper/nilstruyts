<?php

namespace App\Http\Requests\Admin;

use App\Rules\VideoUrl;

class SettingRequest extends ImageRequest
{
    /** @return array<string, array> */
    public function rules(): array
    {
        return [
            'brand' => ['required', 'string', 'max:120'],
            'tagline' => ['required', 'string', 'max:120'],
            'intro' => ['required', 'string', 'max:500'],
            'about' => ['required', 'string', 'max:5000'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?(?=(?:\D*\d){6})[0-9 .()\/-]+$/D'],
            'domain' => ['nullable', 'string', 'max:253', 'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/iD'],
            'showreel' => ['bail', 'nullable', 'string', 'max:2048', new VideoUrl],
            ...$this->imageRules('logo'),
            ...$this->imageRules('portrait'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'phone.regex' => 'Vul een geldig telefoonnummer in.',
            'domain.regex' => 'Vul alleen de domeinnaam in, zonder https:// of pad.',
        ];
    }
}
