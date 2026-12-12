@extends('layouts.site', ['title' => 'Checkout', 'description' => 'Book a service from Stevent Andrean and pay securely through Duitku.'])

@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $current = $services[old('service', $selected)] ?? reset($services);
    $chat = $errors->any() || session('checkout_error') ? 'off' : 'on';
@endphp

@section('content')
<div class="wrap checkout">
    <section class="checkout__main" aria-labelledby="checkout-title">
        <p class="eyebrow">Create something cool</p>
        <h1 class="disp checkout__title" id="checkout-title">Got a project?</h1>

        @if(session('checkout_error'))
            <p class="alert" role="alert">{{ session('checkout_error') }}</p>
        @endif
        @if($errors->any())
            <div class="alert" role="alert">Please check the fields marked below.</div>
        @endif

        @if($chat === 'on')
            <div class="progress" aria-hidden="true">
                <span class="progress__bar"><span class="progress__fill" data-progress-fill></span></span>
                <span data-progress-count></span>
            </div>
            <div class="chat" data-chat-log aria-live="polite"></div>
        @endif

        <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" data-chat="{{ $chat }}" novalidate>
            @csrf

            <fieldset class="q-step" data-question="Hey! What are we building?">
                <legend>What are we building?</legend>
                <div class="choices">
                    @foreach($services as $slug => $service)
                        <label class="choice">
                            <input type="radio" name="service" value="{{ $slug }}" data-name="{{ $service['name'] }}" data-price="{{ (int) $service['price'] }}" @checked(old('service', $selected) === $slug) required>
                            <span><span data-choice-label>{{ $service['name'] }}</span> <small>from {{ $rp($service['price']) }}</small></span>
                        </label>
                    @endforeach
                </div>
                @error('service')<p class="error">{{ $message }}</p>@enderror
                <button type="button" class="pill q-next">Next →</button>
            </fieldset>

            <fieldset class="q-step" data-question="Nice. What does the business do?">
                <legend>What does the business do?</legend>
                <div class="field-row">
                    <label class="field">Your business <input type="text" name="business" value="{{ old('business') }}" maxlength="200" placeholder="A coffee shop with 2 branches"></label>
                </div>
                @error('business')<p class="error">{{ $message }}</p>@enderror
                <button type="button" class="pill q-next">Next →</button>
            </fieldset>

            <fieldset class="q-step" data-question="What should it do for you? A few lines is plenty.">
                <legend>What should it do for you?</legend>
                <div class="field-row">
                    <label class="field">Brief (optional) <textarea name="brief" maxlength="2000" placeholder="Take orders online, show the menu, link to WhatsApp...">{{ old('brief') }}</textarea></label>
                </div>
                @error('brief')<p class="error">{{ $message }}</p>@enderror
                <button type="button" class="pill q-next">Next →</button>
            </fieldset>

            <fieldset class="q-step" data-question="Who do I send the invoice to?">
                <legend>Who do I send the invoice to?</legend>
                <div class="field-row">
                    <label class="field">Name <input type="text" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required></label>
                    <label class="field">Email <input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></label>
                    <label class="field">WhatsApp (optional) <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" placeholder="08xx"></label>
                </div>
                @error('name')<p class="error">{{ $message }}</p>@enderror
                @error('email')<p class="error">{{ $message }}</p>@enderror
                @error('phone')<p class="error">{{ $message }}</p>@enderror
                <button type="button" class="pill q-next">Next →</button>
            </fieldset>

            <fieldset class="q-step" data-question="Last thing. Read the Terms and Refund policy, then hit Pay.">
                <legend>Before you pay</legend>
                <label class="check">
                    <input type="checkbox" name="agree" value="1" @checked(old('agree')) required>
                    <span>I have read and accept the <a href="{{ route('terms') }}" target="_blank">Terms of service</a> and the <a href="{{ route('refund') }}" target="_blank">Refund policy</a>.</span>
                </label>
                @error('agree')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
        </form>
    </section>

    <aside class="summary on-navy" aria-labelledby="summary-title">
        <p class="eyebrow" id="summary-title" style="color: var(--muted-on-navy)">Your order</p>
        <div class="summary__row"><span data-summary-name>{{ $current['name'] }}</span><span data-summary-price>{{ $rp($current['price']) }}</span></div>
        <div class="summary__row" style="color: var(--muted-on-navy)"><span>Currency</span><span>IDR</span></div>
        <div class="summary__total"><span>Total</span><span class="disp" data-summary-price>{{ $rp($current['price']) }}</span></div>
        <button type="submit" form="checkout-form" class="pill pill--light" data-checkout-submit>Pay with Duitku</button>
        <p class="summary__note">This is the starting fee for the service you pick. Anything beyond it is quoted in writing before work starts. You will choose a payment method on the Duitku page.</p>
    </aside>
</div>
@endsection
