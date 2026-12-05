<x-layouts.erp title="Record Income">
    <x-finance.form-card :back="route('finance.income')" title="Record Income" subtitle="Money received into a company account." tone="emerald" icon="income">
        <form action="{{ route('finance.income.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('erp.finance.income._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
