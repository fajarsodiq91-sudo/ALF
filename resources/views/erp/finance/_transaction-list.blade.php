{{--
    Shared list for income and expenses.
    Expects: $type ('income'|'expense'), $transactions, $filters, $summary, $periods, $categories, $accounts
--}}
@php
    $isIncome = $type === 'income';
    $routeBase = $isIncome ? 'finance.income' : 'finance.expenses';
    $noun = $isIncome ? 'income' : 'expense';
    $partyLabel = $isIncome ? 'Source' : 'Payee';
    $amountClass = $isIncome ? 'text-emerald-600' : 'text-rose-600';
    $hasFilters = $filters['period'] !== 'all' || $filters['category'] || $filters['account'] || $filters['q'] !== '';
    $periodLabel = $periods[$filters['period']];
    $taxLine = function ($transaction) use ($isIncome) {
        $type = $transaction->tax->type;
        $sign = $type === 'vat' ? '+' : ($isIncome && $type === 'final' ? '' : '−');

        return $sign.'Rp '.number_format($transaction->tax_amount, 0, ',', '.').($isIncome && $type === 'final' ? ' accrued' : '');
    };
@endphp

<div class="max-w-7xl">
    <x-erp.flash />

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-500">{{ $intro }}</p>
        @can('finance.manage')
            <a href="{{ route($routeBase.'.create') }}" class="inline-flex items-center gap-1.5 rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-150 hover:-translate-y-px hover:from-brand-dark hover:to-brand-dark hover:shadow-md active:translate-y-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Record {{ ucfirst($noun) }}
            </a>
        @endcan
    </div>

    <!-- Summary -->
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">Total {{ $noun }} · {{ $periodLabel }}</p>
            <p class="mt-2 text-2xl font-bold {{ $amountClass }}"><x-erp.money :amount="$summary['total']" /></p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">Transactions</p>
            <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($summary['count'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-gray-500">Top category</p>
            @if ($summary['top_category'])
                <p class="mt-2 truncate text-lg font-bold text-gray-900">{{ $summary['top_category'] }}</p>
                <p class="text-xs text-gray-500">
                    <x-erp.money :amount="$summary['top_category_total']" />
                    @if ($summary['total'] > 0) · {{ round($summary['top_category_total'] / $summary['total'] * 100) }}% @endif
                </p>
            @else
                <p class="mt-2 text-lg font-bold text-gray-300">—</p>
            @endif
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        <div class="inline-flex rounded-lg border border-gray-200 bg-white p-0.5 shadow-sm">
            @foreach ($periods as $key => $label)
                <a href="{{ route($routeBase, array_filter([...$filters, 'period' => $key === 'all' ? null : $key])) }}"
                   @class(['rounded-md px-3 py-1.5 text-sm font-medium transition', 'bg-gray-900 text-white' => $filters['period'] === $key, 'text-gray-600 hover:bg-gray-100' => $filters['period'] !== $key])>{{ $label }}</a>
            @endforeach
        </div>

        @if ($filters['period'] !== 'all')
            <input type="hidden" name="period" value="{{ $filters['period'] }}">
        @endif

        <select name="category" onchange="this.form.submit()" class="rounded-lg border-gray-200 py-1.5 text-sm shadow-sm">
            <option value="">All categories</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>

        <select name="account" onchange="this.form.submit()" class="rounded-lg border-gray-200 py-1.5 text-sm shadow-sm">
            <option value="">All accounts</option>
            @foreach ($accounts as $account)
                <option value="{{ $account->id }}" @selected($filters['account'] === $account->id)>{{ $account->name }}</option>
            @endforeach
        </select>

        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search {{ strtolower($partyLabel) }}, number…" class="w-full rounded-lg border-gray-200 py-1.5 text-sm shadow-sm sm:w-56">

        @if ($hasFilters)
            <a href="{{ route($routeBase) }}" class="text-sm font-medium text-gray-500 hover:text-gray-800">Reset</a>
        @endif
    </form>

    @if ($transactions->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full {{ $isIncome ? 'bg-emerald-50 text-emerald-500' : 'bg-rose-50 text-rose-500' }}">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $isIncome ? 'M19 14l-7 7m0 0l-7-7m7 7V3' : 'M5 10l7-7m0 0l7 7m-7-7v18' }}" /></svg>
            </div>
            @if ($hasFilters)
                <p class="mt-3 text-sm font-medium text-gray-700">No {{ $noun }} matches these filters.</p>
                <a href="{{ route($routeBase) }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Clear filters</a>
            @else
                <p class="mt-3 text-sm font-medium text-gray-700">{{ $emptyText }}</p>
                @can('finance.manage')
                    <a href="{{ route($routeBase.'.create') }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Record the first {{ $noun }} →</a>
                @endcan
            @endif
        </div>
    @else
        <!-- Desktop table -->
        <div class="hidden overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm md:block">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Date</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ $partyLabel }}</th>
                        <th class="px-4 py-3 text-left font-semibold">Category</th>
                        <th class="px-4 py-3 text-left font-semibold">Account</th>
                        <th class="px-4 py-3 text-right font-semibold">Tax</th>
                        <th class="px-4 py-3 text-right font-semibold">Total</th>
                        <th class="px-4 py-3 text-left font-semibold">Proof</th>
                        @can('finance.manage')
                            <th class="px-4 py-3 text-right font-semibold"><span class="sr-only">Actions</span></th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($transactions as $transaction)
                        @php $auto = ! $isIncome && $transaction->payment_method === 'Monthly Bank Fee'; @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $transaction->transaction_date->format('d M Y') }}</td>
                            <td class="max-w-xs px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="truncate font-medium text-gray-900">{{ $isIncome ? $transaction->source : $transaction->payee }}</span>
                                    @if ($auto)
                                        <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600" title="Recorded automatically">Auto</span>
                                    @endif
                                </div>
                                <p class="truncate text-xs text-gray-500" title="{{ $transaction->description }}"><span class="font-mono">{{ $transaction->transaction_number }}</span>@if ($transaction->description) · {{ $transaction->description }}@endif</p>
                            </td>
                            <td class="px-4 py-3"><span class="inline-block rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">{{ $transaction->category->name }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $transaction->account->name }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right text-xs text-gray-500">
                                @if ($transaction->tax)
                                    <span class="block text-gray-600">{{ $transaction->tax->name }}</span>{{ $taxLine($transaction) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right">
                                <x-erp.money :amount="$isIncome ? $transaction->amount : -$transaction->amount" :sign="$isIncome" class="font-semibold {{ $amountClass }}" />
                                @if ($transaction->tax)
                                    <span class="block text-xs text-gray-400">of <x-erp.money :amount="$transaction->subtotal" /></span>
                                @endif
                            </td>
                            <td class="px-4 py-3"><x-finance.proof-links :record="$transaction" /></td>
                            @can('finance.manage')
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    @include('erp.finance._transaction-actions')
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Mobile cards -->
        <ul class="space-y-3 md:hidden">
            @foreach ($transactions as $transaction)
                <li class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-medium text-gray-900">{{ $isIncome ? $transaction->source : $transaction->payee }}</p>
                            <p class="text-xs text-gray-500">{{ $transaction->transaction_date->format('d M Y') }} · {{ $transaction->account->name }}</p>
                        </div>
                        <x-erp.money :amount="$isIncome ? $transaction->amount : -$transaction->amount" :sign="$isIncome" class="font-semibold {{ $amountClass }}" />
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">{{ $transaction->category->name }}</span>
                            @if (! $isIncome && $transaction->payment_method === 'Monthly Bank Fee')
                                <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600">Auto</span>
                            @endif
                            @if ($transaction->hasProof())
                                <x-finance.proof-links :record="$transaction" />
                            @endif
                        </div>
                        @can('finance.manage')
                            <div class="shrink-0">@include('erp.finance._transaction-actions')</div>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($transactions->hasPages())
            <div class="mt-4">{{ $transactions->links() }}</div>
        @endif
    @endif
</div>
