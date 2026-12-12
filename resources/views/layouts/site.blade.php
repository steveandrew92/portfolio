@php
    $profile = $data['profile'];
    $business = $data['business'];
    $pageTitle = isset($title) ? $title.' · '.$profile['name'] : $profile['name'].' · '.$profile['tagline'];
    $pageDescription = $description ?? $profile['tagline'].' Projects start from Rp 1.000.000.';
@endphp
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    @if(!empty($noindex))<meta name="robots" content="noindex, nofollow">@endif
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon.png') }}">
    <link rel="preload" href="{{ asset('fonts/Humane-Bold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/ppneuemontreal-book.woff2') }}" as="font" type="font/woff2" crossorigin>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ request()->routeIs('home') ? 'is-home' : '' }}">
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header" data-site-header>
        <div class="site-header__bar">
            <a href="{{ route('home') }}" class="brand" aria-label="{{ $profile['name'] }}, home">
                <span class="brand__mark" aria-hidden="true">SA</span>
                <span class="brand__name">{{ $profile['name'] }}</span>
            </a>
            <nav class="site-nav" id="site-nav" aria-label="Main">
                <a href="{{ route('home') }}#services">Services</a>
                <a href="{{ route('home') }}#cases">Work</a>
                <a href="{{ route('home') }}#process">Process</a>
                <a href="{{ route('vouchers') }}">Vouchers</a>
                <a href="{{ route('home') }}#contact">Contact</a>
            </nav>
            <a href="{{ route('start') }}" class="nav-cta">Start a project <span aria-hidden="true">↗</span></a>
            <button type="button" class="nav-toggle" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="Menu"><span></span><span></span></button>
        </div>
    </header>

    <main id="main">
        @yield('content')
    </main>

    <footer class="site-footer on-navy" id="contact">
        <div class="wrap">
            <dl class="facts">
                <div>
                    <dt>Business</dt>
                    @php
                        $entityParts = array_map(
                            fn ($part) => ucfirst(trim($part)),
                            explode(',', preg_replace('/\s*\(.*?\)/', '', $business['entity'])),
                        );
                        [$kbliCode, $kbliLabel] = array_pad(array_map('trim', explode('·', $business['kbli'], 2)), 2, '');
                    @endphp
                    <dd class="biz">
                        <span class="biz__name">{{ $business['legal_name'] }}</span>
                        <span class="biz__meta">{{ implode(' · ', $entityParts) }}</span>
                        <dl class="biz__ids">
                            <div><dt>NIB</dt><dd>{{ $business['nib'] }}</dd></div>
                            <div><dt>KBLI</dt><dd>{{ $kbliCode }}@if($kbliLabel)<small>{{ $kbliLabel }}</small>@endif</dd></div>
                        </dl>
                    </dd>
                </div>
                <div>
                    <dt>Contact</dt>
                    <dd>
                        <a href="mailto:{{ $profile['email'] }}">{{ $profile['email'] }}</a><br>
                        <a href="tel:+{{ $profile['phone'] }}">{{ $profile['phone_display'] }}</a><br>
                        <a href="{{ $profile['whatsapp'] }}" target="_blank" rel="noopener">WhatsApp</a>
                    </dd>
                </div>
                <div>
                    <dt>Address</dt>
                    <dd>{{ $business['address'] }}</dd>
                </div>
                <div>
                    <dt>Policies</dt>
                    <dd>
                        <a href="{{ route('terms') }}">Terms of service</a><br>
                        <a href="{{ route('privacy') }}">Privacy policy</a><br>
                        <a href="{{ route('refund') }}">Refund policy</a>
                    </dd>
                </div>
            </dl>
            <span class="disp site-footer__mark" aria-hidden="true">{{ $profile['name'] }}</span>
            <div class="site-footer__base">
                <span>© {{ date('Y') }} {{ $business['legal_name'] }}. Prices in Indonesian Rupiah (IDR).</span>
                <nav aria-label="Social">
                    @foreach(($profile['social'] ?? []) as $network => $url)
                        <a href="{{ $url }}" target="_blank" rel="noopener">{{ $network === 'github' ? 'GitHub' : ($network === 'linkedin' ? 'LinkedIn' : ucfirst($network)) }}</a>
                    @endforeach
                </nav>
            </div>
        </div>
    </footer>
</body>
</html>
