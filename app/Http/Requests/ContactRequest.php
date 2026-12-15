<?php

namespace App\Http\Requests;

use App\Models\Service;
use App\Support\RasendoMail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'email' => ['bail', 'required', 'string', 'max:254', 'email:filter', 'regex:'.RasendoMail::REPLY_TO],
            'service_id' => ['bail', 'nullable', 'integer', Rule::exists(Service::class, 'id')],
            'preferred_date' => ['bail', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.today('Europe/Brussels')->toDateString()],
            'message' => ['bail', 'required', 'string', 'max:5000'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.regex' => 'Vul een geldig e-mailadres in.',
            'service_id.integer' => 'Kies een dienst uit de lijst of laat dit veld leeg.',
            'service_id.exists' => 'Deze dienst is niet meer beschikbaar. Kies opnieuw of laat dit veld leeg.',
            'preferred_date.date_format' => 'Kies een geldige voorkeursdatum.',
            'preferred_date.after_or_equal' => 'Kies vandaag of een latere datum.',
            'website.prohibited' => 'Laat het veld voor de website leeg.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('home').'#contact';
    }
}
