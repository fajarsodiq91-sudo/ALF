<x-layouts.erp title="Record Expense">
    <x-finance.form-card :back="route('finance.expenses')" title="Record Expense" subtitle="Money paid out of a company account." tone="rose" icon="expense">
        <form action="{{ route('finance.expenses.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('erp.finance.expenses._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
