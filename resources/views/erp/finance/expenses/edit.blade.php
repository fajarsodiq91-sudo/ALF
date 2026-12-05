<x-layouts.erp title="Edit Expense">
    <x-finance.form-card :back="route('finance.expenses')" title="Edit Expense" subtitle="Money paid out of a company account." tone="rose" icon="expense">
        <form action="{{ route('finance.expenses.update', $transaction) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('erp.finance.expenses._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
