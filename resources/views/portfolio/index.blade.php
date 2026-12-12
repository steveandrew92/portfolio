@extends('layouts.site')

@php
    $hero = $data['hero'];
    $services = $data['services'];
    $cases = $data['cases'];
    $hood = $data['under_the_hood'] ?? [];
    $process = $data['process'];
    $cta = $data['cta'];
    $from = collect($services['items'])->min('price');
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
@endphp

@section('content')
    <section class="hero" aria-labelledby="hero-title">
        <div class="marquees" aria-hidden="true">
            @foreach($hero['marquees'] as $row)
                <div class="marquee" data-direction="{{ $row['direction'] }}" data-marquee-id="{{ \Illuminate\Support\Str::snake(\Illuminate\Support\Str::lower($row['text'])) }}" style="--duration: {{ round((int) $row['duration'] * 8 / 3) }}s">
                    <div class="marquee__track">
                        @for($i = 0; $i < 16; $i++)
                            <span class="marquee__item">{{ $row['text'] }}</span>
                        @endfor
                    </div>
                </div>
            @endforeach
        </div>

        <h1 class="hero__logo" id="hero-title">
            <img src="{{ asset('images/brand/logo-wordmark.png') }}" alt="{{ $data['profile']['name'] }}" width="1024" height="299" fetchpriority="high">
        </h1>
        <p class="sr-only">{{ $hero['lead'] }} {{ $hero['price_note'] }} {{ $rp($from) }}.</p>
        <nav class="hero__actions" aria-label="Start">
            @foreach($hero['actions'] as $i => $action)
                <a href="{{ $action['href'] }}" class="hero-cta {{ $i === 0 ? 'hero-cta--primary' : 'hero-cta--secondary' }}">
                    <span class="hero-cta__label">{{ $action['label'] }}</span>
                    <span class="hero-cta__line" aria-hidden="true"></span>
                    <svg class="hero-cta__arrow" width="18" height="10" viewBox="0 0 18 10" fill="none" aria-hidden="true"><path d="M0 5h16M12 1l5 4-5 4" stroke="currentColor" stroke-width="1.25"/></svg>
                </a>
                @if($i === 0 && count($hero['actions']) > 1)
                    <span class="hero__sep" aria-hidden="true"></span>
                @endif
            @endforeach
        </nav>
        <div class="hover-shot" data-hover-shot aria-hidden="true">
            <div class="hover-shot__stage">
                <img class="hover-shot__img" alt="" width="480" height="320" decoding="async">
                <img class="hover-shot__img" alt="" width="480" height="320" decoding="async">
            </div>
        </div>
        <a class="hero-scroll" href="#services" aria-label="Scroll to services">
            <span class="hero-scroll__label">Scroll</span>
            <span class="hero-scroll__mouse" aria-hidden="true"><span class="hero-scroll__wheel"></span></span>
        </a>
        <div class="hero__dock">
            <nav class="hero__links" aria-label="Contact">
                <a href="mailto:{{ $data['profile']['email'] }}">Email</a>
                <a href="{{ $data['profile']['whatsapp'] }}" target="_blank" rel="noopener">WhatsApp</a>
            </nav>
            <a class="status" href="#contact"><span class="status__dot" aria-hidden="true"></span>Open for work</a>
        </div>
    </section>

    <section class="section" id="services" aria-labelledby="services-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $services['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="services-title" data-reveal>{{ $services['title'] }}<sup class="sec-head__count">({{ str_pad((string) count($services['items']), 2, '0', STR_PAD_LEFT) }})</sup></h2>
                <div class="sec-head__meta">
                    <p>Pick a starting point and get a quote. The final price follows the scope, in writing before anything is paid. You then pay by invoice.</p>
                </div>
            </header>
            <ol class="svc-list">
                @foreach($services['items'] as $i => $item)
                    <li class="svc-row" data-reveal>
                        <span class="svc-row__no">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="disp svc-row__name">{{ $item['name'] }}</h3>
                        <p class="svc-row__text">{{ $item['summary'] }}</p>
                        <span class="svc-row__price">From {{ $rp($item['price']) }}</span>
                        <span class="svc-row__ctas">
                            <a href="{{ route('start', ['service' => $item['slug']]) }}" class="pill pill--ghost svc-row__cta" aria-label="Get a quote for {{ $item['name'] }}">Get a quote →</a>
                        </span>
                    </li>
                @endforeach
            </ol>
            <div class="svc-vouchers" id="vouchers" data-reveal>
                <p><strong>Planning a project for later?</strong> Buy a service voucher now and pay less: worth Rp 1.000.000 for Rp 950.000, Rp 5.000.000 for Rp 4.850.000, or Rp 10.000.000 for Rp 9.700.000.</p>
                <a href="{{ route('vouchers') }}" class="pill pill--ghost">See vouchers →</a>
            </div>
        </div>
    </section>

    @if(!empty($hood['items']))
    <section class="section" id="under-the-hood" aria-labelledby="hood-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $hood['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="hood-title" data-reveal>{{ $hood['title'] }}<sup class="sec-head__count">({{ str_pad((string) count($hood['items']), 2, '0', STR_PAD_LEFT) }})</sup></h2>
                @if(!empty($hood['lead']))
                    <div class="sec-head__meta"><p>{{ $hood['lead'] }}</p></div>
                @endif
            </header>
            <ol class="hood-grid">
                @foreach($hood['items'] as $i => $item)
                    <li class="hood-card" data-reveal>
                        <span class="hood-card__no">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="hood-card__title">{{ $item['title'] }}</h3>
                        <p class="hood-card__worry">{{ $item['worry'] }}</p>
                        <p class="hood-card__built">{{ $item['built'] }}</p>
                        <p class="hood-card__result"><span aria-hidden="true">→</span> {{ $item['result'] }}</p>
                        @if(!empty($item['proof']))
                            <p class="hood-card__proof">Shipped on {{ $item['proof'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
    @endif

    <section class="section" id="cases" aria-labelledby="cases-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $cases['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="cases-title" data-reveal>{{ $cases['title'] }}<sup class="sec-head__count">({{ str_pad((string) count($cases['items']), 2, '0', STR_PAD_LEFT) }})</sup></h2>
            </header>
            <ol class="case-list">
                @foreach($cases['items'] as $case)
                    <li class="case-row{{ !empty($case['featured']) ? ' case-row--featured' : '' }}" data-reveal>
                        <div class="case-row__info">
                            <p class="case-row__meta">@if(!empty($case['featured']))<span class="case-row__badge">Featured</span>@endif<span>{{ $case['year'] }}</span><span>{{ $case['role'] }}</span></p>
                            <h3 class="disp case-row__title">
                                @if(!empty($case['link']))
                                    <a href="{{ $case['link'] }}" target="_blank" rel="noopener">{{ $case['title'] }} <span aria-hidden="true">↗</span></a>
                                @else
                                    {{ $case['title'] }}
                                @endif
                            </h3>
                            <p class="case-row__summary">{{ $case['summary'] }}</p>
                            @if(!empty($case['metrics']))
                                <dl class="case-row__metrics">
                                    @foreach($case['metrics'] as $metric)
                                        <div><dt>{{ $metric['label'] }}</dt><dd class="disp">{{ $metric['value'] }}</dd></div>
                                    @endforeach
                                </dl>
                            @endif
                            <ul class="tags">
                                @foreach($case['stack'] as $tech)
                                    <li>{{ $tech }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @if(!empty($case['cover']))
                            <a class="case-row__shot" href="{{ $case['link'] ?? '#' }}" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
                                <img src="{{ $case['cover'] }}" alt="" width="1920" height="1320" loading="lazy" decoding="async">
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>
            @php
                $brands = collect($cases['items'])->filter(fn ($c) => ! empty($c['link']));
            @endphp
            @if($brands->isNotEmpty())
                <div class="brand-strip" data-reveal>
                    <p class="eyebrow">Built for</p>
                    <ul class="brand-strip__list">
                        @foreach($brands as $brand)
                            <li>
                                <a href="{{ $brand['link'] }}" target="_blank" rel="noopener" aria-label="{{ $brand['title'] }}">
                                    @if(!empty($brand['logo']))
                                        <img src="{{ $brand['logo'] }}" alt="{{ $brand['title'] }}" loading="lazy" decoding="async">
                                    @else
                                        <span class="disp">{{ $brand['title'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </section>

    <section class="section on-navy" id="process" aria-labelledby="process-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $process['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="process-title" data-reveal>{{ $process['title'] }}</h2>
            </header>
            <ol class="steps">
                @foreach($process['steps'] as $i => $step)
                    <li data-reveal>
                        <span class="disp steps__no">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    @php
        $ctaWords = explode(' ', trim($cta['title']));
        $ctaLast = array_pop($ctaWords);
        $ctaHead = implode(' ', $ctaWords);
    @endphp
    <section class="section contact-x" aria-labelledby="cta-title">
        <div class="wrap">
            <p class="eyebrow">{{ $cta['eyebrow'] }}</p>
            <h2 class="disp contact-x__title" id="cta-title">
                <span class="contact-x__word" data-reveal>{{ $ctaHead }}</span>
                <span class="contact-x__photo" data-photo-reveal aria-hidden="true">
                    <img src="{{ asset('images/portrait.webp') }}" alt="" width="640" height="800" loading="lazy" data-parallax>
                </span>
                <span class="contact-x__word" data-reveal>{{ $ctaLast }}</span>
            </h2>

            <div class="contact-x__foot">
                <p class="contact-x__lead">{{ $cta['lead'] }}</p>
                <a class="contact-x__mail" href="mailto:{{ $data['profile']['email'] }}">
                    <span class="contact-x__mail-label">Or write to</span>
                    <span class="contact-x__mail-addr">{{ $data['profile']['email'] }}</span>
                </a>
                <a href="{{ route('start') }}" class="contact-x__badge" aria-label="Create something cool">
                    <svg viewBox="0 0 200 200" aria-hidden="true">
                        <defs><path id="badge-ring" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0"/></defs>
                        <text><textPath href="#badge-ring" textLength="486" lengthAdjust="spacing">Create something cool · Create something cool ·</textPath></text>
                    </svg>
                    <span class="contact-x__badge-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
    </section>
    @include('partials.ask', ['inline' => false])
@endsection
