<x-layouts.erp title="Edit Loan">
    <x-finance.form-card :back="route('finance.loans.show', $loan)" title="Edit Loan" subtitle="An interest-free loan between the owner and the company." tone="orange" icon="loan">
        <form action="{{ route('finance.loans.update', $loan) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('erp.finance.loans._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
