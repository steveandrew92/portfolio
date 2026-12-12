@extends('layouts.site', ['title' => 'Invoices', 'noindex' => true])

@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $labels = ['unpaid' => 'Unpaid', 'paid' => 'Paid', 'cancelled' => 'Cancelled'];
    $created = session('created') ? collect($invoices)->firstWhere('code', session('created')) : null;
@endphp

@section('content')
<section class="wrap admin" aria-labelledby="admin-title">
    <div class="admin__top">
        <div>
            <p class="eyebrow">Admin</p>
            <h1 class="disp admin__title" id="admin-title">Invoices</h1>
            @include('admin.tabs', ['current' => 'invoices'])
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="pill pill--ghost">Sign out</button>
        </form>
    </div>

    @if($created)
        <div class="admin__created" role="status">
            <p><strong>{{ $created['number'] }}</strong> is ready. Send this link to {{ $created['client_name'] }}:</p>
            <div class="admin__link">
                <input type="text" readonly value="{{ route('invoice.show', $created['code']) }}" data-copy-source aria-label="Invoice link">
                <button type="button" class="pill" data-copy>Copy link</button>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.invoices.store') }}" class="admin__form" novalidate>
        @csrf
        <h2 class="admin__h2">New invoice</h2>
        @if($errors->any())
            <div class="alert" role="alert">Please check the fields marked below.</div>
        @endif
        <div class="field-row">
            <label class="field">Client name <input type="text" name="client_name" value="{{ old('client_name') }}" maxlength="100" required></label>
            <label class="field">Client email <input type="email" name="client_email" value="{{ old('client_email') }}" maxlength="255" required></label>
            <label class="field">Client phone (optional) <input type="tel" name="client_phone" value="{{ old('client_phone') }}" maxlength="30"></label>
        </div>
        @error('client_name')<p class="error">{{ $message }}</p>@enderror
        @error('client_email')<p class="error">{{ $message }}</p>@enderror
        @error('client_phone')<p class="error">{{ $message }}</p>@enderror
        <div class="field-row">
            <label class="field admin__wide">What it is for <input type="text" name="description" value="{{ old('description') }}" maxlength="255" placeholder="Website company profile, payment 1 of 2" required></label>
            <label class="field">Amount (Rp) <input type="number" name="amount" value="{{ old('amount') }}" min="10000" step="1" inputmode="numeric" placeholder="2500000" required></label>
        </div>
        @error('description')<p class="error">{{ $message }}</p>@enderror
        @error('amount')<p class="error">{{ $message }}</p>@enderror
        <button type="submit" class="pill">Create invoice →</button>
    </form>

    <h2 class="admin__h2">All invoices</h2>
    @if(count($invoices) === 0)
        <p class="admin__empty">No invoices yet.</p>
    @else
        <div class="admin__table-wrap">
            <table class="admin__table">
                <thead>
                    <tr><th>Invoice</th><th>Client</th><th>For</th><th>Amount</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($invoices as $invoice)
                        <tr>
                            <td><a href="{{ route('invoice.show', $invoice['code']) }}" target="_blank" rel="noopener">{{ $invoice['number'] }}</a><br><small>{{ \Illuminate\Support\Carbon::parse($invoice['created_at'])->timezone('Asia/Jakarta')->format('j M Y') }}</small></td>
                            <td>{{ $invoice['client_name'] }}<br><small>{{ $invoice['client_email'] }}</small></td>
                            <td>{{ $invoice['description'] }}</td>
                            <td>{{ $rp($invoice['amount']) }}@if(!empty($invoice['voucher']))<br><small>Voucher {{ $invoice['voucher'] }} covered {{ $rp($invoice['voucher_applied'] ?? 0) }}</small>@endif</td>
                            <td><span class="badge badge--{{ $invoice['status'] }}">{{ $labels[$invoice['status']] ?? $invoice['status'] }}</span></td>
                            <td class="admin__actions">
                                @if($invoice['status'] === 'unpaid')
                                    <button type="button" class="link-btn" data-copy data-copy-value="{{ route('invoice.show', $invoice['code']) }}">Copy link</button>
                                    <form method="POST" action="{{ route('admin.invoices.cancel', $invoice['code']) }}" onsubmit="return confirm('Cancel {{ $invoice['number'] }}? The link will stop taking payments.')">
                                        @csrf
                                        <button type="submit" class="link-btn">Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
