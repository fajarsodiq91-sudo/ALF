<x-layouts.erp title="Expenses">
    @include('erp.finance._transaction-list', [
        'type' => 'expense',
        'intro' => 'Record expense transactions with auto-numbered invoices.',
        'emptyText' => 'No expenses recorded yet.',
    ])
</x-layouts.erp>
