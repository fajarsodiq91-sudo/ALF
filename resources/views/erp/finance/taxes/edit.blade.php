<x-layouts.erp title="Edit Tax">
    <x-finance.form-card :back="route('finance.taxes')" title="Edit Tax" subtitle="A tax rate to apply to transactions." tone="violet" icon="tax">
        <form action="{{ route('finance.taxes.update', $tax) }}" method="POST">
            @csrf
            @method('PUT')
            @include('erp.finance.taxes._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
