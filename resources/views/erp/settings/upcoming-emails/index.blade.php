<x-layouts.erp title="Upcoming Emails">
    <div class="max-w-6xl">
        <x-erp.flash />

        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <p class="text-sm text-gray-500 max-w-2xl">
                Emails the application will send on its own schedule: meeting reminders, the staff's daily summary and payment invoices.
                Open one to see its content, change its recipients or text, skip it, or send it now.
                Emails triggered by an action (an approval, a new order…) go out at that moment and appear in the <a href="{{ route('settings.email-logs.index') }}" class="text-brand hover:text-brand-dark">Email Log</a>.
            </p>
            <form method="GET">
                <select name="days" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-brand focus:ring-brand">
                    @foreach ([1 => 'Today & tomorrow', 7 => 'Next 7 days', 14 => 'Next 14 days', 31 => 'Next 31 days'] as $value => $label)
                        <option value="{{ $value }}" @selected($days === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-md border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">When</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Email</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">To</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($emails as $email)
                        @php($override = $overrides->get($email->key))
                        <tr @class(['opacity-60' => $override?->skip || $override?->sent_at])>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                                {{ $email->sendAt?->format('D, d M Y H:i') ?? '—' }}
                                @if ($email->timing)
                                    <div class="text-xs text-gray-400 whitespace-normal max-w-[14rem]">{{ $email->timing }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-800">{{ $email->type }}</div>
                                <div class="text-xs text-gray-500">{{ $email->about }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-600 break-all">
                                {{ $override?->recipients ?? (implode(', ', $email->recipients) ?: 'Nobody') }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if ($override?->sent_at)
                                    <span class="inline-flex rounded-full bg-green-50 text-green-700 px-2 py-0.5 text-xs">Sent manually {{ $override->sent_at->format('d M H:i') }}</span>
                                @elseif ($override?->skip)
                                    <span class="inline-flex rounded-full bg-red-50 text-red-700 px-2 py-0.5 text-xs">Will be skipped</span>
                                @elseif ($override)
                                    <span class="inline-flex rounded-full bg-amber-50 text-amber-700 px-2 py-0.5 text-xs">Changed</span>
                                @else
                                    <span class="inline-flex rounded-full bg-gray-100 text-gray-600 px-2 py-0.5 text-xs">Scheduled</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('settings.upcoming-emails.edit', ['key' => $email->key]) }}" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle transition text-brand hover:bg-brand-50 hover:text-brand-dark" data-tip="View / edit" aria-label="View or edit"><x-erp.action-icon name="edit" /></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No automatic emails scheduled in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.erp>
