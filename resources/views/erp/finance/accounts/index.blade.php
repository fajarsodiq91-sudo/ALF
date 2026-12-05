<x-layouts.erp title="Accounts">
    @php
        $types = [
            'bank' => ['label' => 'Bank', 'class' => 'bg-blue-50 text-blue-600', 'icon' => 'M3 10l9-6 9 6M5 10v8m4-8v8m6-8v8m4-8v8M3 20h18'],
            'cash' => ['label' => 'Cash', 'class' => 'bg-emerald-50 text-emerald-600', 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z'],
            'e-wallet' => ['label' => 'E-wallet', 'class' => 'bg-violet-50 text-violet-600', 'icon' => 'M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z'],
            'other' => ['label' => 'Other', 'class' => 'bg-gray-100 text-gray-600', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
        ];
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500">Company funding sources used to record income, expenses, and transfers.</p>
            @can('finance.manage')
                <a href="{{ route('finance.accounts.create') }}" class="inline-flex items-center gap-1.5 rounded-md bg-gradient-to-br from-brand-light to-brand-dark px-4 py-2 text-sm font-medium text-white shadow-sm transition-all duration-150 hover:-translate-y-px hover:from-brand-dark hover:to-brand-dark hover:shadow-md active:translate-y-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    Add Account
                </a>
            @endcan
        </div>

        @if ($accounts->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <p class="text-sm font-medium text-gray-700">No accounts yet.</p>
                @can('finance.manage')
                    <a href="{{ route('finance.accounts.create') }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Add the first account →</a>
                @endcan
            </div>
        @else
            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-gradient-to-br from-slate-800 to-slate-900 p-5 text-white shadow-sm">
                    <p class="text-sm font-medium text-slate-300">Total balance · active accounts</p>
                    <p class="mt-2 text-2xl font-bold"><x-erp.money :amount="$summary['total']" /></p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Accounts</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">{{ $summary['active'] }} <span class="text-sm font-medium text-gray-500">active</span></p>
                    @if ($summary['inactive'])
                        <p class="text-xs text-gray-500">{{ $summary['inactive'] }} inactive</p>
                    @endif
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Monthly bank admin fees</p>
                    <p class="mt-2 text-2xl font-bold text-rose-600"><x-erp.money :amount="$summary['admin_fees']" /></p>
                    <p class="text-xs text-gray-500">Recorded automatically each month</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($accounts as $account)
                    @php $type = $types[$account->account_type] ?? $types['other']; @endphp
                    <div @class(['flex flex-col rounded-xl border bg-white p-5 shadow-sm', 'border-gray-200' => $account->is_active, 'border-dashed border-gray-300 opacity-70' => ! $account->is_active])>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $type['class'] }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $type['icon'] }}" /></svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-gray-900">{{ $account->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $type['label'] }}@if ($account->account_number) · <span class="font-mono">{{ $account->account_number }}</span>@endif</p>
                                </div>
                            </div>
                            @if ($account->is_active)
                                <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Active</span>
                            @else
                                <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500">Inactive</span>
                            @endif
                        </div>

                        <p class="mt-5 text-xs font-medium text-gray-500">Current balance</p>
                        <p @class(['text-2xl font-bold', 'text-gray-900' => $account->balance >= 0, 'text-rose-600' => $account->balance < 0])><x-erp.money :amount="$account->balance" /></p>

                        <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-gray-100 pt-4 text-xs">
                            <div>
                                <dt class="text-gray-500">Opening</dt>
                                <dd class="font-medium text-gray-700"><x-erp.money :amount="$account->opening_balance" /></dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Admin fee / month</dt>
                                <dd class="font-medium text-gray-700">
                                    @if ((float) $account->monthly_admin_fee > 0)
                                        <x-erp.money :amount="$account->monthly_admin_fee" />
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        @can('finance.manage')
                            <div class="mt-4 flex justify-end border-t border-gray-100 pt-3">
                                <a href="{{ route('finance.accounts.edit', $account) }}" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-brand transition hover:bg-brand-50 hover:text-brand-dark" data-tip="Edit" aria-label="Edit"><x-erp.action-icon name="edit" /></a>
                                <form action="{{ route('finance.accounts.destroy', $account) }}" method="POST" class="inline" onsubmit="return confirm('Delete this account? This only works if it has no transactions.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-gray-400 transition hover:bg-red-50 hover:text-red-600" data-tip="Delete" aria-label="Delete"><x-erp.action-icon name="delete" /></button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.erp>
