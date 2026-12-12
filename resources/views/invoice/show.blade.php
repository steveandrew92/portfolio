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

    <div style="display:flex;flex-wrap:wrap;gap:12px">
        @if($invoice['status'] === 'unpaid')
            <form method="POST" action="{{ route('invoice.pay', $invoice['code']) }}">
                @csrf
                <button type="submit" class="pill">Pay {{ $rp($invoice['amount']) }} →</button>
            </form>
        @endif
        <a class="pill pill--ghost" href="{{ $data['profile']['whatsapp'] }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
    </div>

    <p class="invoice__fine">By paying you agree to the <a href="{{ route('terms') }}">Terms</a> and <a href="{{ route('refund') }}">Refund policy</a>.</p>
</section>
@endsection
