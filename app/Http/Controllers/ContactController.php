<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;

class ContactController extends Controller
{
    public function __invoke(ContactRequest $request): RedirectResponse
    {
        ContactMessage::create($request->safe()->only(['name', 'email', 'message']));

        return redirect(route('home').'#contact', 303)
            ->with('received', 'Bedankt! Je bericht is ontvangen. Ik neem contact met je op via e-mail.');
    }
}
