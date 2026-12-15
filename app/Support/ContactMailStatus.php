<?php

namespace App\Support;

enum ContactMailStatus: string
{
    case Pending = 'pending';
    case Sending = 'sending';
    case Accepted = 'accepted';
    case Retry = 'retry';
    case Unknown = 'unknown';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Wacht op verzending',
            self::Sending => 'Wordt verzonden',
            self::Accepted => 'Door Gmail geaccepteerd',
            self::Retry => 'Nieuwe poging gepland',
            self::Unknown => 'Verzending onzeker. Controleer je inbox.',
            self::Failed => 'Verzending mislukt',
        };
    }
}
