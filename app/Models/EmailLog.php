<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One email the application sent, recorded when the mailer reports it sent. */
class EmailLog extends Model
{
    protected $fillable = ['mailable', 'subject', 'recipients', 'body', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }
}
