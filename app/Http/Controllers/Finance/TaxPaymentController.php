<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreTaxPaymentRequest;
use App\Http\Requests\Finance\UpdateTaxPaymentRequest;
use App\Models\Category;
use App\Models\ExpenseTransaction;
use App\Models\Tax;
use App\Models\TaxPayment;
use App\Services\TransactionProof;
use App\Support\FinancePeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaxPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('finance.view');

        $filters = [
            'period' => FinancePeriod::fromRequest($request->query('period')),
            'type' => array_key_exists($request->query('type'), Tax::SHORT_LABELS) ? $request->query('type') : null,
        ];
        [$from, $to] = FinancePeriod::range($filters['period']);

        $filtered = fn () => TaxPayment::query()
            ->when($from, fn ($q) => $q->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()]))
            ->when($filters['type'], fn ($q, string $type) => $q->where('tax_type', $type));

        $payments = $filtered()
            ->with(['account', 'createdBy'])
            ->latest('payment_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $byType = $filtered()->selectRaw('tax_type, SUM(amount) as total')->groupBy('tax_type')->pluck('total', 'tax_type');

        return view('erp.finance.tax-payments.index', [
            'payments' => $payments,
            'filters' => $filters,
            'periods' => FinancePeriod::OPTIONS,
            'types' => Tax::SHORT_LABELS,
            'byType' => collect(Tax::SHORT_LABELS)->map(fn ($label, $type) => (float) ($byType[$type] ?? 0)),
        ]);
    }

    public function create(): View
    {
        $this->authorize('finance.manage');

        return view('erp.finance.tax-payments.create');
    }

    public function store(StoreTaxPaymentRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $payment = TaxPayment::create([
                ...$request->safe()->except(TransactionProof::FIELDS),
                ...TransactionProof::attributes($request, new TaxPayment),
                'created_by' => auth()->id(),
                'payment_number' => 'TAX-'.date('YmdHis').'-'.rand(1000, 9999),
            ]);

            $this->syncExpense($payment);
        });

        return redirect()->route('finance.tax-payments')->with('status', 'Tax payment recorded.');
    }

    public function edit(TaxPayment $taxPayment): View
    {
        $this->authorize('finance.manage');

        return view('erp.finance.tax-payments.edit', compact('taxPayment'));
    }

    public function update(UpdateTaxPaymentRequest $request, TaxPayment $taxPayment): RedirectResponse
    {
        DB::transaction(function () use ($request, $taxPayment) {
            $taxPayment->update([
                ...$request->safe()->except(TransactionProof::FIELDS),
                ...TransactionProof::attributes($request, $taxPayment),
            ]);

            $this->syncExpense($taxPayment);
        });

        return redirect()->route('finance.tax-payments')->with('status', 'Tax payment updated.');
    }

    public function destroy(TaxPayment $taxPayment): RedirectResponse
    {
        $this->authorize('finance.manage');

        $taxPayment->delete();

        return redirect()->route('finance.tax-payments')->with('status', 'Tax payment deleted.');
    }

    /** Money paid to the tax office leaves the account, so it is mirrored as an expense to keep balances and reports correct. */
    private function syncExpense(TaxPayment $payment): void
    {
        $category = Category::firstOrCreate(
            ['name' => 'Tax Payments', 'type' => 'expense'],
            ['is_active' => true, 'description' => 'Tax remitted to the tax office (PPN, PPh)'],
        );

        $label = ['vat' => 'PPN', 'final' => 'PPh Final'][$payment->tax_type] ?? 'PPh';

        $attributes = [
            'transaction_date' => $payment->payment_date,
            'account_id' => $payment->account_id,
            'category_id' => $category->id,
            'payee' => 'Tax office',
            'description' => "{$label} payment for {$payment->period} ({$payment->payment_number})",
            'payment_method' => 'Tax Payment',
            'subtotal' => $payment->amount,
            'tax_amount' => 0,
            'amount' => $payment->amount,
        ];

        if ($payment->expense) {
            $payment->expense->update($attributes);

            return;
        }

        ExpenseTransaction::create([
            ...$attributes,
            'tax_payment_id' => $payment->id,
            'transaction_number' => 'EXP-'.date('YmdHis').'-'.rand(1000, 9999),
            'created_by' => auth()->id(),
        ]);
    }
}
