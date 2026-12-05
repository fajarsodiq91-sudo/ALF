<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\Concerns\ListsTransactions;
use App\Http\Requests\Finance\StoreExpenseTransactionRequest;
use App\Http\Requests\Finance\UpdateExpenseTransactionRequest;
use App\Models\ExpenseTransaction;
use App\Services\TaxCalculator;
use App\Services\TransactionProof;
use Illuminate\Http\Request;

class ExpenseTransactionController extends Controller
{
    use ListsTransactions;

    public function index(Request $request)
    {
        $this->authorize('finance.manage');

        return view('erp.finance.expenses.index', $this->transactionListData($request, ExpenseTransaction::class, 'expense'));
    }

    protected function transactionPartyColumn(): string
    {
        return 'payee';
    }

    public function create()
    {
        $this->authorize('finance.manage');

        return view('erp.finance.expenses.create');
    }

    public function store(StoreExpenseTransactionRequest $request)
    {
        $transaction = ExpenseTransaction::create([
            ...$this->withTax($request->safe()->except(TransactionProof::FIELDS)),
            ...TransactionProof::attributes($request, new ExpenseTransaction),
            'created_by' => auth()->id(),
            'transaction_number' => 'EXP-'.date('YmdHis').'-'.rand(1000, 9999),
        ]);

        return redirect()->route('finance.expenses')->with('status', 'Expense transaction recorded.');
    }

    public function edit(ExpenseTransaction $expense)
    {
        $this->authorize('finance.manage');

        return view('erp.finance.expenses.edit', ['transaction' => $expense]);
    }

    public function update(UpdateExpenseTransactionRequest $request, ExpenseTransaction $expense)
    {
        $expense->update([
            ...$this->withTax($request->safe()->except(TransactionProof::FIELDS)),
            ...TransactionProof::attributes($request, $expense),
        ]);

        return redirect()->route('finance.expenses')->with('status', 'Expense transaction updated.');
    }

    public function destroy(ExpenseTransaction $expense)
    {
        $this->authorize('finance.manage');

        $expense->delete();

        return redirect()->route('finance.expenses')->with('status', 'Expense transaction deleted.');
    }

    private function withTax(array $data): array
    {
        return [...$data, ...TaxCalculator::apply($data['amount'], $data['tax_id'] ?? null)];
    }
}
