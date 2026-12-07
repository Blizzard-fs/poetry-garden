@extends('admin.layout')
@section('title','Redactie')
@section('content')
<h1>De redactie</h1><nav class="anchors" aria-label="Onderdelen">@foreach($sections as $kind => $items)<a href="#{{ $kind }}">{{ ucfirst($kind) }}</a>@endforeach<a href="#instellingen">Instellingen</a></nav>
@foreach($sections as $kind => $items)
<section id="{{ $kind }}"><div class="sectionhead"><h2>{{ ucfirst($kind) }}</h2><a class="button secondary" href="{{ route('garden.new',$kind) }}">{{ ['bundels'=>'Bundel','hoofdstukken'=>'Hoofdstuk','gedichten'=>'Gedicht'][$kind] }} toevoegen</a></div>
<ul class="records">
@forelse($items as $item)
    <li>
        <span class="number">{{ $item->position }}</span>
        <a href="{{ route('garden.edit',[$kind,$item->id]) }}">{{ $item->title }}</a>
        <span class="state">
            @if($kind === 'gedichten' && $item->published_at && $item->has_revision)
                Gepubliceerd · conceptversie
            @else
                {{ $item->published_at ? 'Gepubliceerd' : 'Concept' }}
            @endif
        </span>
    </li>
@empty
    <li>Nog geen items.</li>
@endforelse
</ul></section>@endforeach
<section id="instellingen"><h2>Site-instellingen</h2><form class="editor" method="post" action="{{ route('garden.settings') }}">@csrf
<label>Merknaam<input name="brand" required maxlength="70" value="{{ old('brand',$settings['brand'] ?? '') }}"></label>
<label>Introductie op de homepage<textarea rows="3" name="home_intro" maxlength="600" required>{{ old('home_intro',$settings['home_intro'] ?? '') }}</textarea></label>
<label>Instagram-link (optioneel)<input type="url" name="instagram_url" value="{{ old('instagram_url',$settings['instagram_url'] ?? '') }}"></label><button>Instellingen opslaan</button></form></section>
@endsection
