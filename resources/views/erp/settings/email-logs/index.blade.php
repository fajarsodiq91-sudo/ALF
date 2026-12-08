<x-layouts.erp title="Email Log">
    <div class="max-w-6xl">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <p class="text-sm text-gray-500">Every email the application sends automatically, newest first.</p>
            <form method="GET" class="flex gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search subject or recipient" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-brand focus:ring-brand">
                <button type="submit" class="rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white shadow-sm">Search</button>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-md border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Sent</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Subject</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Recipients</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Type</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-600">{{ $log->sent_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ $log->subject ?: '(no subject)' }}</td>
                            <td class="px-4 py-3 text-gray-600 break-all">{{ $log->recipients }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $log->mailable ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('settings.email-logs.show', $log) }}" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle transition text-brand hover:bg-brand-50 hover:text-brand-dark" data-tip="View" aria-label="View"><x-erp.action-icon name="slip" /></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No emails sent yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $logs->links() }}</div>
    </div>
</x-layouts.erp>
