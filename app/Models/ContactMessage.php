<?php

namespace App\Models;

use App\Support\ContactMailStatus;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'message'])]
#[Hidden(['name', 'email', 'message', 'mail_id'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    use MassPrunable;

    /** @return Builder<self> */
    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subYearNoOverflow());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'name' => 'encrypted',
            'email' => 'encrypted',
            'message' => 'encrypted',
            'mail_status' => ContactMailStatus::class,
            'mail_due_at' => 'datetime',
            'mail_attempts' => 'integer',
        ];
    }
}
