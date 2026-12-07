@extends('layouts.garden')
@section('title',$poem->title.' · '.($settings['brand'] ?? 'Stadslicht'))
@section('content')
<article class="reader" id="reader"><div class="reader-head"><a class="text-link" href="{{ route('bundle',$poem->chapter->bundle->slug) }}">{{ $poem->chapter->bundle->title }}</a><div class="reader-tools" hidden><button type="button" id="smaller" aria-label="Tekst verkleinen">A−</button><button type="button" id="larger" aria-label="Tekst vergroten">A+</button><button type="button" id="theme">Leesmodus</button></div></div>
<div class="eyebrow"><i></i>{{ $poem->chapter->title }}</div><h1>{{ $poem->title }}</h1><p class="reference">Inspiratie · {{ $poem->verse }}</p>
@if($poem->image_path)<img class="poem-image" src="{{ route('media.show',['file'=>$poem->image_path]) }}" alt="">@endif
<div class="poem-text" id="poem-text">{{ $poem->body }}</div><div class="reader-tools" hidden><button id="copy" type="button">Gedicht kopiëren</button><span id="copy-status" role="status"></span></div>
<nav class="page-turn" aria-label="Bladeren door de bundel">@if($previous)<a rel="prev" href="{{ route('poem',$previous->slug) }}"><small>Vorig gedicht</small>{{ $previous->title }}</a>@endif @if($next)<a rel="next" href="{{ route('poem',$next->slug) }}"><small>Volgend gedicht</small>{{ $next->title }}</a>@endif</nav></article>
@endsection
