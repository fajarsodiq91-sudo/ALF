<x-layouts.erp title="Finance Dashboard">
    @php
        $positiveTotal = $accountBalances->sum(fn ($a) => max(0, $a['balance']));
        $startBalance = $totalBalance - $monthlyNet;
        $balanceChange = $startBalance > 0 ? round($monthlyNet / $startBalance * 100, 1) : null;
        $stripeColors = ['bg-emerald-500', 'bg-blue-500', 'bg-pink-500', 'bg-amber-500', 'bg-violet-500', 'bg-cyan-500'];
        $txnStyles = [
            'income' => ['label' => 'Income', 'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'amount' => 'text-emerald-600', 'dot' => 'bg-emerald-500'],
            'expense' => ['label' => 'Expense', 'badge' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'amount' => 'text-rose-600', 'dot' => 'bg-rose-500'],
            'transfer' => ['label' => 'Transfer', 'badge' => 'bg-blue-50 text-blue-700 ring-blue-600/20', 'amount' => 'text-gray-700', 'dot' => 'bg-blue-500'],
        ];

        // Month-over-month change, shown as pills.
        $pct = fn ($now, $before) => (float) $before != 0.0 ? round(($now - $before) / abs($before) * 100) : null;
        $kpis = [
            ['Income', $monthlyIncome, $pct($monthlyIncome, $lastMonthIncome), true],
            ['Expense', $monthlyExpense, $pct($monthlyExpense, $lastMonthExpense), false],
            ['Net', $monthlyNet, $pct($monthlyNet, $lastMonthNet), true],
        ];

        // Insight: this month's net margin and what drove it.
        $margin = $monthlyIncome > 0 ? round($monthlyNet / $monthlyIncome * 100) : null;
        $expenseChange = $pct($monthlyExpense, $lastMonthExpense);
        $incomeChange = $pct($monthlyIncome, $lastMonthIncome);
        if ($expenseChange !== null && $expenseChange < 0) {
            $insightTitle = 'Expenses fell by '.abs($expenseChange).'% compared to last month.';
        } elseif ($incomeChange !== null && $incomeChange > 0) {
            $insightTitle = 'Income grew by '.$incomeChange.'% compared to last month.';
        } elseif ($expenseChange !== null && $expenseChange > 0) {
            $insightTitle = 'Expenses rose by '.$expenseChange.'% compared to last month.';
        } else {
            $insightTitle = 'Net margin for '.now()->format('F').' so far.';
        }

        // Weekday activity dot chart.
        $weekdayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $maxDay = max($activity['weekdays']) ?: 1;
        $peakIndex = array_search(max($activity['weekdays']), $activity['weekdays']);
        $activityDiff = $activity['count'] - $activity['last_count'];

        $topCategories = collect($charts['expenseByCategory']['labels'])->zip($charts['expenseByCategory']['totals'])->take(4);
        $categoryMax = $topCategories->max(fn ($pair) => $pair[1]) ?: 1;
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm text-gray-500">{{ now()->translatedFormat('l, d F Y') }}</p>
                <h1 class="text-4xl font-light tracking-tight text-gray-900">Overview</h1>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full border border-gray-200 bg-white px-4 py-2 text-sm text-gray-600 shadow-sm">{{ now()->startOfMonth()->format('M d') }} – {{ now()->format('M d') }} <span class="text-gray-400">vs</span> {{ $lastMonth->format('M') }}</span>
                <a href="{{ route('finance.reports.index') }}" class="rounded-full border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">Reports →</a>
            </div>
        </div>

        <!-- Row 1: cash flow + balance -->
        <div class="mb-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
            <section class="soft-card min-w-0 p-6 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-medium text-gray-900">Cash Flow</h2>
                    <a href="{{ route('finance.reports.monthly-flow') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition hover:text-gray-900" title="Monthly cash flow report" aria-label="Monthly cash flow report">•••</a>
                </div>

                <p class="mt-1 text-xs text-gray-500">This Month · {{ now()->format('F Y') }}</p>
                <div class="mt-4 grid grid-cols-3 divide-x divide-gray-100">
                    @foreach ($kpis as [$label, $value, $change, $higherIsBetter])
                        <div @class(['px-4' => ! $loop->first, 'pr-4' => $loop->first])>
                            <p class="text-xs text-gray-500">{{ $label }}</p>
                            <p @class(['mt-1 truncate text-2xl font-light tracking-tight sm:text-3xl', 'text-gray-900' => $label === 'Net', 'text-gray-400' => $label !== 'Net'])><x-erp.money :amount="$value" compact /></p>
                            @if ($change !== null)
                                @php $good = $change == 0 ? null : (($change > 0) === $higherIsBetter); @endphp
                                <span @class(['mt-1 inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-[11px] font-semibold', 'bg-emerald-50 text-emerald-700' => $good === true, 'bg-rose-50 text-rose-700' => $good === false, 'bg-gray-100 text-gray-600' => $good === null])>{{ $change >= 0 ? '▲' : '▼' }} {{ abs($change) }}%</span>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="relative mt-4 h-64">
                    <canvas id="cashFlowChart"></canvas>
                </div>
            </section>

            <section class="soft-card min-w-0 p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-medium text-gray-900">Total Balance</h2>
                    <a href="{{ route('finance.reports.account-balances') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition hover:text-gray-900" title="Account balances report" aria-label="Account balances report">•••</a>
                </div>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <p class="text-4xl font-light tracking-tight text-gray-900"><x-erp.money :amount="$totalBalance" compact /></p>
                    @if ($balanceChange !== null)
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold shadow-sm ring-1 ring-gray-100', 'bg-white text-emerald-700' => $balanceChange >= 0, 'bg-white text-rose-700' => $balanceChange < 0])>{{ $balanceChange >= 0 ? '▲' : '▼' }} {{ str_replace('.', ',', abs($balanceChange)) }}%</span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500">Change this month</p>

                <div class="my-5 border-t border-gray-100"></div>

                <h3 class="sr-only">Account Balances</h3>
                @if ($accountBalances->isEmpty())
                    <p class="text-sm text-gray-500">No accounts</p>
                @else
                    <div class="space-y-5">
                        @foreach ($accountBalances as $account)
                            @php $share = $positiveTotal > 0 ? max(0, $account['balance']) / $positiveTotal * 100 : 0; @endphp
                            <div>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate text-gray-600">{{ $account['name'] }}</span>
                                    <x-erp.money :amount="$account['balance']" @class(['font-medium', 'text-gray-900' => $account['balance'] >= 0, 'text-rose-600' => $account['balance'] < 0]) />
                                </div>
                                <div class="mt-2 h-2.5 rounded-full bg-gray-100">
                                    <div class="stripes h-2.5 rounded-full {{ $stripeColors[$loop->index % count($stripeColors)] }}" style="width: {{ max(round($share, 1), $account['balance'] > 0 ? 2 : 0) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <!-- Row 2: margin trend, activity + categories, insight -->
        <div class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            <section class="soft-card flex min-w-0 flex-col p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-medium text-gray-900">Net Margin</h2>
                    <a href="{{ route('finance.reports.profit-loss') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition hover:text-gray-900" title="Profit & loss report" aria-label="Profit and loss report">•••</a>
                </div>
                <p class="mt-1 text-xs text-gray-500">Net as a share of income, last 12 months</p>
                <div class="relative mt-4 min-h-[15rem] flex-1">
                    <canvas id="marginChart"></canvas>
                </div>
            </section>

            <div class="flex min-w-0 flex-col gap-5">
                <section class="soft-card p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-medium text-gray-900">Transactions</h2>
                        <a href="{{ route('finance.transactions', ['period' => 'this_month']) }}" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-500 transition hover:text-gray-900" title="This month's ledger" aria-label="This month's ledger">•••</a>
                    </div>
                    <div class="mt-4 flex items-end justify-between gap-4">
                        <p class="text-5xl font-light tracking-tight text-gray-900">{{ number_format($activity['count'], 0, ',', '.') }}</p>
                        <div class="text-center">
                            @if (max($activity['weekdays']) > 0)
                                <span class="mb-2 inline-block rounded-full bg-white px-2 py-0.5 text-[11px] text-gray-500 shadow-sm ring-1 ring-gray-100">Peak: <span class="font-semibold text-gray-900">{{ $weekdayNames[$peakIndex] }}</span></span>
                            @endif
                            <div class="flex items-end gap-1.5" title="Transactions per weekday this month">
                                @foreach ($activity['weekdays'] as $i => $count)
                                    @php $level = $count > 0 ? max(1, (int) ceil($count / $maxDay * 5)) : 0; @endphp
                                    <div class="flex flex-col-reverse gap-1" title="{{ $weekdayNames[$i] }}: {{ $count }}">
                                        @for ($row = 1; $row <= 5; $row++)
                                            <span @class(['h-2.5 w-2.5 rounded-full', 'bg-emerald-600' => $row <= $level && $i === $peakIndex, 'bg-emerald-300' => $row <= $level && $i !== $peakIndex, 'bg-gray-100' => $row > $level && $row === 1, 'invisible' => $row > $level && $row > 1])></span>
                                        @endfor
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <p class="mt-3 text-right text-xs text-gray-500">vs last month <span @class(['ml-1 text-base font-medium', 'text-gray-900'])>{{ $activityDiff >= 0 ? '+' : '−' }}{{ number_format(abs($activityDiff), 0, ',', '.') }}</span></p>
                </section>

                <section class="soft-card flex-1 p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-medium text-gray-900">Top Expenses</h2>
                        <span class="text-xs text-gray-500">{{ now()->year }}</span>
                    </div>
                    @if ($topCategories->isEmpty())
                        <p class="mt-4 text-sm text-gray-500">No expenses this year</p>
                    @else
                        <div class="mt-4 space-y-4">
                            @foreach ($topCategories as [$name, $total])
                                <div>
                                    <div class="flex items-baseline justify-between gap-3 text-sm">
                                        <span class="truncate text-gray-600">{{ $name }}</span>
                                        <x-erp.money :amount="$total" compact class="font-medium text-gray-900" />
                                    </div>
                                    <div class="mt-1.5 h-2 rounded-full bg-gray-100">
                                        <div class="stripes h-2 rounded-full {{ ['bg-pink-500', 'bg-blue-500', 'bg-amber-500', 'bg-violet-500'][$loop->index] }}" style="width: {{ round($total / $categoryMax * 100, 1) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <section class="insight-gradient relative flex min-h-[22rem] flex-col justify-end overflow-hidden rounded-3xl p-6 text-white shadow-sm md:col-span-2 lg:col-span-1">
                <div class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rotate-12 rounded-[3rem] border border-white/30 bg-white/10 backdrop-blur-sm"></div>
                <span class="absolute left-6 top-6 inline-flex items-center gap-1.5 rounded-full border border-white/40 bg-white/15 px-3 py-1 text-xs font-medium backdrop-blur">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" /></svg>
                    Insights
                </span>
                <p class="text-7xl font-light tracking-tight">{{ $margin !== null ? $margin.'%' : '—' }}</p>
                <p class="mt-1 text-xs uppercase tracking-wide text-white/70">Net margin · {{ now()->format('F') }}</p>
                <p class="mt-4 text-xl font-medium leading-snug">{{ $insightTitle }}</p>
                <p class="mt-2 text-sm text-white/80">
                    Income <x-erp.money :amount="$monthlyIncome" compact /> against expenses <x-erp.money :amount="$monthlyExpense" compact /> so far this month.
                </p>
                <div class="mt-5 flex gap-2">
                    @php $progressOfMonth = now()->day / now()->daysInMonth; @endphp
                    @foreach ([0, 1, 2] as $segment)
                        <div class="h-1 flex-1 overflow-hidden rounded-full bg-white/25">
                            <div class="h-1 rounded-full bg-white" style="width: {{ round(min(1, max(0, $progressOfMonth * 3 - $segment)) * 100) }}%"></div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <!-- Row 3: recent transactions + tax and loans -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            <section class="soft-card min-w-0 overflow-hidden lg:col-span-2">
                <div class="flex items-center justify-between px-6 pt-6">
                    <h2 class="text-xl font-medium text-gray-900">Recent Transactions</h2>
                    <a href="{{ route('finance.transactions') }}" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">View all →</a>
                </div>

                @if ($recentTransactions->isEmpty())
                    <p class="px-6 py-12 text-center text-sm text-gray-500">No transactions yet</p>
                @else
                    <ul class="mt-3 divide-y divide-gray-100">
                        @foreach ($recentTransactions as $txn)
                            @php $style = $txnStyles[$txn['type']]; @endphp
                            <li class="flex items-center gap-4 px-6 py-3.5 hover:bg-gray-50/70">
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
            </section>

            <div class="flex min-w-0 flex-col gap-5">
                <section class="soft-card grid grid-cols-2 divide-x divide-gray-100 p-6">
                    @foreach ([['Year to Date', $yearIncome, $yearExpense, $yearNet], ['All Time', $totalIncome, $totalExpense, $totalNet]] as [$title, $in, $out, $net])
                        <div @class(['pr-4' => $loop->first, 'pl-4' => ! $loop->first])>
                            <h2 class="text-xs text-gray-500">{{ $title }}</h2>
                            <p @class(['mt-1 text-2xl font-light tracking-tight', 'text-gray-900' => $net >= 0, 'text-rose-600' => $net < 0])><x-erp.money :amount="$net" compact /></p>
                            <p class="mt-1 text-[11px] text-gray-500"><span class="text-emerald-600">▲ <x-erp.money :amount="$in" compact /></span> · <span class="text-rose-600">▼ <x-erp.money :amount="$out" compact /></span></p>
                        </div>
                    @endforeach
                </section>
                <section class="soft-card p-6">
                    <h2 class="text-base font-medium text-gray-900">Tax Paid · 6 months</h2>
                    <div class="relative mt-3 h-40"><canvas id="taxPaymentsChart"></canvas></div>
                </section>
                <section class="soft-card p-6">
                    <h2 class="text-base font-medium text-gray-900">Loans</h2>
                    <div class="relative mt-3 h-40"><canvas id="loansChart"></canvas></div>
                </section>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const chartData = @json($charts);
            const formatRupiah = (value) => 'Rp ' + Number(value).toLocaleString('id-ID');
            const compactRupiah = (value) => {
                const abs = Math.abs(value);
                if (abs >= 1e9) return (value / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
                if (abs >= 1e6) return (value / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
                if (abs >= 1e3) return (value / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
                return value;
            };

            // Diagonal hatch pattern for bars, like a striped fill.
            const hatch = (color, background) => {
                const size = 8;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = background;
                ctx.fillRect(0, 0, size, size);
                ctx.strokeStyle = color;
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(-2, size + 2); ctx.lineTo(size + 2, -2);
                ctx.moveTo(-2, 2); ctx.lineTo(2, -2);
                ctx.moveTo(size - 2, size + 2); ctx.lineTo(size + 2, size - 2);
                ctx.stroke();
                return ctx.createPattern(canvas, 'repeat');
            };

            // Vertical-line pattern for the area under the margin line.
            const verticalLines = (color) => {
                const canvas = document.createElement('canvas');
                canvas.width = 6;
                canvas.height = 6;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = color;
                ctx.fillRect(0, 0, 1.5, 6);
                return ctx.createPattern(canvas, 'repeat');
            };

            const gridColor = 'rgba(0,0,0,0.05)';
            const tickColor = '#9ca3af';
            const tooltip = {
                backgroundColor: '#ffffff',
                titleColor: '#111827',
                bodyColor: '#374151',
                borderColor: 'rgba(0,0,0,0.08)',
                borderWidth: 1,
                padding: 10,
                cornerRadius: 12,
                displayColors: false,
            };
            const legend = { position: 'bottom', labels: { color: '#6b7280', boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'rectRounded', padding: 14 } };
            const lastIndex = chartData.cashFlow.labels.length - 1;

            // Cash flow: hatched bars, the current month drawn solid.
            const solidBlue = (ctx) => {
                const { chart } = ctx;
                const g = chart.ctx.createLinearGradient(0, chart.chartArea?.top ?? 0, 0, chart.chartArea?.bottom ?? 300);
                g.addColorStop(0, '#60a5fa');
                g.addColorStop(1, '#1d4ed8');
                return g;
            };
            const incomeHatch = hatch('#3b82f6', '#dbeafe');
            const expenseHatch = hatch('#f472b6', '#fce7f3');

            new Chart(document.getElementById('cashFlowChart'), {
                type: 'bar',
                data: {
                    labels: chartData.cashFlow.labels.map((l) => l.split(' ')[0]),
                    datasets: [
                        {
                            label: 'Income',
                            data: chartData.cashFlow.income,
                            backgroundColor: (ctx) => (ctx.dataIndex === lastIndex ? solidBlue(ctx) : incomeHatch),
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: 0.9,
                            categoryPercentage: 0.7,
                        },
                        {
                            label: 'Expense',
                            data: chartData.cashFlow.expense,
                            backgroundColor: (ctx) => (ctx.dataIndex === lastIndex ? '#ec4899' : expenseHatch),
                            borderRadius: 6,
                            borderSkipped: false,
                            barPercentage: 0.9,
                            categoryPercentage: 0.7,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend,
                        tooltip: {
                            ...tooltip,
                            callbacks: {
                                title: (items) => chartData.cashFlow.labels[items[0].dataIndex],
                                label: (ctx) => `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
                                footer: (items) => {
                                    const i = items[0].dataIndex;
                                    return 'Net: ' + formatRupiah(chartData.cashFlow.income[i] - chartData.cashFlow.expense[i]);
                                },
                            },
                            footerColor: '#111827',
                        },
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: tickColor } },
                        y: { grid: { color: gridColor }, border: { display: false }, ticks: { color: tickColor, callback: (v) => compactRupiah(v), maxTicksLimit: 5 } },
                    },
                },
            });

            // Net margin: stepped pink line over a vertical-line fill.
            const margins = chartData.cashFlow.income.map((inc, i) => (inc > 0 ? Math.round(((inc - chartData.cashFlow.expense[i]) / inc) * 100) : null));
            new Chart(document.getElementById('marginChart'), {
                type: 'line',
                data: {
                    labels: chartData.cashFlow.labels.map((l) => l.split(' ')[0]),
                    datasets: [{
                        label: 'Net margin',
                        data: margins,
                        stepped: 'middle',
                        borderColor: '#ec4899',
                        borderWidth: 2.5,
                        backgroundColor: verticalLines('rgba(236,72,153,0.25)'),
                        fill: 'start',
                        pointRadius: (ctx) => (ctx.dataIndex === margins.length - 1 ? 4 : 0),
                        pointBackgroundColor: '#ec4899',
                        spanGaps: true,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { ...tooltip, callbacks: { label: (ctx) => `Net margin: ${ctx.parsed.y}%` } },
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: tickColor, maxTicksLimit: 6 } },
                        y: { display: false, suggestedMin: 0 },
                    },
                },
            });

            const smallBars = (id, labels, datasets) => new Chart(document.getElementById(id), {
                type: 'bar',
                data: { labels, datasets: datasets.map((d) => ({ ...d, borderRadius: 4, borderSkipped: false })) },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { ...legend, labels: { ...legend.labels, font: { size: 11 }, padding: 10 } },
                        tooltip: { ...tooltip, displayColors: true, callbacks: { label: (ctx) => `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}` } },
                    },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { color: tickColor, font: { size: 10 } } },
                        y: { grid: { color: gridColor }, border: { display: false }, ticks: { color: tickColor, font: { size: 10 }, maxTicksLimit: 4, callback: (v) => compactRupiah(v) } },
                    },
                },
            });

            smallBars('taxPaymentsChart', chartData.taxPayments.labels.map((l) => l.split(' ')[0]), [
                { label: 'VAT', data: chartData.taxPayments.vat, backgroundColor: hatch('#3b82f6', '#dbeafe') },
                { label: 'Withholding', data: chartData.taxPayments.withholding, backgroundColor: hatch('#f59e0b', '#fef3c7') },
                { label: 'Final', data: chartData.taxPayments.final, backgroundColor: hatch('#8b5cf6', '#ede9fe') },
            ]);

            smallBars('loansChart', chartData.loans.labels, [
                { label: 'Disbursed', data: chartData.loans.disbursed, backgroundColor: hatch('#3b82f6', '#dbeafe') },
                { label: 'Repaid', data: chartData.loans.repaid, backgroundColor: hatch('#10b981', '#d1fae5') },
                { label: 'Outstanding', data: chartData.loans.outstanding, backgroundColor: hatch('#f97316', '#ffedd5') },
            ]);
        });
    </script>
</x-layouts.erp>
