<x-layouts.erp title="Profit & Loss">
    <div class="max-w-6xl">
        <x-erp.flash />

        @include('erp.finance.reports._header', ['description' => 'Revenue, operating costs, PPh Final and dividends for '.$year.'.'])

        <div class="mb-6 inline-flex items-center rounded-lg border border-gray-200 bg-white p-0.5 shadow-sm">
            <a href="{{ route('finance.reports.profit-loss', ['year' => $year - 1]) }}" class="rounded-md px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-100" aria-label="Previous year">←</a>
            <span class="px-3 py-1.5 text-sm font-semibold text-gray-900">{{ $year }}</span>
            <a href="{{ route('finance.reports.profit-loss', ['year' => $year + 1]) }}" class="rounded-md px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-100" aria-label="Next year">→</a>
        </div>

        @if ($data->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center text-sm text-gray-500">No transactions in {{ $year }}</div>
        @else
            @php
                $revenue = $data->sum('revenue');
                $profit = $data->sum('profit');
                $retained = $profit - $data->sum('dividends');
                $margin = $revenue > 0 ? round($profit / $revenue * 100, 1) : null;
            @endphp

            <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Revenue</p>
                    <p class="mt-2 text-xl font-bold text-gray-900"><x-erp.money :amount="$revenue" /></p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Profit after tax</p>
                    <p @class(['mt-2 text-xl font-bold', 'text-emerald-600' => $profit >= 0, 'text-rose-600' => $profit < 0])><x-erp.money :amount="$profit" /></p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Net margin</p>
                    <p class="mt-2 text-xl font-bold text-gray-900">{{ $margin !== null ? str_replace('.', ',', $margin).'%' : '—' }}</p>
                </div>
                <div class="rounded-xl bg-gradient-to-br from-slate-800 to-slate-900 p-5 text-white shadow-sm">
                    <p class="text-sm font-medium text-slate-300">Retained after dividends</p>
                    <p class="mt-2 text-xl font-bold"><x-erp.money :amount="$retained" /></p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Month</th>
                            <th class="px-4 py-3 text-right font-semibold">Revenue</th>
                            <th class="px-4 py-3 text-right font-semibold">Operating costs</th>
                            <th class="px-4 py-3 text-right font-semibold">PPh Final</th>
                            <th class="px-4 py-3 text-right font-semibold">Profit after tax</th>
                            <th class="px-4 py-3 text-right font-semibold">Dividends (gross)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($data as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-gray-900">{{ preg_match('/^\d{4}-\d{2}$/', $row['month']) ? \Illuminate\Support\Carbon::createFromFormat('!Y-m', $row['month'])->format('M Y') : $row['month'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-700"><x-erp.money :amount="$row['revenue']" /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-700"><x-erp.money :amount="$row['operating']" /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-700"><x-erp.money :amount="$row['final_tax']" /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold"><x-erp.money :amount="$row['profit']" @class(['text-emerald-600' => $row['profit'] >= 0, 'text-rose-600' => $row['profit'] < 0]) /></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-gray-500"><x-erp.money :amount="$row['dividends']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-4 py-3 text-gray-900">Total</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right"><x-erp.money :amount="$revenue" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right"><x-erp.money :amount="$data->sum('operating')" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right"><x-erp.money :amount="$data->sum('final_tax')" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right"><x-erp.money :amount="$profit" @class(['text-emerald-600' => $profit >= 0, 'text-rose-600' => $profit < 0]) /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right"><x-erp.money :amount="$data->sum('dividends')" /></td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 text-gray-900" colspan="4">Retained after dividends</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right" colspan="2"><x-erp.money :amount="$retained" @class(['text-emerald-600' => $retained >= 0, 'text-rose-600' => $retained < 0]) /></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500">Revenue is before tax. Operating costs include owner salary at its gross amount; tax payments are excluded because they settle taxes already counted here or withheld from salary and dividends. PPh Final is accrued on income when it is recorded. Dividends are a distribution of profit, not a cost.</p>
        @endif
    </div>
</x-layouts.erp>
