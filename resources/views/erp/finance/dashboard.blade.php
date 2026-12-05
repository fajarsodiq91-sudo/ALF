<x-layouts.erp title="Finance Dashboard">
    @php
        $positiveTotal = $accountBalances->sum(fn ($a) => max(0, $a['balance']));
        $txnStyles = [
            'income' => ['label' => 'Income', 'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'amount' => 'text-emerald-600', 'dot' => 'bg-emerald-500'],
            'expense' => ['label' => 'Expense', 'badge' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'amount' => 'text-rose-600', 'dot' => 'bg-rose-500'],
            'transfer' => ['label' => 'Transfer', 'badge' => 'bg-blue-50 text-blue-700 ring-blue-600/20', 'amount' => 'text-gray-700', 'dot' => 'bg-blue-500'],
        ];
        $barColors = ['bg-blue-500', 'bg-emerald-500', 'bg-amber-500', 'bg-violet-500', 'bg-rose-500', 'bg-cyan-500'];
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <!-- Balance + This Month -->
        <div class="mb-8 grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-slate-800 to-slate-900 p-6 text-white shadow-sm lg:row-span-2">
                <div class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-white/5"></div>
                <div class="pointer-events-none absolute -bottom-16 -right-4 h-48 w-48 rounded-full bg-white/5"></div>

                <p class="text-sm font-medium text-slate-300">Total Balance</p>
                <p class="mt-2 text-3xl font-bold tracking-tight"><x-erp.money :amount="$totalBalance" /></p>
                <p class="mt-1 text-xs text-slate-400">{{ $accountBalances->count() }} account(s) · per {{ now()->translatedFormat('d M Y') }}</p>

                <h3 class="mt-6 text-xs font-semibold uppercase tracking-wide text-slate-400">Account Balances</h3>
                @if ($accountBalances->isEmpty())
                    <p class="mt-3 text-sm text-slate-400">No accounts</p>
                @else
                    <div class="mt-3 space-y-4">
                        @foreach ($accountBalances as $account)
                            @php $share = $positiveTotal > 0 ? max(0, $account['balance']) / $positiveTotal * 100 : 0; @endphp
                            <div>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate text-slate-200">{{ $account['name'] }}</span>
                                    <x-erp.money :amount="$account['balance']" class="font-semibold" />
                                </div>
                                <div class="mt-1.5 h-1.5 rounded-full bg-white/10">
                                    <div class="h-1.5 rounded-full {{ $barColors[$loop->index % count($barColors)] }}" style="width: {{ round($share, 1) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <a href="{{ route('finance.reports.account-balances') }}" class="mt-6 inline-flex items-center text-sm font-medium text-slate-300 hover:text-white">View report →</a>
            </div>

            <div class="lg:col-span-2">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">This Month · {{ now()->format('F Y') }}</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <x-erp.stat-card label="Income" :amount="$monthlyIncome" :previous="$lastMonthIncome" :previous-label="$lastMonth->format('M')" tone="income" icon="arrow-down" />
                    <x-erp.stat-card label="Expense" :amount="$monthlyExpense" :previous="$lastMonthExpense" :previous-label="$lastMonth->format('M')" tone="expense" icon="arrow-up" :higher-is-better="false" />
                    <x-erp.stat-card label="Net" :amount="$monthlyNet" :previous="$lastMonthNet" :previous-label="$lastMonth->format('M')" tone="neutral" icon="wallet" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-2">
                @foreach ([['Year to Date · ' . now()->year, $yearIncome, $yearExpense, $yearNet], ['All Time', $totalIncome, $totalExpense, $totalNet]] as [$title, $in, $out, $net])
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-medium text-gray-500">{{ $title }}</h3>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between"><dt class="text-gray-600">Income</dt><dd class="font-semibold text-emerald-600"><x-erp.money :amount="$in" /></dd></div>
                            <div class="flex justify-between"><dt class="text-gray-600">Expense</dt><dd class="font-semibold text-rose-600"><x-erp.money :amount="$out" /></dd></div>
                            <div class="flex justify-between border-t border-gray-100 pt-2"><dt class="font-semibold text-gray-700">Net</dt><dd @class(['font-bold', 'text-emerald-600' => $net >= 0, 'text-rose-600' => $net < 0])><x-erp.money :amount="$net" /></dd></div>
                        </dl>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Charts -->
        <div class="mb-8">
            <div class="mb-4 min-w-0 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-sm font-semibold text-gray-700">Cash Flow — Last 12 Months</h3>
                <div class="relative h-72">
                    <canvas id="cashFlowChart"></canvas>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                @foreach ([['expenseCategoryChart', 'Expense by Category — ' . now()->year], ['taxPaymentsChart', 'Tax Paid — Last 6 Months'], ['loansChart', 'Loans']] as [$chartId, $chartTitle])
                    <div class="min-w-0 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h3 class="mb-4 text-sm font-semibold text-gray-700">{{ $chartTitle }}</h3>
                        <div class="relative h-64">
                            <canvas id="{{ $chartId }}"></canvas>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4">
                <h3 class="font-semibold text-gray-900">Recent Transactions</h3>
                <a href="{{ route('finance.transactions') }}" class="text-sm font-medium text-blue-600 hover:text-blue-700">View all →</a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                    </div>
                    <p class="mt-3 text-sm text-gray-500">No transactions yet</p>
                </div>
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($recentTransactions as $txn)
                        @php $style = $txnStyles[$txn['type']]; @endphp
                        <li class="flex items-center gap-4 px-6 py-3.5 hover:bg-gray-50">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $style['dot'] }}"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-medium text-gray-900">{{ $txn['description'] }}</p>
                                    <span class="rounded-md px-1.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $style['badge'] }}">{{ $style['label'] }}</span>
                                    @if ($txn['auto'] ?? false)
                                        <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600" title="Recorded automatically">Auto</span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500">{{ $txn['date']->format('d M Y') }} · {{ $txn['number'] }}{{ $txn['account'] ? " · {$txn['account']}" : '' }}</p>
                            </div>
                            <x-erp.money :amount="$txn['type'] === 'expense' ? -$txn['amount'] : $txn['amount']" :sign="$txn['type'] === 'income'" class="text-sm font-semibold {{ $style['amount'] }}" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const chartData = @json($charts);

            const formatRupiah = (value) => 'Rp ' + Number(value).toLocaleString('id-ID');

            const gridColor = '#e1e0d9';
            const tickColor = '#898781';
            const legend = { position: 'bottom', labels: { color: '#52514e', boxWidth: 12, padding: 16 } };

            new Chart(document.getElementById('cashFlowChart'), {
                type: 'line',
                data: {
                    labels: chartData.cashFlow.labels,
                    datasets: [
                        {
                            label: 'Income',
                            data: chartData.cashFlow.income,
                            borderColor: '#008300',
                            backgroundColor: '#008300',
                            tension: 0.3,
                            pointRadius: 3,
                            borderWidth: 2,
                        },
                        {
                            label: 'Expense',
                            data: chartData.cashFlow.expense,
                            borderColor: '#e34948',
                            backgroundColor: '#e34948',
                            tension: 0.3,
                            pointRadius: 3,
                            borderWidth: 2,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend,
                        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}` } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor } },
                        y: { grid: { color: gridColor }, ticks: { color: tickColor, callback: (v) => formatRupiah(v) } },
                    },
                },
            });

            new Chart(document.getElementById('expenseCategoryChart'), {
                type: 'doughnut',
                data: {
                    labels: chartData.expenseByCategory.labels,
                    datasets: [{
                        data: chartData.expenseByCategory.totals,
                        backgroundColor: ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#4a3aa7', '#e34948'],
                        borderColor: '#fcfcfb',
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: '#52514e', boxWidth: 12, padding: 12, font: { size: 11 } } },
                        tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${formatRupiah(ctx.parsed)}` } },
                    },
                },
            });

            new Chart(document.getElementById('taxPaymentsChart'), {
                type: 'bar',
                data: {
                    labels: chartData.taxPayments.labels,
                    datasets: [
                        { label: 'VAT', data: chartData.taxPayments.vat, backgroundColor: '#2a78d6' },
                        { label: 'Withholding', data: chartData.taxPayments.withholding, backgroundColor: '#eb6834' },
                        { label: 'Final', data: chartData.taxPayments.final, backgroundColor: '#2f9e6b' },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend,
                        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}` } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor } },
                        y: { grid: { color: gridColor }, ticks: { color: tickColor, callback: (v) => formatRupiah(v) } },
                    },
                },
            });

            new Chart(document.getElementById('loansChart'), {
                type: 'bar',
                data: {
                    labels: chartData.loans.labels,
                    datasets: [
                        { label: 'Disbursed', data: chartData.loans.disbursed, backgroundColor: '#2a78d6' },
                        { label: 'Repaid', data: chartData.loans.repaid, backgroundColor: '#eb6834' },
                        { label: 'Outstanding', data: chartData.loans.outstanding, backgroundColor: '#1baf7a' },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend,
                        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}` } },
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { color: tickColor } },
                        y: { grid: { color: gridColor }, ticks: { color: tickColor, callback: (v) => formatRupiah(v) } },
                    },
                },
            });
        });
    </script>
</x-layouts.erp>
