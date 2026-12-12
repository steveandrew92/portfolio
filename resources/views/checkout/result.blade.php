@extends('layouts.site', ['title' => 'Payment status'])

@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $copy = [
        'paid' => ['Paid.', 'Payment received. Thank you! I will reach out by email to lock the scope and start.'],
        'pending' => ['Almost.', 'Your payment is still being confirmed. If you already paid, this page updates once Duitku confirms it. You will also get an email from me.'],
        'failed' => ['Not paid.', 'The payment did not go through. Nothing was charged by this site. You can try again below.'],
        'cancelled' => ['Cancelled.', 'You left the payment page before paying. Your order is saved, so you can try again any time.'],
        'unknown' => ['Hmm.', 'I could not find that order. If you paid, send me the receipt and I will sort it out.'],
    ][$state];
    $isInvoice = $order && !empty($order['invoice']);
    if ($isInvoice && $state === 'paid') {
        $copy[1] = 'Payment received. Thank you! A receipt from Duitku is on its way to your email.';
    }
    if ($isInvoice && $state === 'cancelled') {
        $copy[1] = 'You left the payment page before paying. Your invoice is still open, so you can pay any time from its link.';
    }
@endphp

@section('content')
<section class="wrap result" aria-labelledby="result-title">
    <p class="eyebrow">Payment status</p>
    <h1 class="disp result__title" id="result-title">{{ $copy[0] }}</h1>
    <p>{{ $copy[1] }}</p>

    @if($order)
        <dl>
            <dt>Order</dt><dd>{{ $order['order_id'] }}</dd>
            <dt>{{ $isInvoice ? 'For' : 'Service' }}</dt><dd>{{ $order['product'] }}</dd>
            <dt>Amount</dt><dd>{{ $rp($order['amount']) }}</dd>
            @if(!empty($order['reference']))<dt>Duitku reference</dt><dd>{{ $order['reference'] }}</dd>@endif
        </dl>
    @endif

    <div style="display:flex;flex-wrap:wrap;gap:12px">
        @if(in_array($state, ['failed', 'cancelled'], true) && $isInvoice)
            <a class="pill" href="{{ route('invoice.show', $order['invoice']) }}">Back to the invoice</a>
        @elseif(in_array($state, ['failed', 'cancelled'], true) && $order)
            <a class="pill" href="{{ route('checkout', ['service' => $order['service']]) }}">Try again</a>
        @elseif($state === 'pending' && $order)
            <a class="pill" href="{{ request()->fullUrl() }}">Check again</a>
        @endif
        <a class="pill pill--ghost" href="{{ $data['profile']['whatsapp'] }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
        <a class="pill pill--ghost" href="{{ route('home') }}">Back home</a>
    </div>
</section>
@endsection
