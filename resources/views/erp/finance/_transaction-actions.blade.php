<a href="{{ route($routeBase.'.edit', $transaction) }}" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-brand transition hover:bg-brand-50 hover:text-brand-dark" data-tip="Edit" aria-label="Edit"><x-erp.action-icon name="edit" /></a>
<form action="{{ route($routeBase.'.destroy', $transaction) }}" method="POST" class="inline" onsubmit="return confirm('Delete this {{ $noun }} record?');">
    @csrf
    @method('DELETE')
    <button type="submit" class="action-tip mx-0.5 inline-flex items-center justify-center rounded-md p-1.5 align-middle text-gray-400 transition hover:bg-red-50 hover:text-red-600" data-tip="Delete" aria-label="Delete"><x-erp.action-icon name="delete" /></button>
</form>
