<x-layouts.erp title="Account Balances Report">
    <div class="max-w-6xl">
        <x-erp.flash />

        @include('erp.finance.reports._header', ['description' => 'Detailed balance for each account including income, expenses, and transfers.'])

        @if ($balances->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center text-sm text-gray-500">No accounts</div>
        @else
            <div class="mb-6 rounded-xl bg-gradient-to-br from-slate-800 to-slate-900 p-6 text-white shadow-sm">
                <p class="text-sm font-medium text-slate-300">Total All Accounts</p>
                <p class="mt-2 text-3xl font-bold"><x-erp.money :amount="$balances->sum('balance')" /></p>
                <p class="mt-1 text-xs text-slate-400">{{ $balances->count() }} account(s)</p>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach ($balances as $account)
                    @php
                        $lines = [
                            ['Initial Balance', $account['initial'], 'text-gray-900', false],
                            ['Income', $account['income'], 'text-emerald-600', true],
                            ['Expense', -$account['expense'], 'text-rose-600', true],
                            ['Transfers In', $account['transfers_in'], 'text-blue-600', true],
                            ['Transfers Out', -$account['transfers_out'], 'text-orange-600', true],
                            ['Loans (net cash effect)', $account['loans'], $account['loans'] >= 0 ? 'text-blue-600' : 'text-orange-600', true],
                        ];
                    @endphp
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                            <h3 class="truncate font-semibold text-gray-900">{{ $account['account'] }}</h3>
                            <x-erp.money :amount="$account['balance']" @class(['text-xl font-bold', 'text-gray-900' => $account['balance'] >= 0, 'text-rose-600' => $account['balance'] < 0]) />
                        </div>
                        <dl class="divide-y divide-gray-50 px-5 py-2 text-sm">
                            @foreach ($lines as [$label, $value, $class, $signed])
                                <div class="flex items-center justify-between py-2">
                                    <dt class="text-gray-600">{{ $label }}</dt>
                                    <dd class="font-medium {{ $value == 0 && $signed ? 'text-gray-400' : $class }}"><x-erp.money :amount="$value" :sign="$signed" /></dd>
                                </div>
                            @endforeach
                            <div class="flex items-center justify-between border-t border-gray-200 py-2 font-semibold">
                                <dt class="text-gray-900">Balance</dt>
                                <dd><x-erp.money :amount="$account['balance']" /></dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.erp>
