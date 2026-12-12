<nav class="admin__tabs" aria-label="Admin sections">
    <a href="{{ route('admin.invoices') }}" @if($current === 'invoices') aria-current="page" @endif>Invoices</a>
    <a href="{{ route('admin.vouchers') }}" @if($current === 'vouchers') aria-current="page" @endif>Vouchers</a>
</nav>
