<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class EmailLogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $logs = EmailLog::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('subject', 'like', "%{$search}%")
                ->orWhere('recipients', 'like', "%{$search}%")))
            ->latest('sent_at')
            ->select(['id', 'mailable', 'subject', 'recipients', 'sent_at'])
            ->paginate(25)
            ->withQueryString();

        return view('erp.settings.email-logs.index', ['logs' => $logs, 'search' => $search]);
    }

    public function show(EmailLog $emailLog): View
    {
        return view('erp.settings.email-logs.show', ['log' => $emailLog]);
    }

    /** The email's own HTML, served for the sandboxed preview frame. */
    public function body(EmailLog $emailLog): Response
    {
        return response($emailLog->body ?? '', 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => "sandbox; default-src 'none'; img-src * data:; style-src 'unsafe-inline' *; font-src *",
        ]);
    }
}
