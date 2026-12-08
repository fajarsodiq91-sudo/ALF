<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A manual change to one upcoming automatic email, matched by its key:
 * skip it, send it to other addresses, replace its subject and text, or note that it was already sent by hand.
 */
class ScheduledEmailOverride extends Model
{
    protected $fillable = ['key', 'skip', 'recipients', 'subject', 'body', 'sent_at', 'updated_by'];

    protected function casts(): array
    {
        return ['skip' => 'boolean', 'sent_at' => 'datetime'];
    }

    /** @return list<string>|null */
    public function recipientList(): ?array
    {
        if ($this->recipients === null || trim($this->recipients) === '') {
            return null;
        }

        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\s,;]+/', $this->recipients)))));
    }

    public function hasCustomContent(): bool
    {
        return $this->subject !== null || $this->body !== null;
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
