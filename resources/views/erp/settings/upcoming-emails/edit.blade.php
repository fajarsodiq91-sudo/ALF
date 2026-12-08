<x-layouts.erp title="Upcoming Email">
    <div class="max-w-6xl space-y-4">
        <a href="{{ route('settings.upcoming-emails.index') }}" class="text-sm text-brand hover:text-brand-dark">&larr; Back to Upcoming Emails</a>
        <x-erp.flash />

        <div class="bg-white rounded-lg shadow-md border border-gray-200 p-5">
            <dl class="grid grid-cols-1 sm:grid-cols-[9rem_1fr] gap-x-4 gap-y-2 text-sm">
                <dt class="text-gray-500">Email</dt><dd class="font-medium text-gray-800">{{ $email->type }}</dd>
                <dt class="text-gray-500">About</dt><dd class="text-gray-700">{{ $email->about }}</dd>
                <dt class="text-gray-500">Scheduled for</dt>
                <dd class="text-gray-700">{{ $email->sendAt?->format('D, d M Y H:i') ?? '—' }} @if ($email->timing)<span class="text-gray-400">· {{ $email->timing }}</span>@endif</dd>
                <dt class="text-gray-500">Normal recipients</dt><dd class="text-gray-700 break-all">{{ implode(', ', $email->recipients) ?: 'Nobody' }}</dd>
                @if ($override?->sent_at)
                    <dt class="text-gray-500">Sent manually</dt><dd class="text-green-700">{{ $override->sent_at->format('d M Y H:i') }} — it will not go out again at its scheduled time.</dd>
                @endif
                @if ($override?->editor)
                    <dt class="text-gray-500">Last changed by</dt><dd class="text-gray-700">{{ $override->editor->name }}, {{ $override->updated_at->format('d M Y H:i') }}</dd>
                @endif
            </dl>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <form method="POST" action="{{ route('settings.upcoming-emails.update', ['key' => $email->key]) }}" class="bg-white rounded-lg shadow-md border border-gray-200 p-5 space-y-4">
                @csrf
                @method('PUT')

                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="skip" value="0">
                    <input type="checkbox" name="skip" value="1" @checked(old('skip', $override?->skip)) class="rounded border-gray-300 text-brand focus:ring-brand">
                    Do not send this email
                </label>

                <div>
                    <label for="recipients" class="block text-sm font-medium text-gray-700">Recipients</label>
                    <input id="recipients" name="recipients" value="{{ old('recipients', $override?->recipients ?? implode(', ', $email->recipients)) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-brand focus:ring-brand">
                    <p class="mt-1 text-xs text-gray-500">Separate addresses with commas. Each one gets their own copy.</p>
                    @error('recipients')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="subject" class="block text-sm font-medium text-gray-700">Subject</label>
                    <input id="subject" name="subject" value="{{ old('subject', $override?->subject ?? $default['subject']) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-brand focus:ring-brand">
                    @error('subject')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="body" class="block text-sm font-medium text-gray-700">Text</label>
                    <textarea id="body" name="body" rows="16" class="mt-1 w-full rounded-md border-gray-300 text-sm font-mono shadow-sm focus:border-brand focus:ring-brand">{{ old('body', $override?->body ?? $default['body']) }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">Leave the subject and text as they are to send the normal, formatted email. Once you change them, the email is sent as the plain text you wrote.</p>
                    @error('body')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white shadow-sm">Save changes</button>
                </div>
            </form>

            <div class="space-y-4">
                <div class="bg-white rounded-lg shadow-md border border-gray-200 overflow-hidden">
                    <div class="px-4 py-2 border-b border-gray-100 text-xs font-medium text-gray-500">Preview — as it will go out (saved changes included)</div>
                    <iframe src="{{ route('settings.upcoming-emails.preview', ['key' => $email->key]) }}" sandbox class="w-full h-[60vh] border-0" title="Email preview"></iframe>
                </div>

                <div class="flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('settings.upcoming-emails.send', ['key' => $email->key]) }}" onsubmit="return confirm('Send this email now? It will not be sent again at its scheduled time.');">
                        @csrf
                        <button type="submit" class="rounded-md border border-brand px-4 py-2 text-sm font-medium text-brand hover:bg-brand-50">Send now</button>
                    </form>
                    @if ($override)
                        <form method="POST" action="{{ route('settings.upcoming-emails.reset', ['key' => $email->key]) }}" onsubmit="return confirm('Remove your changes and send the normal email?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50">Undo my changes</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.erp>
