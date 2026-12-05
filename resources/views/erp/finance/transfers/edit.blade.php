<x-layouts.erp title="Edit Transfer">
    <x-finance.form-card :back="route('finance.transfers')" title="Edit Transfer" subtitle="Move funds between two company accounts." tone="blue" icon="transfer">
        <form action="{{ route('finance.transfers.update', $transfer) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('erp.finance.transfers._form')
        </form>
    </x-finance.form-card>
</x-layouts.erp>
