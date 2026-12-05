<x-layouts.erp title="Income">
    @include('erp.finance._transaction-list', [
        'type' => 'income',
        'intro' => 'Record income transactions with auto-numbered receipts.',
        'emptyText' => 'No income recorded yet.',
    ])
</x-layouts.erp>
