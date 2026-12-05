<x-layouts.erp title="Tax Payments">
    @php
        $routeBase = 'finance.tax-payments';
        $noun = 'tax payment';
        $hasFilters = $filters['period'] !== 'all' || $filters['type'];
        $typeClasses = ['vat' => 'text-blue-600', 'withholding' => 'text-amber-600', 'final' => 'text-violet-600'];
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="max-w-3xl text-sm text-gray-500">Tax remitted to the tax office. Each payment leaves the chosen account and is recorded as an expense under "Tax Payments".</p>
            @can('finance.manage')
                @include('erp.finance._add-button', ['href' => route('finance.tax-payments.create'), 'label' => 'Record Tax Payment'])
            @endcan
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($byType as $type => $total)
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ $types[$type] }} paid · {{ $periods[$filters['period']] }}</p>
                    <p class="mt-2 text-2xl font-bold {{ $total > 0 ? ($typeClasses[$type] ?? 'text-gray-900') : 'text-gray-400' }}"><x-erp.money :amount="$total" /></p>
                </div>
            @endforeach
        </div>

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            @include('erp.finance._period-tabs', ['routeName' => $routeBase])

            <select name="type" onchange="this.form.submit()" class="rounded-lg border-gray-200 py-1.5 text-sm shadow-sm">
                <option value="">All tax types</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>

            @if ($hasFilters)
                <a href="{{ route($routeBase) }}" class="text-sm font-medium text-gray-500 hover:text-gray-800">Reset</a>
            @endif

            <a href="{{ route('finance.reports.tax-summary') }}" class="ml-auto text-sm font-medium text-blue-600 hover:text-blue-700">What is still outstanding? →</a>
        </form>

        @if ($payments->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                @if ($hasFilters)
                    <p class="text-sm font-medium text-gray-700">No tax payment matches these filters.</p>
                    <a href="{{ route($routeBase) }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Clear filters</a>
                @else
                    <p class="text-sm font-medium text-gray-700">No tax payments recorded yet.</p>
                @endif
            </div>
        @else
            <div class="hidden overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm md:block">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Date</th>
                            <th class="px-4 py-3 text-left font-semibold">Tax</th>
                            <th class="px-4 py-3 text-left font-semibold">Tax period</th>
                            <th class="px-4 py-3 text-left font-semibold">Account</th>
                            <th class="px-4 py-3 text-right font-semibold">Amount</th>
                            <th class="px-4 py-3 text-left font-semibold">Proof</th>
                            @can('finance.manage')
                                <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($payments as $payment)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $payment->payment_date->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900">{{ $types[$payment->tax_type] ?? $payment->tax_type }}</p>
                                    <p class="text-xs text-gray-500"><span class="font-mono">{{ $payment->payment_number }}</span>@if ($payment->reference) · Ref {{ $payment->reference }}@endif</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3"><span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $payment->period)->format('M Y') }}</span></td>
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $payment->account->name }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right"><x-erp.money :amount="-$payment->amount" class="font-semibold text-rose-600" /></td>
                                <td class="px-4 py-3"><x-finance.proof-links :record="$payment" /></td>
                                @can('finance.manage')
                                    <td class="whitespace-nowrap px-4 py-3 text-right">@include('erp.finance._transaction-actions', ['transaction' => $payment])</td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="space-y-3 md:hidden">
                @foreach ($payments as $payment)
                    <li class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-medium text-gray-900">{{ $types[$payment->tax_type] ?? $payment->tax_type }} · {{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $payment->period)->format('M Y') }}</p>
                                <p class="text-xs text-gray-500">{{ $payment->payment_date->format('d M Y') }} · {{ $payment->account->name }}</p>
                            </div>
                            <x-erp.money :amount="-$payment->amount" class="font-semibold text-rose-600" />
                        </div>
                        @can('finance.manage')
                            <div class="mt-2 flex justify-end">@include('erp.finance._transaction-actions', ['transaction' => $payment])</div>
                        @endcan
                    </li>
                @endforeach
            </ul>

            @if ($payments->hasPages())
                <div class="mt-4">{{ $payments->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.erp>
