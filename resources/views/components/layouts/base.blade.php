@props([
    'title' => null,
    'fullTitle' => null,
    'description' => null,
    'keywords' => null,
    'image' => null,
    'imageAlt' => null,
    'noindex' => false,
    'type' => 'website',
    'published' => null,
    'modified' => null,
    'source' => null,
    'schema' => [],
    'breadcrumbs' => [],
])
@php
    // Meta tag e dati strutturati: vedi App\Support\Seo.
    $seo = new \App\Support\Seo(compact('title', 'fullTitle', 'description', 'keywords', 'image', 'imageAlt', 'noindex', 'type', 'published', 'modified', 'source', 'schema', 'breadcrumbs'));
@endphp
<!DOCTYPE html>
<html lang="it" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo->title }}</title>
    <meta name="description" content="{{ $seo->description }}">
    @if ($seo->keywords)
        <meta name="keywords" content="{{ $seo->keywords }}">
    @endif
    <meta name="robots" content="{{ $seo->robots }}">
    <link rel="canonical" href="{{ $seo->canonical }}">
    <link rel="alternate" hreflang="it" href="{{ $seo->canonical }}">
    <link rel="alternate" hreflang="x-default" href="{{ $seo->canonical }}">
    <link rel="sitemap" type="application/xml" href="{{ route('sitemap') }}">
    <meta name="theme-color" content="#FFFFFF">
    @if ($google = testo('seo.google'))
        <meta name="google-site-verification" content="{{ $google }}">
    @endif
    @if ($bing = testo('seo.bing'))
        <meta name="msvalidate.01" content="{{ $bing }}">
    @endif
    <meta property="og:type" content="{{ $seo->type() }}">
    <meta property="og:locale" content="it_IT">
    <meta property="og:site_name" content="{{ $seo->siteName }}">
    <meta property="og:title" content="{{ $seo->title }}">
    <meta property="og:description" content="{{ $seo->description }}">
    <meta property="og:url" content="{{ $seo->canonical }}">
    @if ($seo->image)
        <meta property="og:image" content="{{ $seo->image }}">
        <meta property="og:image:alt" content="{{ $seo->imageAlt }}">
    @endif
    @if ($published)
        <meta property="article:published_time" content="{{ $published->toIso8601String() }}">
    @endif
    @if ($modified)
        <meta property="article:modified_time" content="{{ $modified->toIso8601String() }}">
    @endif
    <meta name="twitter:card" content="{{ $seo->twitterCard() }}">
    <meta name="twitter:title" content="{{ $seo->title }}">
    <meta name="twitter:description" content="{{ $seo->description }}">
    @if ($seo->image)
        <meta name="twitter:image" content="{{ $seo->image }}">
        <meta name="twitter:image:alt" content="{{ $seo->imageAlt }}">
    @endif
    @if ($twitter = testo('seo.twitter'))
        <meta name="twitter:site" content="{{ '@'.ltrim($twitter, '@') }}">
    @endif
    {{ $seo->jsonLd() }}
    <script>document.documentElement.classList.replace('no-js', 'js')</script>
    {{-- Il titolo dell'apertura aspetta app.js invece di lampeggiare; dopo 900 ms si mostra comunque. --}}
    <script>if (!matchMedia('(prefers-reduced-motion: reduce)').matches) { document.documentElement.classList.add('entrata'); setTimeout(() => document.documentElement.classList.add('entrata-scaduta'), 900) }</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#contenuto" class="sr-only z-50 rounded-controllo bg-inchiostro px-5 py-3 font-medium text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3">Vai al contenuto</a>

    {{ $slot }}
</body>
</html>
