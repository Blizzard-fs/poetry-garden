@extends('layouts.garden')
@section('content')
@if($bundle)
<section class="hero">
<div class="hero-copy">

<h1>{{ $bundle->title }}</h1>
<p class="intro">{{ $settings['home_intro'] ?? 'Een bundel over de stad.' }}</p>
<div class="actions"><a class="button" href="{{ route('bundle',$bundle->slug) }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6C8.6 3.5 5.4 3.8 2.5 4.5v14c3-.8 6.5-.4 9.5 1.5 3-1.9 6.5-2.3 9.5-1.5v-14C18.6 3.8 15.4 3.5 12 6Zm0 0v14"/></svg>Open de bundel</a><a class="text-link" href="{{ route('about') }}">Over de auteur</a></div>
</div>
<figure class="exhibit"><div class="tabletop"><div class="decal"></div><div class="book-space" aria-hidden="true">
<div class="book"><div class="jacket"><img src="{{ $bundle->cover_path ? route('media.show',['file'=>$bundle->cover_path]) : asset('art/cover.svg') }}" alt=""></div></div>
@if(!$bundle->cover_path)<div id="book-island" data-cover="{{ asset('art/cover.svg') }}"></div>@endif
</div></div><figcaption><span>{{ $bundle->title }}</span><span>{{ $bundle->chapters->sum(fn($chapter) => $chapter->poems->count()) }} gedichten · {{ $bundle->chapters->count() }} hoofdstukken</span></figcaption></figure>
</section>
@endif
<section class="selection shell"><div class="section-heading"><h2>Uit de bundel</h2><a class="text-link" href="{{ $bundle ? route('bundle',$bundle->slug) : route('bundles') }}">Alle gedichten</a></div>
<ol class="poem-index">
@forelse($poems as $poem)
    <li><a href="{{ route('poem', $poem->slug) }}">
        <span class="index-chapter">{{ $poem->chapter->title }}</span>
        <div><h3>{{ $poem->title }}</h3><p>{{ explode("\n\n", $poem->body)[0] }}</p></div>
    </a></li>
@empty
    <li>Er zijn nog geen gedichten gepubliceerd.</li>
@endforelse
</ol></section>
@endsection
