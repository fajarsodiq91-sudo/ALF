<x-layouts.erp title="Monthly Cash Flow">
    <div class="max-w-5xl">
        <x-erp.flash />

        @include('erp.finance.reports._header', ['description' => 'Income vs expenses by month.'])

        @if ($data->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center text-sm text-gray-500">No transactions</div>
        @else
            @php
                $rows = $data->sortByDesc('month')->values();
                $peak = max($data->max('income'), $data->max('expense')) ?: 1;
                $totalNet = $data->sum('net');
            @endphp

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Total income</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600"><x-erp.money :amount="$data->sum('income')" /></p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Total expense</p>
                    <p class="mt-2 text-2xl font-bold text-rose-600"><x-erp.money :amount="$data->sum('expense')" /></p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Net · {{ $data->where('net', '>=', 0)->count() }} of {{ $data->count() }} months positive</p>
                    <p @class(['mt-2 text-2xl font-bold', 'text-emerald-600' => $totalNet >= 0, 'text-rose-600' => $totalNet < 0])><x-erp.money :amount="$totalNet" /></p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Month</th>
                            <th class="hidden px-5 py-3 text-left font-semibold sm:table-cell"><span class="sr-only">Comparison</span></th>
                            <th class="px-5 py-3 text-right font-semibold">Income</th>
                            <th class="px-5 py-3 text-right font-semibold">Expense</th>
                            <th class="px-5 py-3 text-right font-semibold">Net</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($rows as $row)
                            <tr class="hover:bg-gray-50">
                                <td class="whitespace-nowrap px-5 py-3 font-medium text-gray-900">{{ \Illuminate\Support\Carbon::createFromFormat('!Y-m', $row['month'])->format('M Y') }}</td>
                                <td class="hidden w-1/3 px-5 py-3 sm:table-cell">
                                    <div class="space-y-1">
                                        <div class="h-1.5 rounded-full bg-emerald-500" style="width: {{ round($row['income'] / $peak * 100, 1) }}%"></div>
                                        <div class="h-1.5 rounded-full bg-rose-500" style="width: {{ round($row['expense'] / $peak * 100, 1) }}%"></div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-emerald-600"><x-erp.money :amount="$row['income']" /></td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-rose-600"><x-erp.money :amount="$row['expense']" /></td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold"><x-erp.money :amount="$row['net']" @class(['text-emerald-600' => $row['net'] >= 0, 'text-rose-600' => $row['net'] < 0]) /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-5 py-3 text-gray-900">Total</td>
                            <td class="hidden sm:table-cell"></td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-emerald-600"><x-erp.money :amount="$data->sum('income')" /></td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-rose-600"><x-erp.money :amount="$data->sum('expense')" /></td>
                            <td class="whitespace-nowrap px-5 py-3 text-right"><x-erp.money :amount="$totalNet" @class(['text-emerald-600' => $totalNet >= 0, 'text-rose-600' => $totalNet < 0]) /></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</x-layouts.erp>
