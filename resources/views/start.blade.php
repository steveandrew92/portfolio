@extends('layouts.site', ['title' => 'Start a project', 'description' => 'Tell me what you want to build. You get the scope, timeline and price in writing before anything is paid.'])

@php
    $fee = 'Rp '.number_format((int) collect($data['services']['items'])->min('price'), 0, ',', '.');
@endphp

@section('content')
<div class="wrap start">
    <header class="start__head">
        <p class="eyebrow">Create something cool</p>
        <h1 class="disp start__title">Got a project?</h1>
        <p class="start__lead">Answer a few quick questions. Stevent replies within one business day with the scope, timeline and price in writing. Nothing is paid until you agree.</p>
        <ul class="start__points">
            <li><span class="start__num">01</span>About a minute to fill in</li>
            <li><span class="start__num">02</span>A written quote, no obligation</li>
            <li><span class="start__num">03</span>Or message on <a href="{{ $data['profile']['whatsapp'] }}" target="_blank" rel="noopener">WhatsApp</a></li>
        </ul>
        <aside class="start__pay" aria-label="Ways to pay">
            <p><strong>Scope already agreed?</strong> <a href="{{ route('checkout', $service ? ['service' => $service] : []) }}">Book now and pay the {{ $fee }} starting fee</a> as your project deposit.</p>
            <p><strong>Got an invoice?</strong> Open the payment link Stevent sent you.</p>
        </aside>
    </header>
    <div class="start__chat">
        @include('partials.ask', ['inline' => true, 'service' => $service])
    </div>
</div>
@endsection
