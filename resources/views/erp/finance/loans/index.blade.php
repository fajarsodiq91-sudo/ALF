<x-layouts.erp title="Loans">
    <div class="max-w-7xl">
        <x-erp.flash />

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="max-w-3xl text-sm text-gray-500">Interest-free loans between the owner and the company. Loans move cash between accounts but never count as income or expense.</p>
            @can('finance.manage')
                @include('erp.finance._add-button', ['href' => route('finance.loans.create'), 'label' => 'Record Loan'])
            @endcan
        </div>

        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Company owes the owner</p>
                <p class="mt-2 text-2xl font-bold text-orange-600"><x-erp.money :amount="$owedToOwner" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Owner owes the company</p>
                <p class="mt-2 text-2xl font-bold text-blue-600"><x-erp.money :amount="$owedByOwner" /></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-gray-500">Open loans</p>
                <p class="mt-2 text-2xl font-bold text-gray-900">{{ $openCount }}</p>
                <p class="text-xs text-gray-500">{{ $settledCount }} settled</p>
            </div>
        </div>

        @if ($loans->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <p class="text-sm font-medium text-gray-700">No loans recorded yet.</p>
                @can('finance.manage')
                    <a href="{{ route('finance.loans.create') }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Record the first loan →</a>
                @endcan
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach ($loans as $loan)
                    @php
                        $repaid = $loan->repaidAmount();
                        $progress = $loan->amount > 0 ? min(100, $repaid / $loan->amount * 100) : 0;
                        $companyBorrows = $loan->direction === \App\Models\Loan::COMPANY_BORROWS;
                    @endphp
                    <a href="{{ route('finance.loans.show', $loan) }}" class="group block rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-gray-300 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-gray-900 group-hover:text-brand">{{ $loan->party_name }}</p>
                                <p class="text-xs text-gray-500">{{ $loan->loan_date->format('d M Y') }} · <span class="font-mono">{{ $loan->loan_number }}</span> · {{ $loan->account->name }}</p>
                            </div>
                            @if ($loan->isSettled())
                                <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Settled</span>
                            @else
                                <span class="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Open</span>
                            @endif
                        </div>

                        <span @class(['mt-3 inline-block rounded-md px-1.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset', 'bg-orange-50 text-orange-700 ring-orange-600/20' => $companyBorrows, 'bg-blue-50 text-blue-700 ring-blue-600/20' => ! $companyBorrows])>{{ \App\Models\Loan::DIRECTIONS[$loan->direction] }}</span>

                        <div class="mt-4 flex items-end justify-between gap-3">
                            <div>
                                <p class="text-xs text-gray-500">Outstanding</p>
                                <p class="text-xl font-bold text-gray-900"><x-erp.money :amount="$loan->outstandingAmount()" /></p>
                            </div>
                            <p class="text-right text-xs text-gray-500">of <x-erp.money :amount="$loan->amount" class="font-medium text-gray-700" /></p>
                        </div>

                        <div class="mt-2 h-1.5 rounded-full bg-gray-100">
                            <div class="h-1.5 rounded-full {{ $loan->isSettled() ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ round($progress, 1) }}%"></div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">{{ round($progress) }}% repaid</p>
                    </a>
                @endforeach
            </div>

            @if ($loans->hasPages())
                <div class="mt-4">{{ $loans->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.erp>
