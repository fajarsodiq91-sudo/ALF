<?php

namespace App\Services;

use App\Mail\CustomScheduledMail;
use App\Mail\PaymentInvoiceMail;
use App\Mail\StaffMeetingSummary;
use App\Mail\TrainerMeetingReminder;
use App\Mail\TrainingUpdateMail;
use App\Models\Customer;
use App\Models\ScheduledEmailOverride;
use App\Models\TrainingSession;
use App\Models\TrainingSessionMeeting;
use App\Models\TrainingSessionPayment;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The automatic emails sent on a schedule (meeting reminders, the staff's daily summary, payment invoices),
 * described in one place so the scheduler sends exactly what Settings → Upcoming Emails shows,
 * and so a manual change made there (skip, other recipients, rewritten text, already sent) is honoured when it goes out.
 */
class ScheduledEmails
{
    public const SENT = 'sent';

    public const SKIPPED = 'skipped';

    public const FAILED = 'failed';

    public const ALREADY_SENT = 'already-sent';

    /** The scheduler's run times, from routes/console.php. */
    private const SUMMARY_AT = '07:00';

    private const DAY_BEFORE_AT = '08:00';

    private const INVOICES_AT = '08:00';

    /** @return list<PlannedEmail> the customer and trainer reminders of a meeting */
    public static function meetingReminders(TrainingSessionMeeting $meeting, bool $hourBefore): array
    {
        $meeting->loadMissing('session.customer', 'session.participants', 'session.instructor', 'session.program');
        $session = $meeting->session;
        $when = $hourBefore ? 'hour-before' : 'day-before';
        $base = "meeting:{$meeting->id}:{$meeting->meeting_date->toDateString()}:{$when}";
        $type = $hourBefore ? 'Meeting reminder (1 hour before)' : 'Meeting reminder (day before)';
        $about = trim(($session->program?->name ?? 'Training').' — '.$meeting->meeting_date->format('D, d M Y').' '.($meeting->timeRange() ?? ''));
        $sendAt = self::reminderTime($meeting, $hourBefore);

        $heading = $hourBefore ? 'Your meeting starts in 1 hour' : 'Reminder: your meeting is tomorrow';
        $message = $hourBefore ? 'This is a reminder that your meeting starts in about an hour.' : 'This is a reminder that you have a meeting tomorrow.';
        $details = CustomerNotifier::meetingDetails($meeting);

        $emails = $session->participants->prepend($session->customer)->filter()->unique('id')
            ->filter(fn (Customer $customer) => $customer->email)
            ->map(fn (Customer $customer) => new PlannedEmail(
                "{$base}:customer:{$customer->id}", $type, "{$about} · to {$customer->name}", [$customer->email], $sendAt,
                fn () => new TrainingUpdateMail($customer, $heading, $message, $details),
            ))
            ->values()
            ->all();

        $trainer = $session->instructor;

        if ($trainer?->email && $trainer->status !== 'resigned') {
            $emails[] = new PlannedEmail(
                "{$base}:trainer", $type.' — trainer', "{$about} · to trainer {$trainer->name}", [$trainer->email], $sendAt,
                fn () => new TrainerMeetingReminder($trainer, $meeting, $hourBefore),
            );
        }

        return $emails;
    }

    /**
     * The staff's summary sent on the morning of $date, listing that day's and the next day's meetings.
     *
     * @param  Collection<int, TrainingSessionMeeting>  $today
     * @param  Collection<int, TrainingSessionMeeting>  $tomorrow
     */
    public static function staffSummary(Carbon $date, Collection $today, Collection $tomorrow): PlannedEmail
    {
        return new PlannedEmail(
            'staff-summary:'.$date->toDateString(),
            'Daily meeting summary — staff',
            "{$today->count()} meeting(s) on {$date->format('D, d M Y')}, {$tomorrow->count()} the day after",
            self::staffEmails('training.manage'),
            $date->copy()->setTimeFromTimeString(self::SUMMARY_AT),
            fn () => new StaffMeetingSummary($today, $tomorrow),
        );
    }

    /** @param  Collection<int, TrainingSessionPayment>  $payments  unpaid payments of one session, invoiced together */
    public static function invoice(TrainingSession $session, Collection $payments, ?Carbon $sendAt = null, ?string $timing = null): PlannedEmail
    {
        $session->loadMissing('customer', 'program');
        $numbers = $payments->map->invoiceNumber()->implode(', ');

        return new PlannedEmail(
            'invoice:payment:'.$payments->min('id'),
            'Payment invoice',
            "{$numbers} — {$session->customer?->name} · ".($session->program?->name ?? 'Training'),
            $session->customer?->email ? [$session->customer->email] : [],
            $sendAt,
            fn () => new PaymentInvoiceMail($payments),
            $timing,
        );
    }

    /**
     * Sends a planned email, applying any manual change made to it. Never throws: a failure is logged.
     *
     * @return self::SENT|self::SKIPPED|self::FAILED|self::ALREADY_SENT ALREADY_SENT when staff sent it by hand beforehand
     */
    public static function deliver(PlannedEmail $email, bool $force = false): string
    {
        $override = ScheduledEmailOverride::firstWhere('key', $email->key);

        if (! $force && $override?->sent_at) {
            return self::ALREADY_SENT;
        }

        if (! $force && $override?->skip) {
            return self::SKIPPED;
        }

        $recipients = $override?->recipientList() ?? $email->recipients;

        if ($recipients === []) {
            return self::FAILED;
        }

        $sent = 0;

        foreach ($recipients as $recipient) {
            try {
                Mail::to($recipient)->send(self::mailableFor($email, $override));
                $sent++;
            } catch (Throwable $exception) {
                Log::error('Could not send the scheduled email.', ['key' => $email->key, 'to' => $recipient, 'error' => $exception->getMessage()]);
            }
        }

        return $sent > 0 ? self::SENT : self::FAILED;
    }

    /** The mailable that would go out now: the rewritten one if staff changed the text, the normal one otherwise. */
    public static function mailableFor(PlannedEmail $email, ?ScheduledEmailOverride $override = null): Mailable
    {
        if ($override?->hasCustomContent()) {
            $default = self::defaultContent($email);

            return new CustomScheduledMail($override->subject ?? $default['subject'], $override->body ?? $default['body']);
        }

        return ($email->mailable)();
    }

    /** @return array{subject: string, body: string} the normal subject and its plain text, as a starting point to edit */
    public static function defaultContent(PlannedEmail $email): array
    {
        $mailable = ($email->mailable)();
        $content = $mailable->content();
        $text = app(Markdown::class)->renderText($content->markdown, array_merge($mailable->buildViewData(), $content->with))->toHtml();

        return [
            'subject' => $mailable->envelope()->subject,
            'body' => trim(preg_replace("/\n{3,}/", "\n\n", html_entity_decode($text, ENT_QUOTES))),
        ];
    }

    /** @return Collection<int, PlannedEmail> every scheduled email due from now until the end of $days days ahead, soonest first */
    public static function upcoming(int $days = 7): Collection
    {
        $now = now();
        $until = today()->addDays($days)->endOfDay();
        $emails = collect();

        $meetings = TrainingSessionMeeting::query()
            ->with('session.program', 'session.customer', 'session.participants', 'session.instructor')
            ->where('is_completed', false)
            ->whereHas('session', fn ($query) => $query->where('status', '!=', 'cancelled'))
            ->whereDate('meeting_date', '>=', today())
            ->whereDate('meeting_date', '<=', $until->copy()->addDay())
            ->get();

        foreach ($meetings as $meeting) {
            foreach ([false, true] as $hourBefore) {
                $stamp = $hourBefore ? $meeting->hour_before_reminded_at : $meeting->day_before_reminded_at;
                $at = self::reminderTime($meeting, $hourBefore);

                if ($stamp === null && $at !== null && $at->gte($now->copy()->startOfMinute()) && $at->lte($until)) {
                    $emails->push(...self::meetingReminders($meeting, $hourBefore));
                }
            }
        }

        for ($date = today(); $date->lte($until); $date = $date->copy()->addDay()) {
            if ($date->copy()->setTimeFromTimeString(self::SUMMARY_AT)->lt($now)) {
                continue;
            }

            $today = self::meetingsOn($meetings, $date);
            $tomorrow = self::meetingsOn($meetings, $date->copy()->addDay());

            if ($today->isNotEmpty() || $tomorrow->isNotEmpty()) {
                $emails->push(self::staffSummary($date, $today, $tomorrow));
            }
        }

        $emails->push(...self::upcomingInvoices($until));

        return $emails->sortBy(fn (PlannedEmail $email) => $email->sendAt?->timestamp ?? PHP_INT_MAX)->values();
    }

    public static function find(string $key): ?PlannedEmail
    {
        return self::upcoming(31)->first(fn (PlannedEmail $email) => $email->key === $key);
    }

    /** When the scheduler will send a meeting's reminder, or null when it cannot (the hour-before one needs a start time). */
    private static function reminderTime(TrainingSessionMeeting $meeting, bool $hourBefore): ?Carbon
    {
        if (! $hourBefore) {
            return $meeting->meeting_date->copy()->subDay()->setTimeFromTimeString(self::DAY_BEFORE_AT);
        }

        $start = $meeting->startsAt();

        if ($start === null || $start->lte(now())) {
            return null;
        }

        return $start->copy()->subHour()->max(now()->addMinute()->startOfMinute());
    }

    /** @return Collection<int, TrainingSessionMeeting> */
    private static function meetingsOn(Collection $meetings, Carbon $date): Collection
    {
        return $meetings->filter(fn ($meeting) => $meeting->meeting_date->isSameDay($date))
            ->sortBy(fn ($meeting) => $meeting->start_time ?? '99')->values();
    }

    /** @return list<PlannedEmail> each session's not-yet-invoiced payments, grouped by the morning their invoice is expected to go out */
    private static function upcomingInvoices(Carbon $until): array
    {
        $sessions = TrainingSession::query()
            ->with('customer', 'program', 'meetings', 'payments')
            ->whereNotNull('customer_id')
            ->where('status', '!=', 'cancelled')
            ->whereHas('payments', fn ($query) => $query->whereNull('income_transaction_id')->whereNull('invoice_sent_at'))
            ->get();

        $emails = [];

        foreach ($sessions as $session) {
            if (! $session->customer?->email) {
                continue;
            }

            $session->payments
                ->filter(fn (TrainingSessionPayment $payment) => ! $payment->isPaid() && $payment->invoice_sent_at === null)
                ->map(fn (TrainingSessionPayment $payment) => [$payment, ...self::expectedInvoiceTime($session, $payment)])
                ->filter(fn (array $row) => $row[1] !== null && $row[1]->lte($until))
                ->groupBy(fn (array $row) => $row[1]->toDateTimeString())
                ->each(function (Collection $rows) use ($session, &$emails) {
                    $emails[] = self::invoice($session, $rows->pluck(0)->values(), $rows->first()[1], $rows->first()[2]);
                });
        }

        return $emails;
    }

    /** @return array{0: ?Carbon, 1: ?string} the morning run that should send it, and a note when that is only an estimate */
    private static function expectedInvoiceTime(TrainingSession $session, TrainingSessionPayment $payment): array
    {
        $nextRun = function (Carbon $day) {
            $run = $day->copy()->setTimeFromTimeString(self::INVOICES_AT);

            return $run->lt(now()) ? $run->addDay() : $run;
        };

        if ($payment->isDue()) {
            return [$nextRun(today()), null];
        }

        $meetings = $session->meetings->values();

        if ($payment->due_after_completion) {
            $last = $meetings->last();

            return $last ? [$nextRun($last->meeting_date->copy()->addDay()), 'Estimate: once every meeting is marked completed'] : [null, null];
        }

        $meeting = $meetings->get($payment->due_meeting_number - 1);

        return $meeting ? [$nextRun($meeting->meeting_date), "On the day of meeting {$payment->due_meeting_number}, or earlier if it is marked completed"] : [null, null];
    }

    /** @return list<string> */
    private static function staffEmails(string $permission): array
    {
        try {
            return User::permission($permission)->where('is_active', true)->whereNotNull('email')->pluck('email')->unique()->values()->all();
        } catch (Throwable $exception) {
            Log::error('Could not find who to notify.', ['permission' => $permission, 'error' => $exception->getMessage()]);

            return [];
        }
    }
}
