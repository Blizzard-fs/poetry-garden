@extends('layouts.garden')
@section('title',$bundle->title.' · Bundel')
@section('content')
<article class="shell interior"><a class="text-link" href="{{ route('bundles') }}">Alle bundels</a><div class="collection-head"><div><div class="eyebrow"><i></i> Poëziebundel</div><h1>{{ $bundle->title }}</h1><p class="kicker">{{ $bundle->chapters->count() }} hoofdstukken · {{ $bundle->chapters->sum(fn($c) => $c->poems->count()) }} gedichten</p></div><img class="thumb-cover" src="{{ $bundle->cover_path ? route('media.show',['file'=>$bundle->cover_path]) : asset('art/cover.svg') }}" alt="Boekomslag"></div>
@if($bundle->foreword)<section class="prose"><h2>Voorwoord</h2><p class="preserve">{{ $bundle->foreword }}</p></section>@endif
<section class="toc"><h2>Inhoud</h2>@foreach($bundle->chapters as $chapter)<section class="chapter"><h3>{{ $chapter->title }}</h3><ol>@foreach($chapter->poems as $poem)<li><a href="{{ route('poem',$poem->slug) }}"><span>{{ $poem->title }}</span><small>{{ $poem->verse }}</small></a></li>@endforeach</ol></section>@endforeach</section>
@if($bundle->afterword)<section class="prose"><h2>Nawoord</h2><p class="preserve">{{ $bundle->afterword }}</p></section>@endif</article>
@endsection
