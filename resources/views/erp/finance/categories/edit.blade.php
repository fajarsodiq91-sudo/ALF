<x-layouts.erp title="Edit Category">
    <x-finance.form-card :back="route('finance.categories')" title="Edit Category" subtitle="Group income and expenses for reporting." tone="violet" icon="category">
        <form action="{{ route('finance.categories.update', $category) }}" method="POST">
            @csrf
            @method('PUT')
            @include('erp.finance.categories._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
