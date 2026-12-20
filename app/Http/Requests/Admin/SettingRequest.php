<?php

namespace App\Http\Requests\Admin;

use App\Rules\Mp4Video;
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
            'showreel_upload' => [
                'bail', 'nullable', 'file', 'max:81920', 'extensions:mp4', 'mimetypes:video/mp4',
                'prohibits:showreel', new Mp4Video,
            ],
            'remove_showreel' => ['sometimes', 'accepted', 'prohibits:showreel,showreel_upload'],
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
            'showreel_upload.file' => 'Kies een MP4-bestand.',
            'showreel_upload.extensions' => 'Gebruik een bestand met de extensie .mp4.',
            'showreel_upload.mimetypes' => 'Gebruik een MP4-video.',
            'showreel_upload.max' => 'Kies een MP4-bestand van maximaal 80 MB.',
            'showreel_upload.uploaded' => 'Uploaden mislukt. Kies een MP4-bestand van maximaal 80 MB.',
            'showreel_upload.prohibits' => 'Kies een bestand of vul een videolink in.',
            'remove_showreel.prohibits' => 'Je kunt de showreel niet tegelijk verwijderen en vervangen.',
            'remove_showreel.accepted' => 'Vink aan om de showreel te verwijderen.',
        ];
    }
}
