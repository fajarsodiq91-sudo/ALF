<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ExpenseTransaction;
use App\Models\IncomeTransaction;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\Transfer;
use App\Support\FinancePeriod;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;

class TransactionLedgerController extends Controller
{
    private const PER_PAGE = 25;

    public const TYPES = [
        'income' => 'Income',
        'expense' => 'Expense',
        'transfer' => 'Transfer',
        'loan' => 'Loan',
        'repayment' => 'Repayment',
    ];

    public function index(Request $request)
    {
        $this->authorize('finance.view');

        $income = IncomeTransaction::query()
            ->with(['account', 'category', 'createdBy'])
            ->get()
            ->map(fn ($t) => [
                'type' => 'income',
                'account_ids' => [$t->account_id],
                'signed' => (float) $t->amount,
                'date' => $t->transaction_date,
                'number' => $t->transaction_number,
                'account' => $t->account?->name,
                'category' => $t->category?->name,
                'description' => $t->source,
                'amount' => $t->amount,
                'created_by' => $t->createdBy?->name,
                'record' => $t,
            ]);

        $expenses = ExpenseTransaction::query()
            ->with(['account', 'category', 'createdBy'])
            ->get()
            ->map(fn ($t) => [
                'type' => 'expense',
                'account_ids' => [$t->account_id],
                'signed' => -(float) $t->amount,
                'date' => $t->transaction_date,
                'number' => $t->transaction_number,
                'account' => $t->account?->name,
                'category' => $t->category?->name,
                'description' => $t->payee,
                'amount' => $t->amount,
                'created_by' => $t->createdBy?->name,
                'record' => $t,
            ]);

        $transfers = Transfer::query()
            ->with(['fromAccount', 'toAccount', 'createdBy'])
            ->get()
            ->map(fn ($t) => [
                'type' => 'transfer',
                'account_ids' => [$t->from_account_id, $t->to_account_id],
                'signed' => 0.0,
                'date' => $t->transfer_date,
                'number' => $t->transfer_number,
                'from_account' => $t->fromAccount?->name,
                'to_account' => $t->toAccount?->name,
                'description' => $t->description,
                'amount' => $t->amount,
                'created_by' => $t->createdBy?->name,
                'record' => $t,
            ]);

        $loans = Loan::query()
            ->with(['account', 'createdBy'])
            ->get()
            ->map(fn ($t) => [
                'type' => 'loan',
                'account_ids' => [$t->account_id],
                'signed' => $t->disbursementSign() * (float) $t->amount,
                'date' => $t->loan_date,
                'number' => $t->loan_number,
                'account' => $t->account?->name,
                'description' => Loan::DIRECTIONS[$t->direction].' — '.$t->party_name,
                'amount' => $t->amount,
                'flow' => $t->disbursementSign(),
                'created_by' => $t->createdBy?->name,
                'record' => $t,
            ]);

        $repayments = LoanRepayment::query()
            ->with(['loan', 'account', 'createdBy'])
            ->get()
            ->map(fn ($t) => [
                'type' => 'repayment',
                'account_ids' => [$t->account_id],
                'signed' => -$t->loan->disbursementSign() * (float) $t->amount,
                'date' => $t->repayment_date,
                'number' => $t->repayment_number,
                'account' => $t->account?->name,
                'description' => 'Repayment of '.$t->loan->loan_number.' — '.$t->loan->party_name,
                'amount' => $t->amount,
                'flow' => -$t->loan->disbursementSign(),
                'created_by' => $t->createdBy?->name,
                'record' => $t,
            ]);

        $all = collect()
            ->merge($income)
            ->merge($expenses)
            ->merge($transfers)
            ->merge($loans)
            ->merge($repayments)
            ->sortByDesc('date')
            ->values();

        $filters = [
            'type' => array_key_exists($request->query('type'), self::TYPES) ? $request->query('type') : null,
            'period' => FinancePeriod::fromRequest($request->query('period')),
            'account' => $request->integer('account') ?: null,
            'q' => trim((string) $request->query('q', '')),
        ];

        $all = $all->filter(function (array $t) use ($filters) {
            $haystack = implode(' ', [$t['number'], $t['description'] ?? '', $t['category'] ?? '']);

            return (! $filters['type'] || $t['type'] === $filters['type'])
                && FinancePeriod::contains($filters['period'], $t['date'])
                && (! $filters['account'] || in_array($filters['account'], array_map('intval', $t['account_ids']), true))
                && ($filters['q'] === '' || str_contains(mb_strtolower($haystack), mb_strtolower($filters['q'])));
        })->values();

        $summary = [
            'in' => $all->where('signed', '>', 0)->sum('signed'),
            'out' => -$all->where('signed', '<', 0)->sum('signed'),
            'count' => $all->count(),
        ];
        $summary['net'] = $summary['in'] - $summary['out'];

        $page = Paginator::resolveCurrentPage();
        $transactions = new LengthAwarePaginator(
            $all->forPage($page, self::PER_PAGE)->values(),
            $all->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('erp.finance.ledger.index', [
            'transactions' => $transactions,
            'filters' => $filters,
            'summary' => $summary,
            'types' => self::TYPES,
            'periods' => FinancePeriod::OPTIONS,
            'accounts' => Account::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
