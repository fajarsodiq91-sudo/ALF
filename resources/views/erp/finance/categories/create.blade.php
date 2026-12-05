<x-layouts.erp title="Add Category">
    <x-finance.form-card :back="route('finance.categories')" title="Add Category" subtitle="Group income and expenses for reporting." tone="violet" icon="category">
        <form action="{{ route('finance.categories.store') }}" method="POST">
            @csrf
            @include('erp.finance.categories._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
