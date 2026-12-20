<?php

namespace App\Http\Requests\Admin;

use App\Rules\CategoryName;
use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    /** @return array<string, list<string|CategoryName>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:80', new CategoryName],
        ];
    }
}
