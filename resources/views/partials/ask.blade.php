@php
    $inline = $inline ?? false;
    $askConfig = [
        'endpoint' => route('consult.store'),
        'start' => route('start'),
        'service' => $service ?? null,
        'profile' => [
            'name' => $data['profile']['name'],
            'email' => $data['profile']['email'],
            'whatsapp' => $data['profile']['whatsapp'],
        ],
        'services' => collect($data['services']['items'])->map(fn ($s) => ['name' => $s['name'], 'slug' => $s['slug'], 'price' => (int) $s['price'], 'summary' => $s['summary']])->values(),
        'cases' => collect($data['cases']['items'])->map(fn ($c) => ['title' => $c['title'], 'role' => $c['role'], 'summary' => $c['summary']])->values(),
        'steps' => collect($data['process']['steps'])->map(fn ($st) => ['title' => $st['title'], 'text' => $st['text']])->values(),
    ];
@endphp
@unless($inline)
    <button type="button" class="ask-fab" data-ask-open aria-controls="ask" aria-expanded="false">
        <span class="ask-fab__icon" aria-hidden="true"><span class="brand__mark"></span><span class="ask__dot"></span></span>
        <span class="ask-fab__label">Ask me anything</span>
    </button>
@endunless
<section class="ask{{ $inline ? ' ask--inline is-open' : '' }}" id="ask" @unless($inline) role="dialog" hidden @endunless aria-labelledby="ask-title" data-ask @if($inline) data-ask-inline @endif data-config='@json($askConfig)'>
    <header class="ask__head">
        <span class="ask__avatar" aria-hidden="true"><span class="brand__mark"></span><span class="ask__dot"></span></span>
        <div class="ask__who">
            <p class="ask__title" id="ask-title">Stevent's assistant</p>
            <p class="ask__status">Usually replies in seconds</p>
        </div>
        <button type="button" class="ask__icon" data-ask-restart aria-label="Start over">↺</button>
        @unless($inline)
            <button type="button" class="ask__icon" data-ask-close aria-label="Close">✕</button>
        @endunless
    </header>
    <div class="ask__progress" data-ask-progress hidden><div class="ask__progress-bar"><span></span></div><small></small></div>
    <div class="ask__log" data-ask-log aria-live="polite"></div>
    <div class="ask__input" data-ask-input></div>
</section>
