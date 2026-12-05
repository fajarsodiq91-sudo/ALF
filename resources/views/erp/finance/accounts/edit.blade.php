<x-layouts.erp title="Edit Account">
    <x-finance.form-card :back="route('finance.accounts')" title="Edit Account" subtitle="A bank, cash or e-wallet account the company uses." tone="slate" icon="account">
        <form action="{{ route('finance.accounts.update', $account) }}" method="POST">
            @csrf
            @method('PUT')
            @include('erp.finance.accounts._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
