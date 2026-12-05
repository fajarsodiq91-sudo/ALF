<x-layouts.erp title="Edit Income">
    <x-finance.form-card :back="route('finance.income')" title="Edit Income" subtitle="Money received into a company account." tone="emerald" icon="income">
        <form action="{{ route('finance.income.update', $transaction) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('erp.finance.income._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
