@props(['label', 'amount', 'previous' => null, 'previousLabel' => null, 'tone' => 'neutral', 'icon' => 'wallet', 'higherIsBetter' => true])

@php
    $tones = [
        'income' => ['bg-emerald-50 text-emerald-600', 'text-gray-900'],
        'expense' => ['bg-rose-50 text-rose-600', 'text-gray-900'],
        'neutral' => ['bg-blue-50 text-blue-600', (float) $amount < 0 ? 'text-rose-600' : 'text-emerald-600'],
    ];
    [$iconClass, $amountClass] = $tones[$tone];

    $icons = [
        'arrow-down' => 'M19 14l-7 7m0 0l-7-7m7 7V3',
        'arrow-up' => 'M5 10l7-7m0 0l7 7m-7-7v18',
        'wallet' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
    ];

    $change = null;
    if ($previous !== null) {
        $diff = (float) $amount - (float) $previous;
        $pct = (float) $previous != 0.0 ? round($diff / abs((float) $previous) * 100) : null;
        $good = $diff == 0 ? null : (($diff > 0) === $higherIsBetter);
        $change = compact('diff', 'pct', 'good');
    }
@endphp

<div {{ $attributes->class('bg-white rounded-xl border border-gray-200 shadow-sm p-5') }}>
    <div class="flex items-center justify-between">
        <p class="text-sm font-medium text-gray-500">{{ $label }}</p>
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg {{ $iconClass }}">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}" />
            </svg>
        </span>
    </div>

    <p class="mt-3 text-2xl font-bold {{ $amountClass }}"><x-erp.money :amount="$amount" /></p>

    @if ($change)
        <p class="mt-2 text-xs text-gray-500">
            @if ($change['diff'] == 0)
                <span class="font-semibold text-gray-600">Sama</span>
            @else
                <span @class(['font-semibold', 'text-emerald-600' => $change['good'], 'text-rose-600' => ! $change['good']])>
                    {{ $change['diff'] > 0 ? '▲' : '▼' }}
                    @if ($change['pct'] !== null)
                        {{ abs($change['pct']) }}%
                    @else
                        <x-erp.money :amount="abs($change['diff'])" compact />
                    @endif
                </span>
            @endif
            vs {{ $previousLabel }}
        </p>
    @endif
</div>
