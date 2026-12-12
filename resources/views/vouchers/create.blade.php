@extends('layouts.site', ['title' => 'Service vouchers', 'description' => 'Buy a prepaid service voucher from Stevent Andrean and pay securely through Duitku. Use it later on an invoice for website, web app or system analysis work.'])

@php
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
    $current = $tiers[old('voucher', $selected)] ?? reset($tiers);
@endphp

@section('content')
<div class="wrap checkout">
    <section class="checkout__main" aria-labelledby="vouchers-title">
        <p class="eyebrow">Plan ahead, pay less</p>
        <h1 class="disp checkout__title" id="vouchers-title">Vouchers.</h1>
        <p>Pay less now, use it on a project later.</p>

        @if(session('voucher_error'))
            <p class="alert" role="alert">{{ session('voucher_error') }}</p>
        @endif
        @if($errors->any())
            <div class="alert" role="alert">Please check the fields marked below.</div>
        @endif

        <form id="voucher-form" method="POST" action="{{ route('vouchers.store') }}" novalidate>
            @csrf

            <fieldset class="q-step">
                <legend>Pick a voucher</legend>
                <div class="voucher-cards">
                    @foreach($tiers as $key => $tier)
                        <label class="voucher-card">
                            <input type="radio" name="voucher" value="{{ $key }}" data-name="Voucher worth {{ $rp($tier['value']) }}" data-price="{{ $rp($tier['price']) }}" @checked(old('voucher', $selected) === $key) required>
                            <span>
                                <span class="voucher-card__value">Worth {{ $rp($tier['value']) }}</span>
                                <span class="voucher-card__price">{{ $rp($tier['price']) }}</span>
                                <span class="voucher-card__meta">Save {{ $rp($tier['value'] - $tier['price']) }} · usable from {{ $tier['wait_days'] }} days after purchase</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('voucher')<p class="error">{{ $message }}</p>@enderror
            </fieldset>

            <ul class="voucher-rules">
                <li>One voucher per invoice. Any value left over is forfeited.</li>
                <li>Valid {{ $validMonths }} months. No refunds or cash.</li>
            </ul>

            <fieldset class="q-step">
                <legend>Your details</legend>
                <div class="field-row">
                    <label class="field">Name <input type="text" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required></label>
                    <label class="field">Email <input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></label>
                    <label class="field">WhatsApp (optional) <input type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" placeholder="08xx"></label>
                </div>
                @error('name')<p class="error">{{ $message }}</p>@enderror
                @error('email')<p class="error">{{ $message }}</p>@enderror
                @error('phone')<p class="error">{{ $message }}</p>@enderror
            </fieldset>

            <fieldset class="q-step">
                <legend>Before you pay</legend>
                <label class="check">
                    <input type="checkbox" name="agree" value="1" @checked(old('agree')) required>
                    <span>I accept the <a href="{{ route('terms') }}#s3" target="_blank">Terms</a> and <a href="{{ route('refund') }}" target="_blank">Refund policy</a>.</span>
                </label>
                @error('agree')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
        </form>
    </section>

    <aside class="summary on-navy" aria-labelledby="summary-title">
        <p class="eyebrow" id="summary-title" style="color: var(--muted-on-navy)">Your order</p>
        <div class="summary__row"><span data-summary-name>Voucher worth {{ $rp($current['value']) }}</span><span data-summary-price>{{ $rp($current['price']) }}</span></div>
        <div class="summary__row" style="color: var(--muted-on-navy)"><span>Currency</span><span>IDR</span></div>
        <div class="summary__total"><span>Total</span><span class="disp" data-summary-price>{{ $rp($current['price']) }}</span></div>
        <button type="submit" form="voucher-form" class="pill pill--light">Pay with Duitku</button>
        <p class="summary__note">Your code appears right after payment.</p>
    </aside>
</div>
@endsection
