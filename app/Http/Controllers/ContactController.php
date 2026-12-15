<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function __invoke(ContactRequest $request): RedirectResponse
    {
        $contact = $request->safe()->only(['name', 'email', 'message']);
        $preferences = [];
        if ($serviceId = $request->validated('service_id')) {
            $preferences[] = 'Dienst: '.Service::findOrFail($serviceId)->title;
        }
        if ($date = $request->date('preferred_date', 'Y-m-d')) {
            $preferences[] = 'Voorkeursdatum: '.$date->format('d/m/Y');
        }
        if ($preferences) {
            $contact['message'] = implode("\n", $preferences)."\n\n".$contact['message'];
        }
        ContactMessage::create($contact);

        return redirect(route('home').'#contact', 303)
            ->with('received', 'Bedankt! Je bericht is ontvangen. Ik neem contact met je op via e-mail.');
    }
}
