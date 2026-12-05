<x-layouts.erp title="Record Tax Payment">
    <x-finance.form-card :back="route('finance.tax-payments')" title="Record Tax Payment" subtitle="Tax remitted to the tax office." tone="amber" icon="tax">
        <form action="{{ route('finance.tax-payments.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('erp.finance.tax-payments._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
