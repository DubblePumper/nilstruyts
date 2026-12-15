<?php

namespace App\Console\Commands;

use App\Models\ContactMessage;
use App\Support\ContactMailStatus;
use App\Support\RasendoMail;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Log;

#[Signature('portfolio:deliver-mail {--test : Verstuur eenmalig alleen een technisch testbericht}')]
#[Description('Verstuur openstaande contactaanvragen via de lokale maildienst.')]
class DeliverContactMail extends Command
{
    private const array RETRY_MINUTES = [1 => 1, 2 => 5, 3 => 15, 4 => 60];

    public function handle(RasendoMail $mail): int
    {
        if (! RasendoMail::configured()) {
            if ($this->option('test')) {
                $this->error('De maildienst is niet ingesteld.');

                return self::FAILURE;
            }

            return self::SUCCESS;
        }

        if ($this->option('test')) {
            $status = $mail->sendTest();
            $this->line($status->value);

            return $status === ContactMailStatus::Accepted ? self::SUCCESS : self::FAILURE;
        }

        // A terminated process may already have handed off a message.
        $expired = ContactMessage::where('mail_status', ContactMailStatus::Sending)
            ->where('mail_due_at', '<=', now())
            ->update(['mail_status' => ContactMailStatus::Unknown, 'mail_due_at' => null]);
        if ($expired) {
            Log::warning('Contactmail zonder bevestiging.', ['count' => $expired]);
        }

        $due = ContactMessage::whereIn('mail_status', [ContactMailStatus::Pending, ContactMailStatus::Retry])
            ->where('mail_due_at', '<=', now())
            ->orderBy('mail_due_at')->orderBy('id')->limit(2)->get();

        $started = hrtime(true);
        foreach ($due as $inquiry) {
            // Reserve enough time for one final socket timeout before the next tick.
            if (hrtime(true) - $started > 20_000_000_000 || $this->deliver($inquiry, $mail) !== ContactMailStatus::Accepted) {
                break;
            }
        }

        return self::SUCCESS;
    }

    private function deliver(ContactMessage $inquiry, RasendoMail $mail): ?ContactMailStatus
    {
        $attempt = $inquiry->mail_attempts + 1;
        $claimed = ContactMessage::where('mail_id', $inquiry->mail_id)
            ->where('mail_status', $inquiry->mail_status)
            ->where('mail_attempts', $inquiry->mail_attempts)
            ->where('mail_due_at', '<=', now())
            ->update([
                'mail_status' => ContactMailStatus::Sending,
                'mail_attempts' => $attempt,
                'mail_due_at' => now()->addMinutes(2),
            ]);

        if (! $claimed) {
            return null;
        }

        try {
            $status = $mail->send($inquiry);
        } catch (DecryptException) {
            $status = ContactMailStatus::Failed;
        }

        $next = null;
        if ($status === ContactMailStatus::Retry) {
            if (isset(self::RETRY_MINUTES[$attempt])) {
                $next = now()->addMinutes(self::RETRY_MINUTES[$attempt]);
            } else {
                $status = ContactMailStatus::Failed;
            }
        }

        ContactMessage::where('mail_id', $inquiry->mail_id)
            ->where('mail_status', ContactMailStatus::Sending)
            ->where('mail_attempts', $attempt)
            ->update(['mail_status' => $status, 'mail_due_at' => $next]);

        if ($status !== ContactMailStatus::Accepted) {
            Log::warning('Contactmail niet bevestigd.', ['status' => $status->value, 'attempt' => $attempt]);
        }

        return $status;
    }
}
