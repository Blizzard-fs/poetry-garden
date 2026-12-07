<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#F5F0FA">
<title>@yield('title', $settings['brand'] ?? 'Stadslicht')</title>
<meta name="description" content="@yield('description', 'Lees de gedichten uit de fictieve voorbeeldbundel Stadslicht.')">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:locale" content="nl_NL">
<meta property="og:type" content="website">
<meta property="og:title" content="@yield('title', $settings['brand'] ?? 'Stadslicht')">
<meta property="og:description" content="@yield('description', 'Een voorbeeldbundel over de stad.')">
<meta property="og:url" content="{{ url()->current() }}">
<link rel="icon" href="{{ asset('art/icon.svg') }}" type="image/svg+xml">
@vite(['resources/css/style.css','resources/js/app.ts'])
</head>
<body>
<a class="skip" href="#inhoud">Ga naar inhoud</a>
<header class="mast"><div class="mast-inner"><a class="brand" href="{{ route('home') }}"><img src="{{ asset('art/icon.svg') }}" width="38" height="38" alt=""><span>{{ $settings['brand'] ?? 'Stadslicht' }}</span></a>
<nav aria-label="Hoofdnavigatie"><a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a><a href="{{ route('bundles') }}" @if(request()->routeIs('bundles','bundle','poem')) aria-current="location" @endif>Bundels</a><a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>Over de auteur</a></nav></div></header>
<main id="inhoud" tabindex="-1">@yield('content')</main>
<footer><div class="foot"><span class="foot-brand">{{ $settings['brand'] ?? 'Stadslicht' }}</span><div><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('contact') }}">Contact</a>@if(!empty($settings['instagram_url']))<a href="{{ $settings['instagram_url'] }}" rel="me noopener noreferrer">Instagram</a>@endif</div></div></footer>
</body></html>
