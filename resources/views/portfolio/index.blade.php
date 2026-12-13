@extends('layouts.site')

@php
    $hero = $data['hero'];
    $services = $data['services'];
    $cases = $data['cases'];
    $hood = $data['under_the_hood'] ?? [];
    $process = $data['process'];
    $cta = $data['cta'];
    $from = collect($services['items'])->min('price');
    $voucherTiers = config('vouchers.tiers', []);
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
        <a class="hero-scroll" href="#under-the-hood" aria-label="Scroll to the work">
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

    @php
        $caseSlugs = collect($cases['items'])->mapWithKeys(fn ($c) => [\Illuminate\Support\Str::lower($c['title']) => $c['slug'] ?? null]);
        $proofLink = function (string $proof) use ($caseSlugs) {
            foreach (array_map('trim', explode('·', $proof)) as $name) {
                $slug = $caseSlugs[\Illuminate\Support\Str::lower($name)] ?? null;
                if ($slug) return '#case-'.$slug;
            }
            return '#cases';
        };
    @endphp

    @if(!empty($hood['items']))
    <section class="section hood" id="under-the-hood" aria-labelledby="hood-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $hood['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="hood-title" data-reveal>{{ $hood['title'] }}<sup class="sec-head__count">({{ str_pad((string) count($hood['items']), 2, '0', STR_PAD_LEFT) }})</sup></h2>
                @if(!empty($hood['lead']))
                    <div class="sec-head__meta"><p>{{ $hood['lead'] }}</p></div>
                @endif
            </header>
            <ol class="hood-index" data-hood>
                @foreach($hood['items'] as $i => $item)
                    @php $no = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT); @endphp
                    <li class="hood-item{{ $i === 0 ? ' is-active' : '' }}" style="--row: {{ $i + 1 }}">
                        <h3 class="hood-item__head">
                            <button type="button" class="hood-row" id="hood-btn-{{ $no }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}" aria-controls="hood-panel-{{ $no }}" data-hood-row>
                                <span class="hood-row__no">{{ $no }}</span>
                                <span class="hood-row__title">{{ $item['title'] }}</span>
                                <span class="hood-row__icon" aria-hidden="true"></span>
                            </button>
                        </h3>
                        <div class="hood-panel" id="hood-panel-{{ $no }}" role="region" aria-labelledby="hood-btn-{{ $no }}" data-hood-panel>
                            @if(!empty($item['image']))
                                <div class="stage stage--{{ $item['image_fit'] ?? 'wide' }}" style="--tint: {{ $item['tint'] ?? '#e9e3d4' }}">
                                    <span class="stage__count" aria-hidden="true">{{ $no }} / {{ str_pad((string) count($hood['items']), 2, '0', STR_PAD_LEFT) }}</span>
                                    <img src="{{ $item['image'] }}" alt="" loading="lazy" decoding="async">
                                </div>
                            @endif
                            <div class="hood-panel__body">
                                <p class="hood-panel__label">The worry</p>
                                <p class="hood-panel__worry">{{ $item['worry'] }}</p>
                                <p class="hood-panel__result"><span aria-hidden="true">→</span> {{ $item['result'] }}</p>
                                <details class="hood-panel__built">
                                    <summary>How it's built</summary>
                                    <p>{{ $item['built'] }}</p>
                                </details>
                                @if(!empty($item['proof']))
                                    <a class="hood-panel__proof" href="{{ $proofLink($item['proof']) }}">Live in {{ $item['proof'] }} <span aria-hidden="true">↓</span></a>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
    @endif

    @php
        $featured = collect($cases['items'])->firstWhere('featured', true) ?? $cases['items'][0];
        $others = collect($cases['items'])->reject(fn ($c) => $c === $featured)->values();
        $tints = ['blizanac' => '#f1dfb4', 'everglow' => '#efd3d0', 'testimo' => '#cfd8d0'];
    @endphp
    <section class="section cases" id="cases" aria-labelledby="cases-title">
        <div class="wrap">
            <header class="sec-head">
                <p class="eyebrow">{{ $cases['eyebrow'] }}</p>
                <h2 class="disp sec-head__title" id="cases-title" data-reveal>{{ $cases['title'] }}<sup class="sec-head__count">({{ str_pad((string) count($cases['items']), 2, '0', STR_PAD_LEFT) }})</sup></h2>
            </header>
        </div>

        <article class="feat" id="case-{{ $featured['slug'] }}" aria-labelledby="feat-title">
            <a class="feat__stage" href="{{ $featured['link'] ?? '#cases' }}" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true" data-feat data-cursor="View">
                <span class="feat__ghost">{{ $featured['title'] }}</span>
                <span class="feat__shot"><img src="{{ $featured['cover'] }}" alt="" width="1920" height="1320" loading="lazy" decoding="async"></span>
                <span class="feat__chips">
                    @foreach(array_slice($featured['stack'], 0, 4) as $k => $tech)
                        <span><b>{{ str_pad((string) ($k + 1), 2, '0', STR_PAD_LEFT) }}</b>{{ $tech }}</span>
                    @endforeach
                </span>
            </a>
            <div class="wrap feat__info">
                <div>
                    <p class="feat__meta"><span class="feat__badge">Featured</span><span>{{ $featured['year'] }}</span></p>
                    <h3 class="disp feat__title" id="feat-title">{{ $featured['title'] }}</h3>
                    <p class="feat__role">{{ $featured['role'] }}</p>
                </div>
                <div>
                    <p class="feat__summary">{{ $featured['summary'] }}</p>
                    @if(!empty($featured['metrics']))
                        <dl class="feat__metrics">
                            @foreach($featured['metrics'] as $metric)
                                <div><dt>{{ $metric['label'] }}</dt><dd class="disp" data-count>{{ $metric['value'] }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    <ul class="tags">
                        @foreach($featured['stack'] as $tech)
                            <li>{{ $tech }}</li>
                        @endforeach
                    </ul>
                    @if(!empty($featured['link']))
                        <a class="pill feat__cta" href="{{ $featured['link'] }}" target="_blank" rel="noopener">Visit {{ preg_replace('#^https?://(www\.)?([^/]+).*$#', '$2', $featured['link']) }} <span aria-hidden="true">↗</span></a>
                    @endif
                </div>
            </div>
        </article>

        <div class="wrap">
            <ol class="case-stack">
                @foreach($others as $n => $case)
                    <li class="case-card" id="case-{{ $case['slug'] }}" style="--i: {{ $n }}; --tint: {{ $tints[$case['slug']] ?? '#e4e6e1' }}">
                        <div class="case-card__info">
                            <p class="case-card__meta"><span>{{ str_pad((string) ($n + 2), 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) count($cases['items']), 2, '0', STR_PAD_LEFT) }}</span><span>{{ $case['year'] }}</span><span>{{ $case['role'] }}</span></p>
                            <h3 class="disp case-card__title">{{ $case['title'] }}</h3>
                            <p class="case-card__summary">{{ $case['summary'] }}</p>
                            @if(!empty($case['metrics']))
                                <dl class="case-card__metrics">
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
                            @if(!empty($case['link']))
                                <a class="case-card__link" href="{{ $case['link'] }}" target="_blank" rel="noopener">Visit the site <span aria-hidden="true">↗</span></a>
                            @endif
                        </div>
                        @if(!empty($case['cover']))
                            <a class="stage stage--wide case-card__stage" href="{{ $case['link'] ?? '#cases' }}" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true" data-cursor="View">
                                <img src="{{ $case['cover'] }}" alt="" width="1920" height="1320" loading="lazy" decoding="async">
                            </a>
                        @else
                            <div class="stage case-card__stage stage--type" aria-hidden="true">
                                <span class="disp stage--type__name">{{ $case['tagline'] ?? $case['title'] }}</span>
                                @if(!empty($case['parts']))
                                    <span class="stage--type__parts">
                                        @foreach($case['parts'] as $part)
                                            <span>{{ $part }}</span>
                                        @endforeach
                                    </span>
                                @endif
                            </div>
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
        $tierKeys = array_keys($voucherTiers);
        $defaultTier = in_array('5m', $tierKeys, true) ? '5m' : ($tierKeys[0] ?? null);
        $short = fn ($n) => $n >= 1_000_000 ? rtrim(rtrim(number_format($n / 1_000_000, 1, ',', ''), '0'), ',').' juta' : number_format($n / 1000, 0, ',', '.').'K';
    @endphp
    <section class="section vx" id="vouchers" aria-labelledby="vouchers-title">
        <div class="wrap vx__grid">
            <header class="vx__head">
                <p class="eyebrow">Service vouchers</p>
                <h2 class="disp sec-head__title" id="vouchers-title" data-reveal>Vouchers</h2>
                <p class="vx__lead">Planning a project for later? Prepay now, pay less, and use it on any invoice within {{ config('vouchers.valid_months', 12) }} months.</p>
                <fieldset class="vx__pick">
                    <legend class="sr-only">Voucher value</legend>
                    @foreach($voucherTiers as $key => $tier)
                        <label class="vx__opt">
                            <input type="radio" name="vx-tier" value="{{ $key }}" @checked($key === $defaultTier) data-vx-tier>
                            <span class="vx__opt-value">{{ $rp($tier['value']) }}</span>
                            <span class="vx__opt-price">Pay {{ $rp($tier['price']) }}</span>
                        </label>
                    @endforeach
                </fieldset>
                <p class="vx__quote">Need a project now? <a href="{{ route('start') }}">Get a quote <span aria-hidden="true">→</span></a></p>
            </header>

            <div class="vx__ticket" data-vx-ticket>
                @foreach($voucherTiers as $key => $tier)
                    <article class="ticket" data-tier="{{ $key }}" aria-label="Voucher worth {{ $rp($tier['value']) }}">
                        <div class="ticket__main">
                            <p class="ticket__code"><span>SA · Service voucher</span><span>{{ strtoupper($key) }}-{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span></p>
                            <p class="ticket__label">Pay</p>
                            <p class="disp ticket__pay"><small>Rp</small><span data-vx-num="{{ $tier['price'] }}">{{ number_format($tier['price'], 0, ',', '.') }}</span></p>
                            <p class="ticket__get">Get {{ $rp($tier['value']) }} of work</p>
                            <dl class="ticket__facts">
                                <div><dt>Ready to use</dt><dd>{{ $tier['wait_days'] }} days after purchase</dd></div>
                                <div><dt>Valid for</dt><dd>{{ config('vouchers.valid_months', 12) }} months</dd></div>
                            </dl>
                            <a href="{{ route('vouchers', ['voucher' => $key]) }}" class="pill ticket__cta">Buy this voucher <span aria-hidden="true">→</span></a>
                        </div>
                        <div class="ticket__stub" aria-hidden="true">
                            <span class="ticket__stub-k">You save</span>
                            <span class="disp ticket__stub-v">{{ $short($tier['value'] - $tier['price']) }}</span>
                            <span class="ticket__stub-k">Rupiah</span>
                            <span class="ticket__barcode"></span>
                        </div>
                    </article>
                @endforeach
            </div>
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
