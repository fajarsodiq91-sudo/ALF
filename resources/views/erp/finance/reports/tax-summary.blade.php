<x-layouts.erp title="Tax Summary">
    <div class="max-w-7xl">
        <x-erp.flash />

        @include('erp.finance.reports._header', [
            'description' => 'Tax owed, paid to the tax office, and still outstanding, by month.',
            'actions' => new \Illuminate\Support\HtmlString(auth()->user()->can('finance.manage') ? view('erp.finance._add-button', ['href' => route('finance.tax-payments.create'), 'label' => 'Record Tax Payment'])->render() : ''),
        ])

        @if ($data->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center text-sm text-gray-500">No taxed transactions</div>
        @else
            @php
                $rows = $data->sortByDesc('month')->values();
                $cards = [
                    ['PPN / VAT outstanding', $data->sum('vat_outstanding'), 'Output − input − paid'],
                    ['PPh withheld outstanding', $data->sum('wht_outstanding'), 'Withheld on expenses, not yet remitted'],
                    ['PPh Final outstanding', $data->sum('final_outstanding'), 'Due the 15th of the following month'],
                ];
                $cell = 'whitespace-nowrap px-4 py-3 text-right';
                $owing = fn ($v) => $v > 0 ? 'font-semibold text-rose-600' : ($v < 0 ? 'font-semibold text-emerald-600' : 'text-gray-400');
                $month = fn ($m) => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $m)->format('M Y');
            @endphp

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ($cards as [$label, $value, $hint])
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">{{ $label }}</p>
                        <p @class(['mt-2 text-2xl font-bold', 'text-rose-600' => $value > 0, 'text-emerald-600' => $value < 0, 'text-gray-400' => $value == 0])><x-erp.money :amount="$value" /></p>
                        <p class="text-xs text-gray-500">{{ $value < 0 ? 'Credit · ' : '' }}{{ $hint }}</p>
                    </div>
                @endforeach
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th rowspan="2" class="sticky left-0 z-10 bg-gray-50 px-4 py-3 text-left align-bottom font-semibold">Month</th>
                            <th colspan="5" class="border-l border-gray-200 bg-blue-50/60 px-4 py-2 text-center font-semibold text-blue-700">PPN (VAT)</th>
                            <th colspan="3" class="border-l border-gray-200 bg-amber-50/60 px-4 py-2 text-center font-semibold text-amber-700">PPh withheld on expenses</th>
                            <th colspan="3" class="border-l border-gray-200 bg-violet-50/60 px-4 py-2 text-center font-semibold text-violet-700">PPh Final (accrued on income)</th>
                            <th rowspan="2" class="border-l border-gray-200 px-4 py-3 text-right align-bottom font-semibold">PPh withheld on income (credit)</th>
                        </tr>
                        <tr>
                            <th class="border-l border-gray-200 px-4 py-2 text-right font-semibold">Output</th>
                            <th class="px-4 py-2 text-right font-semibold">Input</th>
                            <th class="px-4 py-2 text-right font-semibold">Payable</th>
                            <th class="px-4 py-2 text-right font-semibold">Paid</th>
                            <th class="px-4 py-2 text-right font-semibold">Outstanding</th>
                            <th class="border-l border-gray-200 px-4 py-2 text-right font-semibold">Owed</th>
                            <th class="px-4 py-2 text-right font-semibold">Paid</th>
                            <th class="px-4 py-2 text-right font-semibold">Outstanding</th>
                            <th class="border-l border-gray-200 px-4 py-2 text-right font-semibold">Accrued</th>
                            <th class="px-4 py-2 text-right font-semibold">Paid</th>
                            <th class="px-4 py-2 text-right font-semibold">Outstanding</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($rows as $row)
                            <tr class="group hover:bg-gray-50">
                                <td class="sticky left-0 z-10 whitespace-nowrap bg-white px-4 py-3 font-medium text-gray-900 group-hover:bg-gray-50">{{ $month($row['month']) }}</td>
                                <td class="{{ $cell }} border-l border-gray-100 text-gray-700"><x-erp.money :amount="$row['vat_out']" /></td>
                                <td class="{{ $cell }} text-gray-700"><x-erp.money :amount="$row['vat_in']" /></td>
                                <td class="{{ $cell }} text-gray-700"><x-erp.money :amount="$row['vat_payable']" /></td>
                                <td class="{{ $cell }} text-gray-700"><x-erp.money :amount="$row['vat_paid']" /></td>
                                <td class="{{ $cell }} {{ $owing($row['vat_outstanding']) }}"><x-erp.money :amount="$row['vat_outstanding']" /></td>
                                <td class="{{ $cell }} border-l border-gray-100 text-gray-700"><x-erp.money :amount="$row['wht_expense']" /></td>
                                <td class="{{ $cell }} text-gray-700"><x-erp.money :amount="$row['wht_paid']" /></td>
                                <td class="{{ $cell }} {{ $owing($row['wht_outstanding']) }}"><x-erp.money :amount="$row['wht_outstanding']" /></td>
                                <td class="{{ $cell }} border-l border-gray-100 text-gray-700"><x-erp.money :amount="$row['final_accrued']" /></td>
                                <td class="{{ $cell }} text-gray-700"><x-erp.money :amount="$row['final_paid']" /></td>
                                <td class="{{ $cell }} {{ $owing($row['final_outstanding']) }}"><x-erp.money :amount="$row['final_outstanding']" /></td>
                                <td class="{{ $cell }} border-l border-gray-100 text-gray-700"><x-erp.money :amount="$row['wht_income']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 font-semibold text-gray-900">
                        <tr>
                            <td class="sticky left-0 z-10 bg-gray-50 px-4 py-3">Total</td>
                            @foreach (['vat_out', 'vat_in', 'vat_payable', 'vat_paid', 'vat_outstanding', 'wht_expense', 'wht_paid', 'wht_outstanding', 'final_accrued', 'final_paid', 'final_outstanding', 'wht_income'] as $key)
                                <td @class([$cell, 'border-l border-gray-100' => in_array($key, ['vat_out', 'wht_expense', 'final_accrued', 'wht_income'])])><x-erp.money :amount="$data->sum($key)" /></td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500">PPN Payable = Output − Input; a negative outstanding amount is a credit. PPh withheld on income is a prepaid tax credit and is not remitted by the company. PPh Final is the company's own tax: income is received in full and the tax stays outstanding until paid (due the 15th of the following month).</p>
        @endif
    </div>
</x-layouts.erp>
