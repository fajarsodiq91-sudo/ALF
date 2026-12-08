<x-layouts.erp title="Email Log">
    <div class="max-w-5xl space-y-4">
        <a href="{{ route('settings.email-logs.index') }}" class="text-sm text-brand hover:text-brand-dark">&larr; Back to Email Log</a>

        <div class="bg-white rounded-lg shadow-md border border-gray-200 p-5">
            <dl class="grid grid-cols-1 sm:grid-cols-[8rem_1fr] gap-x-4 gap-y-2 text-sm">
                <dt class="text-gray-500">Subject</dt><dd class="font-medium text-gray-800">{{ $log->subject ?: '(no subject)' }}</dd>
                <dt class="text-gray-500">Recipients</dt><dd class="text-gray-700 break-all">{{ $log->recipients }}</dd>
                <dt class="text-gray-500">Sent</dt><dd class="text-gray-700">{{ $log->sent_at->format('d M Y H:i:s') }}</dd>
                <dt class="text-gray-500">Type</dt><dd class="text-gray-700">{{ $log->mailable ?? '—' }}</dd>
            </dl>
        </div>

        <div class="bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden">
            <iframe src="{{ route('settings.email-logs.body', $log) }}" sandbox class="w-full h-[70vh] border-0" title="Email content"></iframe>
        </div>
    </div>
</x-layouts.erp>
