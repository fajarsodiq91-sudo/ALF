<x-layouts.erp title="Transfers">
    @php
        $hasFilters = $filters['period'] !== 'all' || $filters['account'];
        $periodLabel = $periods[$filters['period']];
        $routeBase = 'finance.transfers';
        $noun = 'transfer';
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500">Move funds between accounts. Transfers do not affect income or expense totals.</p>
            @can('finance.manage')
                <a href="{{ route('finance.transfers.create') }}" class="inline-flex items-center gap-1.5 rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-150 hover:-translate-y-px hover:from-brand-dark hover:to-brand-dark hover:shadow-md active:translate-y-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    Record Transfer
                </a>
            @endcan
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Total moved · {{ $periodLabel }}</p>
                <p class="mt-2 text-2xl font-bold text-blue-600"><x-erp.money :amount="$summary['total']" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Transfers</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($summary['count'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Admin fees paid</p>
                <p @class(['mt-2 text-2xl font-bold', 'text-rose-600' => $summary['fees'] > 0, 'text-gray-400' => $summary['fees'] == 0])><x-erp.money :amount="$summary['fees']" /></p>
            </div>
        </div>

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            @include('erp.finance._period-tabs', ['routeName' => $routeBase])

            <select name="account" onchange="this.form.submit()" class="rounded-lg border-gray-200 py-1.5 text-sm shadow-sm">
                <option value="">All accounts</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected($filters['account'] === $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>

            @if ($hasFilters)
                <a href="{{ route($routeBase) }}" class="text-sm font-medium text-gray-500 hover:text-gray-800">Reset</a>
            @endif
        </form>

        @if ($transfers->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-500">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                </div>
                @if ($hasFilters)
                    <p class="mt-3 text-sm font-medium text-gray-700">No transfer matches these filters.</p>
                    <a href="{{ route($routeBase) }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Clear filters</a>
                @else
                    <p class="mt-3 text-sm font-medium text-gray-700">No transfers recorded yet.</p>
                    @can('finance.manage')
                        <a href="{{ route('finance.transfers.create') }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Record the first transfer →</a>
                    @endcan
                @endif
            </div>
        @else
            <div class="hidden overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm md:block">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Date</th>
                            <th class="px-4 py-3 text-left font-semibold">From → To</th>
                            <th class="px-4 py-3 text-right font-semibold">Amount</th>
                            <th class="px-4 py-3 text-right font-semibold">Admin Fee</th>
                            <th class="px-4 py-3 text-left font-semibold">Proof</th>
                            @can('finance.manage')
                                <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($transfers as $transfer)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $transfer->transfer_date->format('d M Y') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2 font-medium text-gray-900">
                                        <span>{{ $transfer->fromAccount->name }}</span>
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-label="to"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                                        <span>{{ $transfer->toAccount->name }}</span>
                                    </div>
                                    <p class="max-w-md truncate text-xs text-gray-500" title="{{ $transfer->description }}"><span class="font-mono">{{ $transfer->transfer_number }}</span>@if ($transfer->description) · {{ $transfer->description }}@endif</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold text-gray-900"><x-erp.money :amount="$transfer->amount" /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-500">
                                    @if ($transfer->feeExpense)
                                        <x-erp.money :amount="-$transfer->feeExpense->amount" class="text-rose-600" />
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3"><x-finance.proof-links :record="$transfer" /></td>
                                @can('finance.manage')
                                    <td class="whitespace-nowrap px-4 py-3 text-right">@include('erp.finance._transaction-actions', ['transaction' => $transfer])</td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="space-y-3 md:hidden">
                @foreach ($transfers as $transfer)
                    <li class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 text-sm font-medium text-gray-900">{{ $transfer->fromAccount->name }} <span class="text-blue-500">→</span> {{ $transfer->toAccount->name }}</p>
                            <x-erp.money :amount="$transfer->amount" class="font-semibold text-gray-900" />
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <p class="text-xs text-gray-500">
                                {{ $transfer->transfer_date->format('d M Y') }}
                                @if ($transfer->feeExpense) · fee <x-erp.money :amount="$transfer->feeExpense->amount" class="text-rose-600" />@endif
                            </p>
                            @can('finance.manage')
                                <div class="shrink-0">@include('erp.finance._transaction-actions', ['transaction' => $transfer])</div>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>

            @if ($transfers->hasPages())
                <div class="mt-4">{{ $transfers->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.erp>
