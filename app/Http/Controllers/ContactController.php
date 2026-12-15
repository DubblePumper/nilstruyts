<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use App\Models\Service;
use App\Support\ContactMailStatus;
use App\Support\RasendoMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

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
        $inquiry = new ContactMessage($contact);
        if (RasendoMail::configured()) {
            $inquiry->mail_id = (string) Str::uuid();
            $inquiry->mail_status = ContactMailStatus::Pending;
            $inquiry->mail_attempts = 0;
            $inquiry->mail_due_at = now();
        }
        $inquiry->save();

        return redirect(route('home').'#contact', 303)
            ->with('received', 'Bedankt! Je bericht is ontvangen. Ik neem contact met je op via e-mail.');
    }
}
