<x-layouts.erp title="Add Account">
    <x-finance.form-card :back="route('finance.accounts')" title="Add Account" subtitle="A bank, cash or e-wallet account the company uses." tone="slate" icon="account">
        <form action="{{ route('finance.accounts.store') }}" method="POST">
            @csrf
            @include('erp.finance.accounts._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
