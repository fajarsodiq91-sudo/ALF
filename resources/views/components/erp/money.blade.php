@props(['amount', 'sign' => false, 'compact' => false])

@php
    $value = (float) $amount;
    $full = 'Rp ' . number_format(abs($value), 0, ',', '.');
    $text = $full;

    if ($compact && abs($value) >= 1_000_000) {
        $units = [[1_000_000_000_000, 'T'], [1_000_000_000, 'M'], [1_000_000, 'jt']];
        foreach ($units as [$size, $suffix]) {
            if (abs($value) >= $size) {
                $text = 'Rp ' . rtrim(rtrim(number_format(abs($value) / $size, 1, ',', '.'), '0'), ',') . ' ' . $suffix;
                break;
            }
        }
    }

    $prefix = $value < 0 ? '−' : ($sign && $value > 0 ? '+' : '');
@endphp

<span {{ $attributes->class('tabular-nums whitespace-nowrap') }} title="{{ $prefix }}{{ $full }}">{{ $prefix }}{{ $text }}</span>
