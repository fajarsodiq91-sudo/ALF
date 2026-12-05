{{-- Expects: $description; optional $actions (HTML string) via slot-like variable --}}
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <a href="{{ route('finance.reports.index') }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 shadow-sm transition hover:text-gray-900" aria-label="Back to Reports" title="Back to Reports">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
        </a>
        <p class="text-sm text-gray-500">{{ $description }}</p>
    </div>
    {{ $actions ?? '' }}
</div>
