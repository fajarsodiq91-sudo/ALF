<x-layouts.erp title="Income by Category">
    <div class="max-w-5xl">
        <x-erp.flash />

        @include('erp.finance.reports._header', ['description' => 'Breakdown of income by category.'])

        @if ($data->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center text-sm text-gray-500">No income transactions</div>
        @else
            @php
                $data = $data->sortByDesc('total')->values();
                $grandTotal = $data->sum('total');
                $grandCount = $data->sum('count');
            @endphp

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Total</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-600"><x-erp.money :amount="$grandTotal" /></p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Transactions</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($grandCount, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Average per transaction</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900"><x-erp.money :amount="$grandCount ? $grandTotal / $grandCount : 0" /></p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Category</th>
                            <th class="px-5 py-3 text-right font-semibold">Count</th>
                            <th class="px-5 py-3 text-right font-semibold">Average</th>
                            <th class="px-5 py-3 text-right font-semibold">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($data as $row)
                            @php $share = $grandTotal > 0 ? $row['total'] / $grandTotal * 100 : 0; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <span class="font-medium text-gray-900">{{ $row['category'] }}</span>
                                        <span class="text-xs text-gray-500">{{ round($share, 1) }}%</span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 min-w-[8rem] rounded-full bg-gray-100">
                                        <div class="h-1.5 rounded-full bg-emerald-500" style="width: {{ round($share, 1) }}%"></div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right text-gray-600">{{ $row['count'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-right text-gray-600"><x-erp.money :amount="$row['total'] / $row['count']" /></td>
                                <td class="whitespace-nowrap px-5 py-3 text-right font-semibold text-emerald-600"><x-erp.money :amount="$row['total']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold">
                        <tr>
                            <td class="px-5 py-3 text-gray-900">Total</td>
                            <td class="px-5 py-3 text-right text-gray-700">{{ $grandCount }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-gray-700"><x-erp.money :amount="$grandCount ? $grandTotal / $grandCount : 0" /></td>
                            <td class="whitespace-nowrap px-5 py-3 text-right text-emerald-600"><x-erp.money :amount="$grandTotal" /></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</x-layouts.erp>
