<x-layouts.erp title="Record Loan">
    <x-finance.form-card :back="route('finance.loans')" title="Record Loan" subtitle="An interest-free loan between the owner and the company." tone="orange" icon="loan">
        <form action="{{ route('finance.loans.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('erp.finance.loans._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
