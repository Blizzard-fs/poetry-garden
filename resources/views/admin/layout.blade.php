<!doctype html>
<html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>@yield('title') · Poetry Garden</title><link rel="stylesheet" href="{{ asset('admin.css') }}"></head>
<body><a class="skip" href="#inhoud">Naar inhoud</a><header><nav aria-label="Werkruimte"><a class="wordmark" href="{{ route('garden.index') }}">Poetry Garden</a><span>Redactie</span><a href="/">Website bekijken</a>@auth<form method="post" action="{{ route('garden.logout') }}">@csrf<button class="textbutton">Uitloggen</button></form>@endauth</nav></header>
<main id="inhoud">@if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div class="notice" role="alert"><strong>Controleer de invoer</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
@yield('content')</main></body></html>
