<x-layouts.erp title="Loan {{ $loan->loan_number }}">
    <div class="max-w-4xl">
        <x-erp.flash />

        @php
            $repaid = $loan->repaidAmount();
            $progress = $loan->amount > 0 ? min(100, $repaid / $loan->amount * 100) : 0;
            $companyBorrows = $loan->direction === \App\Models\Loan::COMPANY_BORROWS;
        @endphp

        <div class="mb-4 flex items-center justify-between">
            <a href="{{ route('finance.loans') }}" class="inline-flex items-center gap-1 text-sm font-medium text-gray-500 transition hover:text-gray-900">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                Back to Loans
            </a>
            @can('finance.manage')
                <div class="flex items-center">
                    <a href="{{ route('finance.loans.edit', $loan) }}" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-brand transition hover:bg-brand-50 hover:text-brand-dark" data-tip="Edit" aria-label="Edit"><x-erp.action-icon name="edit" /></a>
                    <form action="{{ route('finance.loans.destroy', $loan) }}" method="POST" class="inline" onsubmit="return confirm('Delete this loan?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-gray-400 transition hover:bg-red-50 hover:text-red-600" data-tip="Delete" aria-label="Delete"><x-erp.action-icon name="delete" /></button>
                    </form>
                </div>
            @endcan
        </div>

        <div class="mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 px-6 py-5">
                <div>
                    <p class="text-lg font-semibold text-gray-900">{{ $loan->party_name }}</p>
                    <p class="text-sm text-gray-500"><span class="font-mono">{{ $loan->loan_number }}</span> · {{ $loan->loan_date->format('d M Y') }} · {{ $loan->account->name }}</p>
                    <span @class(['mt-2 inline-block rounded-md px-1.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset', 'bg-orange-50 text-orange-700 ring-orange-600/20' => $companyBorrows, 'bg-blue-50 text-blue-700 ring-blue-600/20' => ! $companyBorrows])>{{ \App\Models\Loan::DIRECTIONS[$loan->direction] }}</span>
                </div>
                @if ($loan->isSettled())
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-sm font-medium text-emerald-700">Settled</span>
                @else
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium text-amber-700">Open</span>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-6 px-6 py-5 sm:grid-cols-3">
                <div>
                    <p class="text-xs font-medium text-gray-500">Amount</p>
                    <p class="mt-1 text-xl font-bold text-gray-900"><x-erp.money :amount="$loan->amount" /></p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-500">Repaid</p>
                    <p class="mt-1 text-xl font-bold text-emerald-600"><x-erp.money :amount="$repaid" /></p>
                </div>
                <div>
                    <p class="text-xs font-medium text-gray-500">Outstanding</p>
                    <p @class(['mt-1 text-xl font-bold', 'text-emerald-600' => $loan->isSettled(), 'text-orange-600' => ! $loan->isSettled()])><x-erp.money :amount="$loan->outstandingAmount()" /></p>
                </div>
                <div class="sm:col-span-3">
                    <div class="h-2 rounded-full bg-gray-100">
                        <div class="h-2 rounded-full {{ $loan->isSettled() ? 'bg-emerald-500' : 'bg-amber-500' }}" style="width: {{ round($progress, 1) }}%"></div>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ round($progress) }}% repaid</p>
                </div>
            </div>

            @if ($loan->description || $loan->notes || $loan->hasProof())
                <dl class="grid grid-cols-1 gap-4 border-t border-gray-100 px-6 py-5 text-sm sm:grid-cols-2">
                    @if ($loan->description)<div><dt class="text-gray-500">Description</dt><dd class="text-gray-900">{{ $loan->description }}</dd></div>@endif
                    @if ($loan->notes)<div><dt class="text-gray-500">Notes</dt><dd class="text-gray-900">{{ $loan->notes }}</dd></div>@endif
                    @if ($loan->hasProof())<div><dt class="text-gray-500">Proof</dt><dd class="mt-1"><x-finance.proof-links :record="$loan" /></dd></div>@endif
                </dl>
            @endif
        </div>

        <div class="mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <h3 class="font-semibold text-gray-900">Repayments</h3>
                <span class="text-xs text-gray-500">{{ $loan->repayments->count() }} payment(s)</span>
            </div>
            @if ($loan->repayments->isEmpty())
                <p class="px-6 py-8 text-center text-sm text-gray-400">No repayments yet.</p>
            @else
                <ul class="divide-y divide-gray-100">
                    @foreach ($loan->repayments->sortByDesc('repayment_date') as $repayment)
                        <li class="flex items-center gap-4 px-6 py-3">
                            <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-900">{{ $repayment->repayment_date->format('d M Y') }} · {{ $repayment->account->name }}</p>
                                <p class="truncate text-xs text-gray-500"><span class="font-mono">{{ $repayment->repayment_number }}</span>@if ($repayment->notes) · {{ $repayment->notes }}@endif</p>
                            </div>
                            @if ($repayment->hasProof())<x-finance.proof-links :record="$repayment" />@endif
                            <x-erp.money :amount="$repayment->amount" class="text-sm font-semibold text-gray-900" />
                            @can('finance.manage')
                                <form action="{{ route('finance.loans.repayments.destroy', $repayment) }}" method="POST" onsubmit="return confirm('Delete this repayment?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-tip inline-flex items-center justify-center rounded-md p-1.5 text-gray-400 transition hover:bg-red-50 hover:text-red-600" data-tip="Delete" aria-label="Delete"><x-erp.action-icon name="delete" /></button>
                                </form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @can('finance.manage')
            @unless ($loan->isSettled())
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="mb-4 font-semibold text-gray-900">Record Repayment</h3>
                    <form action="{{ route('finance.loans.repayments.store', $loan) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        @csrf
                        <div>
                            <label for="repayment_date" class="block text-sm font-medium text-gray-700">Date</label>
                            <input type="date" name="repayment_date" id="repayment_date" value="{{ old('repayment_date', date('Y-m-d')) }}" required
                                   class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand focus:ring-brand sm:text-sm">
                            @error('repayment_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="repayment_amount" class="block text-sm font-medium text-gray-700">Amount (Rp)</label>
                            <input type="number" step="0.01" min="0.01" max="{{ $loan->outstandingAmount() }}" name="amount" id="repayment_amount" value="{{ old('amount') }}" required
                                   class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand focus:ring-brand sm:text-sm">
                            @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="repayment_account" class="block text-sm font-medium text-gray-700">Company Account</label>
                            <select name="account_id" id="repayment_account" required
                                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand focus:ring-brand sm:text-sm">
                                @foreach (\App\Models\Account::where('is_active', true)->get() as $account)
                                    <option value="{{ $account->id }}" @selected(old('account_id', $loan->account_id) == $account->id)>{{ $account->name }}</option>
                                @endforeach
                            </select>
                            @error('account_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label for="repayment_notes" class="block text-sm font-medium text-gray-700">Notes</label>
                            <input type="text" name="notes" id="repayment_notes" value="{{ old('notes') }}"
                                   class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-brand focus:ring-brand sm:text-sm">
                        </div>
                        <x-finance.proof-fields class="sm:col-span-3" />
                        <div class="sm:col-span-3">
                            <button type="submit" class="inline-flex items-center rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white hover:from-brand-dark hover:to-brand-dark shadow-sm hover:shadow-md hover:-translate-y-px active:translate-y-0 transition-all duration-150">Record Repayment</button>
                        </div>
                    </form>
                </div>
            @endunless
        @endcan
    </div>
</x-layouts.erp>
