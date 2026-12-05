<x-layouts.erp title="Transaction Ledger">
    @php
        $routeBase = 'finance.transactions';
        $hasFilters = $filters['type'] || $filters['period'] !== 'all' || $filters['account'] || $filters['q'] !== '';
        $typeStyles = [
            'income' => ['badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500'],
            'expense' => ['badge' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'dot' => 'bg-rose-500'],
            'transfer' => ['badge' => 'bg-blue-50 text-blue-700 ring-blue-600/20', 'dot' => 'bg-blue-500'],
            'loan' => ['badge' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500'],
            'repayment' => ['badge' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500'],
        ];
        $accountsText = fn ($t) => $t['type'] === 'transfer'
            ? ($t['from_account'] ?? 'N/A').' → '.($t['to_account'] ?? 'N/A')
            : ($t['account'] ?? 'N/A');
        $descriptionText = fn ($t) => in_array($t['type'], ['income', 'expense']) && ! empty($t['category'])
            ? $t['category'].' • '.$t['description']
            : ($t['description'] ?: '—');
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <p class="mb-6 text-sm text-gray-500">Combined view of all income, expense, transfer, and loan transactions.</p>

        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Money in</p>
                <p class="mt-2 text-xl font-bold text-emerald-600"><x-erp.money :amount="$summary['in']" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Money out</p>
                <p class="mt-2 text-xl font-bold text-rose-600"><x-erp.money :amount="$summary['out']" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Net</p>
                <p @class(['mt-2 text-xl font-bold', 'text-emerald-600' => $summary['net'] >= 0, 'text-rose-600' => $summary['net'] < 0])><x-erp.money :amount="$summary['net']" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Transactions</p>
                <p class="mt-2 text-xl font-bold text-gray-900">{{ number_format($summary['count'], 0, ',', '.') }}</p>
            </div>
        </div>

        <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
            @include('erp.finance._period-tabs', ['routeName' => $routeBase])

            <select name="type" onchange="this.form.submit()" class="rounded-lg border-gray-200 py-1.5 text-sm shadow-sm">
                <option value="">All types</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="account" onchange="this.form.submit()" class="rounded-lg border-gray-200 py-1.5 text-sm shadow-sm">
                <option value="">All accounts</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected($filters['account'] === $account->id)>{{ $account->name }}</option>
                @endforeach
            </select>

            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search description, number…" class="w-full rounded-lg border-gray-200 py-1.5 text-sm shadow-sm sm:w-56">

            @if ($hasFilters)
                <a href="{{ route($routeBase) }}" class="text-sm font-medium text-gray-500 hover:text-gray-800">Reset</a>
            @endif
        </form>

        @if ($transactions->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                @if ($hasFilters)
                    <p class="text-sm font-medium text-gray-700">No transaction matches these filters.</p>
                    <a href="{{ route($routeBase) }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Clear filters</a>
                @else
                    <p class="text-sm font-medium text-gray-700">No transactions yet</p>
                @endif
            </div>
        @else
            <div class="hidden overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm md:block">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Date</th>
                            <th class="px-4 py-3 text-left font-semibold">Description</th>
                            <th class="px-4 py-3 text-left font-semibold">Type</th>
                            <th class="px-4 py-3 text-left font-semibold">Account(s)</th>
                            <th class="px-4 py-3 text-right font-semibold">Amount</th>
                            <th class="px-4 py-3 text-left font-semibold">Proof</th>
                            <th class="px-4 py-3 text-left font-semibold">By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($transactions as $transaction)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $transaction['date']->format('d M Y') }}</td>
                                <td class="max-w-xs px-4 py-3">
                                    <p class="truncate font-medium text-gray-900" title="{{ $descriptionText($transaction) }}">{{ $descriptionText($transaction) }}</p>
                                    <p class="font-mono text-xs text-gray-500">{{ $transaction['number'] }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="rounded-md px-1.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $typeStyles[$transaction['type']]['badge'] }}">{{ $types[$transaction['type']] }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $accountsText($transaction) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold">
                                    @if ($transaction['type'] === 'transfer')
                                        <x-erp.money :amount="$transaction['amount']" class="text-gray-600" />
                                    @else
                                        <x-erp.money :amount="$transaction['signed']" sign @class(['text-emerald-600' => $transaction['signed'] > 0, 'text-rose-600' => $transaction['signed'] < 0]) />
                                    @endif
                                </td>
                                <td class="px-4 py-3"><x-finance.proof-links :record="$transaction['record']" /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-500">{{ $transaction['created_by'] ?? 'System' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="divide-y divide-gray-100 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm md:hidden">
                @foreach ($transactions as $transaction)
                    <li class="flex items-center gap-3 px-4 py-3">
                        <span class="h-2 w-2 shrink-0 rounded-full {{ $typeStyles[$transaction['type']]['dot'] }}"></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-gray-900">{{ $descriptionText($transaction) }}</p>
                            <p class="truncate text-xs text-gray-500">{{ $transaction['date']->format('d M Y') }} · {{ $accountsText($transaction) }}</p>
                        </div>
                        @if ($transaction['type'] === 'transfer')
                            <x-erp.money :amount="$transaction['amount']" class="text-sm font-semibold text-gray-600" />
                        @else
                            <x-erp.money :amount="$transaction['signed']" sign @class(['text-sm font-semibold', 'text-emerald-600' => $transaction['signed'] > 0, 'text-rose-600' => $transaction['signed'] < 0]) />
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($transactions->hasPages())
                <div class="mt-4">{{ $transactions->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.erp>
