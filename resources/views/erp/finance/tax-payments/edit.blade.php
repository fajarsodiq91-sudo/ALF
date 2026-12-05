<x-layouts.erp title="Edit Tax Payment">
    <x-finance.form-card :back="route('finance.tax-payments')" title="Edit Tax Payment" subtitle="Tax remitted to the tax office." tone="amber" icon="tax">
        <form action="{{ route('finance.tax-payments.update', $taxPayment) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('erp.finance.tax-payments._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
