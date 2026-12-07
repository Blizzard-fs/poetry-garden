@extends('layouts.garden')
@section('title','Bundels · '.($settings['brand'] ?? 'Stadslicht'))
@section('content')
<section class="shell interior"><div class="eyebrow"><i></i> De bibliotheek</div><h1>Bundels</h1>
@forelse($bundles as $bundle)<a class="bundle-item" href="{{ route('bundle',$bundle->slug) }}"><div class="mini-stage"><img src="{{ $bundle->cover_path ? route('media.show',['file'=>$bundle->cover_path]) : asset('art/cover.svg') }}" alt=""></div><div><div class="kicker">{{ $bundle->chapters->count() }} hoofdstukken · {{ $bundle->chapters->sum(fn($c) => $c->poems->count()) }} gedichten</div><h2>{{ $bundle->title }}</h2><p>{{ Illuminate\Support\Str::limit($bundle->foreword,180) }}</p><span class="text-link">Open de bundel</span></div></a>@empty<p>Er zijn nog geen bundels gepubliceerd.</p>@endforelse</section>
@endsection
