<?php

namespace App\Http\Controllers\Finance\Concerns;

use App\Models\Account;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Shared filtering and period summary for the income and expense lists.
 */
trait ListsTransactions
{
    public const PERIODS = [
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_year' => 'This year',
        'all' => 'All time',
    ];

    /**
     * @param  class-string<Model>  $model
     */
    protected function transactionListData(Request $request, string $model, string $categoryType): array
    {
        $filters = [
            'period' => array_key_exists($request->query('period'), self::PERIODS) ? $request->query('period') : 'all',
            'category' => $request->integer('category') ?: null,
            'account' => $request->integer('account') ?: null,
            'q' => trim((string) $request->query('q', '')),
        ];

        $filtered = fn (): Builder => $this->applyTransactionFilters($model::query(), $filters);

        $transactions = $filtered()
            ->with(['account', 'category', 'tax', 'createdBy'])
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $topCategory = $filtered()
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->with('category:id,name')
            ->first();

        $summary = [
            'total' => (float) $filtered()->sum('amount'),
            'count' => $filtered()->count(),
            'top_category' => $topCategory?->category?->name,
            'top_category_total' => (float) ($topCategory->total ?? 0),
        ];

        return [
            'transactions' => $transactions,
            'filters' => $filters,
            'summary' => $summary,
            'periods' => self::PERIODS,
            'categories' => Category::where('type', $categoryType)->orderBy('name')->get(['id', 'name']),
            'accounts' => Account::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function applyTransactionFilters(Builder $query, array $filters): Builder
    {
        [$from, $to] = match ($filters['period']) {
            'this_month' => [now()->startOfMonth(), now()->endOfMonth()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [now()->startOfYear(), now()->endOfYear()],
            default => [null, null],
        };

        return $query
            ->when($from, fn (Builder $q) => $q->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()]))
            ->when($filters['category'], fn (Builder $q, int $id) => $q->where('category_id', $id))
            ->when($filters['account'], fn (Builder $q, int $id) => $q->where('account_id', $id))
            ->when($filters['q'] !== '', function (Builder $q) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $q->where(fn (Builder $w) => $w
                    ->where('transaction_number', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere($this->transactionPartyColumn(), 'like', $term));
            });
    }

    /** The counterparty column: `source` for income, `payee` for expenses. */
    abstract protected function transactionPartyColumn(): string;
}
