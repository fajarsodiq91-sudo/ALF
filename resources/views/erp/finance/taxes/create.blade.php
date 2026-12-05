<x-layouts.erp title="Add Tax">
    <x-finance.form-card :back="route('finance.taxes')" title="Add Tax" subtitle="A tax rate to apply to transactions." tone="violet" icon="tax">
        <form action="{{ route('finance.taxes.store') }}" method="POST">
            @csrf
            @include('erp.finance.taxes._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
