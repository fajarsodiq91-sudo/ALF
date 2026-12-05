{{-- Expects: $href, $label --}}
<a href="{{ $href }}" class="inline-flex items-center gap-1.5 rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-150 hover:-translate-y-px hover:from-brand-dark hover:to-brand-dark hover:shadow-md active:translate-y-0">
    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
    {{ $label }}
</a>
