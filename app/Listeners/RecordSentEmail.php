<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mime\Address;
use Throwable;

/** Keeps a copy of every email the application sends so staff can review it under Settings → Email Log. */
class RecordSentEmail
{
    public function handle(MessageSent $event): void
    {
        try {
            $message = $event->message;
            $recipients = collect([...$message->getTo(), ...$message->getCc(), ...$message->getBcc()])
                ->map(fn (Address $address) => $address->getAddress())
                ->unique()
                ->implode(', ');

            EmailLog::create([
                'mailable' => isset($event->data['__laravel_mailable']) ? class_basename($event->data['__laravel_mailable']) : null,
                'subject' => $message->getSubject(),
                'recipients' => $recipients,
                'body' => $message->getHtmlBody() ?? $message->getTextBody(),
                'sent_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Could not record the sent email.', ['error' => $exception->getMessage()]);
        }
    }
}
