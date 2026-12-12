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
                <h2 class="disp sec-head__title" id="cases-title" data-reveal>{{ $cases['title'] }}<sup class="sec-head__count">({{ str_pad((string) count($cases['items']), 2, '0', STR_PAD_LEFT) }})</sup></h2>
            </header>
            <ol class="case-list">
                @foreach($cases['items'] as $case)
                    <li class="case-row" data-reveal>
                        <div class="case-row__info">
                            <p class="case-row__meta"><span>{{ $case['year'] }}</span><span>{{ $case['role'] }}</span></p>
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
                                <img src="{{ $case['cover'] }}" alt="" width="960" height="600" loading="lazy" decoding="async">
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="section" id="cases" aria-labelledby="cases-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $cases['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="cases-title" data-reveal>{{ $cases['title'] }}<sup class="sec-head__count">({{ str_pad((string) count($cases['items']), 2, '0', STR_PAD_LEFT) }})</sup></h2>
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
    @php
        $askConfig = [
            'endpoint' => route('consult.store'),
            'checkout' => route('checkout'),
            'profile' => [
                'name' => $data['profile']['name'],
                'email' => $data['profile']['email'],
                'whatsapp' => $data['profile']['whatsapp'],
            ],
            'services' => collect($services['items'])->map(fn ($s) => ['name' => $s['name'], 'slug' => $s['slug'], 'price' => (int) $s['price'], 'summary' => $s['summary']])->values(),
            'cases' => collect($cases['items'])->map(fn ($c) => ['title' => $c['title'], 'role' => $c['role'], 'summary' => $c['summary']])->values(),
            'steps' => collect($process['steps'])->map(fn ($st) => ['title' => $st['title'], 'text' => $st['text']])->values(),
        ];
    @endphp
    <button type="button" class="ask-fab" data-ask-open aria-controls="ask" aria-expanded="false">
        <span class="ask-fab__icon" aria-hidden="true"><span class="brand__mark"></span><span class="ask__dot"></span></span>
        <span class="ask-fab__label">Ask me anything</span>
    </button>
    <section class="ask" id="ask" role="dialog" aria-labelledby="ask-title" hidden data-ask data-config='@json($askConfig)'>
        <header class="ask__head">
            <span class="ask__avatar" aria-hidden="true"><span class="brand__mark"></span><span class="ask__dot"></span></span>
            <div class="ask__who">
                <p class="ask__title" id="ask-title">Stevent's assistant</p>
                <p class="ask__status">Usually replies in seconds</p>
            </div>
            <button type="button" class="ask__icon" data-ask-restart aria-label="Start over">↺</button>
            <button type="button" class="ask__icon" data-ask-close aria-label="Close">✕</button>
        </header>
        <div class="ask__progress" data-ask-progress hidden><div class="ask__progress-bar"><span></span></div><small></small></div>
        <div class="ask__log" data-ask-log aria-live="polite"></div>
        <div class="ask__input" data-ask-input></div>
    </section>
@endsection
