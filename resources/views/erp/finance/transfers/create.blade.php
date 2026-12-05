<x-layouts.erp title="Record Transfer">
    <x-finance.form-card :back="route('finance.transfers')" title="Record Transfer" subtitle="Move funds between two company accounts." tone="blue" icon="transfer">
        <form action="{{ route('finance.transfers.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('erp.finance.transfers._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
