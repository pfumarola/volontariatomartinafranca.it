@props([
    'title' => null,
    'description' => null,
    'image' => null,
    'siteName' => config('portale.nome').' · '.config('portale.luogo'),
])
@php
    $fullTitle = $title ? $title.' · '.$siteName : $siteName;
    $description = $description ? \Illuminate\Support\Str::limit(strip_tags($description), 160) : 'Le associazioni di volontariato di Martina Franca, i loro eventi e come dare una mano.';
@endphp
<!DOCTYPE html>
<html lang="it" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#F5F2EC">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="it_IT">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $title ?? $siteName }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($image)
        <meta property="og:image" content="{{ $image }}">
    @endif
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
