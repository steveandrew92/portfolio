@extends('layouts.site', ['title' => $doc['meta_title'], 'description' => $doc['lead']])

@section('content')
<div class="wrap doc">
    <header class="doc__head">
        <p class="eyebrow">Legal</p>
        <h1 class="disp doc__title">{{ $doc['title'] }}</h1>
        <p class="doc__lead">{{ $doc['lead'] }}</p>
        <p class="doc__updated">Last updated {{ $updated }}</p>
    </header>
    <nav class="doc__toc" aria-label="On this page">
        <p class="eyebrow">Contents</p>
        <ol>
            @foreach($doc['sections'] as $i => $section)
                <li><a href="#s{{ $i + 1 }}">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }} {{ $section['heading'] }}</a></li>
            @endforeach
            <li><a href="#business">{{ str_pad((string) (count($doc['sections']) + 1), 2, '0', STR_PAD_LEFT) }} Business details</a></li>
        </ol>
    </nav>
    <article class="doc__body">

        @foreach($doc['sections'] as $i => $section)
            <section class="doc__sec" id="s{{ $i + 1 }}">
                <h2><span>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>{{ $section['heading'] }}</h2>
                @foreach($section['paras'] ?? [] as $para)
                    <p>{{ $para }}</p>
                @endforeach
                @if(!empty($section['list']))
                    <ul>
                        @foreach($section['list'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach

        <section class="doc__sec" id="business">
            <h2><span>{{ str_pad((string) (count($doc['sections']) + 1), 2, '0', STR_PAD_LEFT) }}</span>Business details</h2>
            <p>
                {{ $data['business']['legal_name'] }}, {{ $data['business']['entity'] }}<br>
                NIB {{ $data['business']['nib'] }} · KBLI {{ $data['business']['kbli'] }}<br>
                {{ $data['business']['address'] }}<br>
                <a href="mailto:{{ $data['profile']['email'] }}">{{ $data['profile']['email'] }}</a> · <a href="tel:+{{ $data['profile']['phone'] }}">{{ $data['profile']['phone_display'] }}</a>
            </p>
        </section>
    </article>
</div>
@endsection
