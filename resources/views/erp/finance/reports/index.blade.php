<x-layouts.erp title="Financial Reports">
    @php
        $reports = [
            ['finance.reports.profit-loss', 'Profit & Loss', 'Revenue, costs, PPh Final and dividends by month', 'bg-emerald-50 text-emerald-600', 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
            ['finance.reports.monthly-flow', 'Monthly Cash Flow', 'Income vs expenses by month', 'bg-blue-50 text-blue-600', 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z'],
            ['finance.reports.income-by-category', 'Income by Category', 'Breakdown of income sources', 'bg-teal-50 text-teal-600', 'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z'],
            ['finance.reports.expense-by-category', 'Expense by Category', 'Breakdown of expenses', 'bg-rose-50 text-rose-600', 'M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z'],
            ['finance.reports.tax-summary', 'Tax Summary', 'PPN output vs input and PPh withheld by month', 'bg-violet-50 text-violet-600', 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z'],
            ['finance.reports.account-balances', 'Account Balances', 'How each account balance is built up', 'bg-slate-100 text-slate-600', 'M3 10l9-6 9 6M5 10v8m4-8v8m6-8v8m4-8v8M3 20h18'],
        ];
        $totalBalance = $accountBalances->sum('balance');
        $positiveTotal = $accountBalances->sum(fn ($a) => max(0, $a['balance']));
        $barColors = ['bg-blue-500', 'bg-emerald-500', 'bg-amber-500', 'bg-violet-500', 'bg-rose-500', 'bg-cyan-500'];
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <p class="mb-6 text-sm text-gray-500">Overview of income, expenses, and account balances.</p>

        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Total Income</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600"><x-erp.money :amount="$incomeTotal" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Total Expense</p>
                <p class="mt-2 text-2xl font-bold text-rose-600"><x-erp.money :amount="$expenseTotal" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Net Income</p>
                <p @class(['mt-2 text-2xl font-bold', 'text-emerald-600' => $netIncome >= 0, 'text-rose-600' => $netIncome < 0])><x-erp.money :amount="$netIncome" /></p>
            </div>
            <div class="rounded-xl bg-gradient-to-br from-slate-800 to-slate-900 p-5 text-white shadow-sm">
                <p class="text-sm font-medium text-slate-300">Total Balance</p>
                <p class="mt-2 text-2xl font-bold"><x-erp.money :amount="$totalBalance" /></p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Reports</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($reports as [$route, $title, $description, $iconClass, $icon])
                        <a href="{{ route($route) }}" class="group flex items-start gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-md">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $iconClass }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-gray-900 group-hover:text-brand">{{ $title }}</p>
                                <p class="mt-0.5 text-sm text-gray-500">{{ $description }}</p>
                            </div>
                            <span class="self-center text-gray-300 transition group-hover:translate-x-0.5 group-hover:text-gray-500">→</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div>
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Account Balances</h2>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    @forelse ($accountBalances as $account)
                        @php $share = $positiveTotal > 0 ? max(0, $account['balance']) / $positiveTotal * 100 : 0; @endphp
                        <div @class(['pt-4' => ! $loop->first])>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="truncate font-medium text-gray-700">{{ $account['account'] }}</span>
                                <x-erp.money :amount="$account['balance']" @class(['font-semibold', 'text-gray-900' => $account['balance'] >= 0, 'text-rose-600' => $account['balance'] < 0]) />
                            </div>
                            <div class="mt-1.5 h-1.5 rounded-full bg-gray-100">
                                <div class="h-1.5 rounded-full {{ $barColors[$loop->index % count($barColors)] }}" style="width: {{ round($share, 1) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-sm text-gray-500">No accounts</p>
                    @endforelse
                    <a href="{{ route('finance.reports.account-balances') }}" class="mt-5 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">View detailed report →</a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.erp>
