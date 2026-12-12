@extends('layouts.site', ['title' => 'Invoice '.$invoice['number'], 'description' => 'Invoice from '.$data['profile']['name'].'.', 'noindex' => true])

@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $heading = ['unpaid' => 'Invoice.', 'paid' => 'Paid.', 'cancelled' => 'Cancelled.'][$invoice['status']] ?? 'Invoice.';
@endphp

@section('content')
<section class="wrap result invoice" aria-labelledby="invoice-title">
    <p class="eyebrow">{{ $invoice['number'] }}</p>
    <h1 class="disp result__title" id="invoice-title">{{ $heading }}</h1>

    @if(session('pay_error'))
        <p class="alert" role="alert">{{ session('pay_error') }}</p>
    @endif

    @if($invoice['status'] === 'paid')
        <p>This invoice is paid. Thank you!</p>
    @elseif($invoice['status'] === 'cancelled')
        <p>This invoice was cancelled, so it no longer takes payments. If that looks wrong, message me on WhatsApp.</p>
    @else
        <p>Hi {{ $invoice['client_name'] }}, here is your invoice. You pay securely through Duitku.</p>
    @endif

    <dl>
        <dt>From</dt><dd>{{ $data['profile']['name'] }}</dd>
        <dt>To</dt><dd>{{ $invoice['client_name'] }}</dd>
        <dt>For</dt><dd>{{ $invoice['description'] }}</dd>
        <dt>Amount</dt><dd class="invoice__amount">{{ $rp($invoice['amount']) }}</dd>
        <dt>Issued</dt><dd>{{ \Illuminate\Support\Carbon::parse($invoice['created_at'])->timezone('Asia/Jakarta')->format('j F Y') }}</dd>
        @if($invoice['status'] === 'paid' && !empty($invoice['paid_at']))
            <dt>Paid</dt><dd>{{ \Illuminate\Support\Carbon::parse($invoice['paid_at'])->timezone('Asia/Jakarta')->format('j F Y') }}</dd>
        @endif
    </dl>

    @if($invoice['status'] === 'paid' && !empty($invoice['voucher']))
        <p class="invoice__note">Paid with voucher {{ $invoice['voucher'] }}, which covered {{ $rp($invoice['voucher_applied'] ?? 0) }}.</p>
    @endif

    @if($invoice['status'] === 'unpaid')
        <div class="voucher-box">
            @if($applied)
                @php
                    $v = $applied['voucher'];
                @endphp
                <p class="voucher-box__title">Voucher {{ $v['code'] }} applied</p>
                <dl class="voucher-box__sum">
                    <dt>Invoice</dt><dd>{{ $rp($invoice['amount']) }}</dd>
                    <dt>Voucher worth</dt><dd>{{ $rp($v['value']) }}</dd>
                    <dt>Voucher covers</dt><dd>− {{ $rp($applied['covered']) }}</dd>
                    <dt>You pay now</dt><dd class="invoice__amount">{{ $rp($applied['due']) }}</dd>
                </dl>
                <form method="POST" action="{{ route('invoice.voucher.remove', $invoice['code']) }}">
                    @csrf
                    <button type="submit" class="link-btn">Remove voucher</button>
                </form>
            @else
                <form method="POST" action="{{ route('invoice.voucher', $invoice['code']) }}" class="voucher-box__form" novalidate>
                    @csrf
                    <label class="field">Have a voucher? <input type="text" name="voucher_code" value="{{ old('voucher_code') }}" maxlength="30" placeholder="SA-XXXX-XXXX-XXXX" autocomplete="off" autocapitalize="characters" spellcheck="false"></label>
                    <button type="submit" class="pill pill--ghost">Apply</button>
                </form>
                <p class="voucher-box__hint">One voucher per payment.</p>
            @endif
            @if($voucherError)<p class="error" role="alert">{{ $voucherError }}</p>@endif
            @error('voucher_code')<p class="error" role="alert">{{ $message }}</p>@enderror
        </div>
    @endif

    <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-start">
        @if($invoice['status'] === 'unpaid')
            <form method="POST" action="{{ route('invoice.pay', $invoice['code']) }}" class="invoice__pay">
                @csrf
                @if($applied && $applied['forfeit'] > 0)
                    <label class="check voucher-box__forfeit">
                        <input type="checkbox" name="forfeit_ok" value="1" required>
                        <span>I understand that the remaining <strong>{{ $rp($applied['forfeit']) }}</strong> of this voucher will be forfeited. It can't be used again or exchanged for cash.</span>
                    </label>
                    @error('forfeit_ok')<p class="error" role="alert">{{ $message }}</p>@enderror
                @endif
                @if($applied && $applied['due'] === 0)
                    <button type="submit" class="pill">Pay with voucher →</button>
                @elseif($applied)
                    <button type="submit" class="pill">Pay {{ $rp($applied['due']) }} →</button>
                @else
                    <button type="submit" class="pill">Pay {{ $rp($invoice['amount']) }} →</button>
                @endif
            </form>
        @endif
        <a class="pill pill--ghost" href="{{ $data['profile']['whatsapp'] }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
    </div>

    <p class="invoice__fine">By paying you agree to the <a href="{{ route('terms') }}">Terms</a> and <a href="{{ route('refund') }}">Refund policy</a>.</p>
</section>
@endsection
