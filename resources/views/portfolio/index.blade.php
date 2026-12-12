@extends('layouts.site')

@php
    $hero = $data['hero'];
    $services = $data['services'];
    $cases = $data['cases'];
    $process = $data['process'];
    $cta = $data['cta'];
    $from = collect($services['items'])->min('price');
    $rp = fn ($n) => 'Rp '.number_format((int) $n, 0, ',', '.');
@endphp

@section('content')
    <section class="hero" aria-labelledby="hero-title">
        <div class="marquees" aria-hidden="true">
            @foreach($hero['marquees'] as $row)
                <div class="marquee" data-direction="{{ $row['direction'] }}" style="--duration: {{ (int) $row['duration'] }}s">
                    <div class="marquee__track">
                        @for($i = 0; $i < 6; $i++)
                            <span class="marquee__item">{{ $row['text'] }}</span>
                        @endfor
                    </div>
                </div>
            @endforeach
        </div>

        <h1 class="hero__logo" id="hero-title">
            <img src="{{ asset('images/brand/logo-steventandrean-dark.png') }}" alt="{{ $data['profile']['name'] }}" width="1587" height="1884" fetchpriority="high">
        </h1>
        <p class="hero__lead">{{ $hero['lead'] }} {{ $hero['price_note'] }} <strong>{{ $rp($from) }}</strong>.</p>
        <nav class="hero__actions" aria-label="Start">
            @foreach($hero['actions'] as $i => $action)
                <a href="{{ $action['href'] }}" class="line-link {{ $i === 0 ? 'line-link--strong' : 'line-link--soft' }}">
                    {{ $action['label'] }}
                    <span class="line-link__line" aria-hidden="true"></span>
                    <span class="line-link__arrow" aria-hidden="true">→</span>
                </a>
                @if($i === 0 && count($hero['actions']) > 1)
                    <span class="hero__sep" aria-hidden="true"></span>
                @endif
            @endforeach
        </nav>
        <a class="hero__scroll" href="#services">Scroll</a>
    </section>

    <section class="section" id="services" aria-labelledby="services-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $services['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="services-title" data-reveal>{{ $services['title'] }}</h2>
                <div class="sec-head__meta">
                    <span>({{ str_pad((string) count($services['items']), 2, '0', STR_PAD_LEFT) }})</span>
                    <p>{{ $services['lead'] }}</p>
                </div>
            </header>
            <ol class="svc-list">
                @foreach($services['items'] as $i => $item)
                    <li class="svc-row" data-reveal>
                        <span class="svc-row__no">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="disp svc-row__name">{{ $item['name'] }}</h3>
                        <p class="svc-row__text">{{ $item['summary'] }}</p>
                        <span class="svc-row__price">From {{ $rp($item['price']) }}</span>
                        <a href="{{ route('checkout', ['service' => $item['slug']]) }}" class="pill pill--ghost svc-row__cta" aria-label="Book {{ $item['name'] }}, from {{ $rp($item['price']) }}">Book it →</a>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="section" id="cases" aria-labelledby="cases-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $cases['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="cases-title" data-reveal>{{ $cases['title'] }}</h2>
                <div class="sec-head__meta"><span>({{ str_pad((string) count($cases['items']), 2, '0', STR_PAD_LEFT) }})</span></div>
            </header>
            <ol class="case-list">
                @foreach($cases['items'] as $case)
                    <li class="case-row" data-reveal>
                        <span class="case-row__year">{{ $case['year'] }}</span>
                        <h3 class="disp case-row__title">
                            @if(!empty($case['link']))
                                <a href="{{ $case['link'] }}" style="text-decoration:none">{{ $case['title'] }} <span aria-hidden="true">↗</span></a>
                            @else
                                {{ $case['title'] }}
                            @endif
                        </h3>
                        <div class="case-row__body">
                            <span class="case-row__role">{{ $case['role'] }}</span>
                            <p>{{ $case['summary'] }}</p>
                            <ul class="tags">
                                @foreach($case['stack'] as $tech)
                                    <li>{{ $tech }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </li>
                @endforeach
            </ol>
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
                <a href="{{ route('checkout') }}" class="contact-x__badge" aria-label="Create something cool">
                    <svg viewBox="0 0 200 200" aria-hidden="true">
                        <defs><path id="badge-ring" d="M100,100 m-78,0 a78,78 0 1,1 156,0 a78,78 0 1,1 -156,0"/></defs>
                        <text><textPath href="#badge-ring" textLength="486" lengthAdjust="spacing">Create something cool · Create something cool ·</textPath></text>
                    </svg>
                    <span class="contact-x__badge-arrow" aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
    </section>
@endsection
