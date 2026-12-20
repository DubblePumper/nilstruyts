<?php

namespace App\Http\Requests\Admin;

use App\Models\Project;
use App\Rules\CategoryName;
use App\Rules\VideoUrl;
use Illuminate\Validation\Rule;

class ProjectRequest extends ImageRequest
{
    /** @return array<string, array> */
    public function rules(): array
    {
        $photoIds = array_keys($this->route('project')?->gallery ?? []);

        return [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['bail', 'required', 'string', 'max:80', new CategoryName],
            'role' => ['required', 'string', 'max:160'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'status' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'video' => ['bail', 'nullable', 'string', 'max:2048', new VideoUrl],
            'is_published' => ['required', 'boolean'],
            ...$this->imageRules('image'),
            'gallery_upload' => ['bail', 'array', 'list', 'max:10'],
            'gallery_upload.*' => ['required', ...$this->uploadRules()],
            'new_gallery_alt' => ['array', 'list', 'max:10'],
            'new_gallery_alt.*' => ['nullable', 'string', 'max:200'],
            'gallery_alt' => [$photoIds ? Rule::array($photoIds) : 'prohibited'],
            'gallery_alt.*' => ['nullable', 'string', 'max:200'],
            'remove_gallery' => ['array', 'list', 'max:'.Project::GALLERY_LIMIT],
            'remove_gallery.*' => ['bail', 'required', 'string', 'distinct', Rule::in($photoIds)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'gallery_upload.max' => 'Kies maximaal 10 foto’s per keer.',
            'gallery_alt.array' => 'De galerij is gewijzigd. Open het project opnieuw.',
            'gallery_alt.prohibited' => 'Dit project bevat nog geen foto’s.',
            'remove_gallery.*.in' => 'Deze foto staat niet meer in de galerij van dit project.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'gallery_upload.*' => 'foto :position',
            'gallery_alt.*' => 'de fotobeschrijving',
            'new_gallery_alt.*' => 'de fotobeschrijving',
        ];
    }
}
