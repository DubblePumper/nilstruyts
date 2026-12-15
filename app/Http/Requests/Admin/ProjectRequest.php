<?php

namespace App\Http\Requests\Admin;

use App\Rules\VideoUrl;

class ProjectRequest extends ImageRequest
{
    /** @return array<string, array> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'role' => ['required', 'string', 'max:160'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'status' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'video' => ['bail', 'nullable', 'string', 'max:2048', new VideoUrl],
            'is_published' => ['required', 'boolean'],
            ...$this->imageRules('image'),
        ];
    }
}
