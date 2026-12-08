<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ScheduledEmailOverride;
use App\Services\PlannedEmail;
use App\Services\ScheduledEmails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class UpcomingEmailController extends Controller
{
    public function index(Request $request): View
    {
        $days = in_array((int) $request->query('days'), [1, 7, 14, 31], true) ? (int) $request->query('days') : 7;
        $emails = ScheduledEmails::upcoming($days);
        $overrides = ScheduledEmailOverride::whereIn('key', $emails->pluck('key'))->get()->keyBy('key');

        return view('erp.settings.upcoming-emails.index', ['emails' => $emails, 'overrides' => $overrides, 'days' => $days]);
    }

    public function edit(Request $request): View
    {
        $email = $this->planned($request);
        $override = ScheduledEmailOverride::firstWhere('key', $email->key);

        return view('erp.settings.upcoming-emails.edit', [
            'email' => $email,
            'override' => $override,
            'default' => ScheduledEmails::defaultContent($email),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $email = $this->planned($request);
        $data = $request->validate([
            'skip' => ['boolean'],
            'recipients' => ['nullable', 'string', 'max:2000'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
        ]);

        $addresses = array_filter(array_map('trim', preg_split('/[\s,;]+/', $data['recipients'] ?? '')));
        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_EMAIL)) {
                return back()->withInput()->withErrors(['recipients' => "\"{$address}\" is not a valid email address."]);
            }
        }

        $default = ScheduledEmails::defaultContent($email);
        $recipients = $addresses && array_values($addresses) !== $email->recipients ? implode(', ', $addresses) : null;
        $subject = trim($data['subject']) !== $default['subject'] ? trim($data['subject']) : null;
        $body = $this->normalise($data['body']) !== $this->normalise($default['body']) ? trim($data['body']) : null;
        $skip = (bool) ($data['skip'] ?? false);

        $override = ScheduledEmailOverride::firstOrNew(['key' => $email->key]);

        if (! $skip && $recipients === null && $subject === null && $body === null && ! $override->sent_at) {
            $override->exists && $override->delete();

            return redirect()->route('settings.upcoming-emails.index')->with('status', 'No changes kept: this email will go out as normal.');
        }

        $override->fill(['skip' => $skip, 'recipients' => $recipients, 'subject' => $subject, 'body' => $body, 'updated_by' => $request->user()->id])->save();

        return redirect()->route('settings.upcoming-emails.index')->with('status', $skip ? 'This email will not be sent.' : 'Your changes will be used when this email goes out.');
    }

    public function reset(Request $request): RedirectResponse
    {
        ScheduledEmailOverride::where('key', $request->query('key'))->delete();

        return redirect()->route('settings.upcoming-emails.index')->with('status', 'Changes removed: this email will go out as normal.');
    }

    public function sendNow(Request $request): RedirectResponse
    {
        $email = $this->planned($request);

        if (ScheduledEmails::deliver($email, force: true) !== ScheduledEmails::SENT) {
            return back()->with('error', 'The email could not be sent. Check the recipients and the application log.');
        }

        ScheduledEmailOverride::updateOrCreate(['key' => $email->key], ['sent_at' => now(), 'updated_by' => $request->user()->id]);

        return redirect()->route('settings.upcoming-emails.index')->with('status', 'Sent now. It will not be sent again at its scheduled time.');
    }

    /** The email as it would go out now, with any changes applied. */
    public function preview(Request $request): Response
    {
        $email = $this->planned($request);
        $html = ScheduledEmails::mailableFor($email, ScheduledEmailOverride::firstWhere('key', $email->key))->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "sandbox; default-src 'none'; img-src * data:; style-src 'unsafe-inline' *; font-src *",
        ]);
    }

    private function planned(Request $request): PlannedEmail
    {
        $email = ScheduledEmails::find((string) $request->query('key'));
        abort_if($email === null, 404, 'This email is no longer scheduled: it may have been sent already, or what it was about changed.');

        return $email;
    }

    private function normalise(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', $text));
    }
}
