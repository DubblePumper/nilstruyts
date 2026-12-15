<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:200'],
            'email' => ['bail', 'required', 'string', 'email', 'max:254'],
            'message' => ['bail', 'required', 'string', 'max:5000'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['website.prohibited' => 'Laat het veld voor de website leeg.'];
    }

    protected function getRedirectUrl(): string
    {
        return route('home').'#contact';
    }
}
