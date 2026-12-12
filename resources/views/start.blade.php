@extends('layouts.site', ['title' => 'Start a project', 'description' => 'Tell me what you want to build. You get the scope, timeline and price in writing before anything is paid.'])

@section('content')
<div class="wrap start">
    <header class="start__head">
        <p class="eyebrow">Create something cool</p>
        <h1 class="disp start__title">Got a project?</h1>
        <p class="start__lead">Answer a few quick questions. Stevent replies within one business day with the scope, timeline and price in writing. Nothing is paid until you agree.</p>
        <ul class="start__points">
            <li><span class="start__num">01</span>About two minutes to fill in</li>
            <li><span class="start__num">02</span>A written quote, no obligation</li>
            <li><span class="start__num">03</span>Or message on <a href="{{ $data['profile']['whatsapp'] }}" target="_blank" rel="noopener">WhatsApp</a></li>
        </ul>
        <aside class="start__pay" aria-label="Ways to pay">
            <p><strong>Got an invoice?</strong> Open the payment link Stevent sent you. You can use a voucher there.</p>
            <p><strong>Planning ahead?</strong> <a href="{{ route('vouchers') }}">Buy a service voucher</a> now and pay less later.</p>
        </aside>
    </header>
    <div class="start__chat">
        @include('partials.ask', ['inline' => true, 'service' => $service])
    </div>
</div>
@endsection
