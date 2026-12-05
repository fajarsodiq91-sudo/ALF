<x-layouts.erp title="Taxes">
    @php
        $typeStyles = [
            'vat' => ['class' => 'bg-blue-50 text-blue-600', 'hint' => 'Added on top of the amount'],
            'withholding' => ['class' => 'bg-amber-50 text-amber-600', 'hint' => 'Deducted from the amount'],
            'final' => ['class' => 'bg-violet-50 text-violet-600', 'hint' => 'Paid by the company, accrued on income'],
        ];
        $groups = $taxes->groupBy('type')->sortBy(fn ($items, $type) => array_search($type, array_keys(\App\Models\Tax::SHORT_LABELS)));
    @endphp

    <div class="max-w-7xl">
        <x-erp.flash />

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="max-w-3xl text-sm text-gray-500">Tax rates that can be applied to income and expense transactions. A transaction keeps the rate it was recorded with.</p>
            @can('finance.manage')
                @include('erp.finance._add-button', ['href' => route('finance.taxes.create'), 'label' => 'Add Tax'])
            @endcan
        </div>

        @if ($taxes->isEmpty())
            <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-14 text-center">
                <p class="text-sm font-medium text-gray-700">No taxes defined yet.</p>
                @can('finance.manage')
                    <a href="{{ route('finance.taxes.create') }}" class="mt-2 inline-block text-sm font-medium text-blue-600 hover:text-blue-700">Add the first tax →</a>
                @endcan
            </div>
        @else
            <div class="space-y-8">
                @foreach ($groups as $type => $items)
                    @php $style = $typeStyles[$type] ?? ['class' => 'bg-gray-100 text-gray-600', 'hint' => '']; @endphp
                    <section>
                        <div class="mb-3 flex items-baseline gap-3">
                            <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-700">{{ \App\Models\Tax::SHORT_LABELS[$type] ?? $type }}</h2>
                            <p class="text-xs text-gray-500">{{ $style['hint'] }}</p>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($items as $tax)
                                <div @class(['flex items-center gap-4 rounded-xl border bg-white p-4 shadow-sm', 'border-gray-200' => $tax->is_active, 'border-dashed border-gray-300 opacity-70' => ! $tax->is_active])>
                                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg text-lg font-bold {{ $style['class'] }}">{{ rtrim(rtrim($tax->rate, '0'), '.') }}%</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-gray-900">{{ $tax->name }}</p>
                                        @if ($tax->is_active)
                                            <span class="text-xs font-medium text-emerald-700">Active</span>
                                        @else
                                            <span class="text-xs font-medium text-gray-500">Inactive</span>
                                        @endif
                                    </div>
                                    @can('finance.manage')
                                        <div class="shrink-0">
                                            <a href="{{ route('finance.taxes.edit', $tax) }}" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-brand transition hover:bg-brand-50 hover:text-brand-dark" data-tip="Edit" aria-label="Edit"><x-erp.action-icon name="edit" /></a>
                                            <form action="{{ route('finance.taxes.destroy', $tax) }}" method="POST" class="inline" onsubmit="return confirm('Delete this tax? This only works if no transaction uses it.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-gray-400 transition hover:bg-red-50 hover:text-red-600" data-tip="Delete" aria-label="Delete"><x-erp.action-icon name="delete" /></button>
                                            </form>
                                        </div>
                                    @endcan
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.erp>
