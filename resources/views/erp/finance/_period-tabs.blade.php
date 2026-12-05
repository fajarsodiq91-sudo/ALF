{{-- Expects: $routeName, $filters (must contain 'period'), $periods --}}
<div class="inline-flex rounded-lg border border-gray-200 bg-white p-0.5 shadow-sm">
    @foreach ($periods as $key => $label)
        <a href="{{ route($routeName, array_filter([...$filters, 'period' => $key === 'all' ? null : $key], fn ($v) => $v !== null && $v !== '')) }}"
           @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', 'bg-gray-900 text-white' => $filters['period'] === $key, 'text-gray-600 hover:bg-gray-100' => $filters['period'] !== $key])>{{ $label }}</a>
    @endforeach
</div>

@if ($filters['period'] !== 'all')
    <input type="hidden" name="period" value="{{ $filters['period'] }}">
@endif
