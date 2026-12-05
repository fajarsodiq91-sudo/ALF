<x-layouts.erp title="Categories">
    <div class="max-w-7xl">
        <x-erp.flash />

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500">Income and expense categories used when recording transactions.</p>
            @can('finance.manage')
                @include('erp.finance._add-button', ['href' => route('finance.categories.create'), 'label' => 'Add Category'])
            @endcan
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            @foreach (['income' => ['Income Categories', 'emerald'], 'expense' => ['Expense Categories', 'rose']] as $type => [$heading, $color])
                @php
                    $items = $categories->where('type', $type)->sortByDesc('year_total');
                    $max = $items->max('year_total') ?: 1;
                @endphp
                <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                        <h3 class="font-semibold text-gray-900">{{ $heading }}</h3>
                        <span class="text-xs text-gray-500">Total {{ now()->year }}</span>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @forelse ($items as $category)
                            <li @class(['flex items-center gap-4 px-5 py-3', 'opacity-60' => ! $category->is_active])>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-baseline justify-between gap-3">
                                        <p class="truncate text-sm font-medium text-gray-900">
                                            {{ $category->name }}
                                            @unless ($category->is_active)
                                                <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-normal text-gray-500">Inactive</span>
                                            @endunless
                                        </p>
                                        <p class="shrink-0 text-sm">
                                            <x-erp.money :amount="$category->year_total" class="font-semibold {{ $category->year_total > 0 ? 'text-'.$color.'-600' : 'text-gray-400' }}" />
                                            <span class="text-xs text-gray-400">· {{ $category->year_count }}×</span>
                                        </p>
                                    </div>
                                    <div class="mt-1.5 h-1 rounded-full bg-gray-100">
                                        <div class="h-1 rounded-full bg-{{ $color }}-500" style="width: {{ round($category->year_total / $max * 100, 1) }}%"></div>
                                    </div>
                                </div>
                                @can('finance.manage')
                                    <div class="shrink-0">
                                        <a href="{{ route('finance.categories.edit', $category) }}" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-brand transition hover:bg-brand-50 hover:text-brand-dark" data-tip="Edit" aria-label="Edit"><x-erp.action-icon name="edit" /></a>
                                        <form action="{{ route('finance.categories.destroy', $category) }}" method="POST" class="inline" onsubmit="return confirm('Delete this category? This only works if it has no transactions.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-gray-400 transition hover:bg-red-50 hover:text-red-600" data-tip="Delete" aria-label="Delete"><x-erp.action-icon name="delete" /></button>
                                        </form>
                                    </div>
                                @endcan
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center text-sm text-gray-400">No {{ $type }} categories yet.</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.erp>
