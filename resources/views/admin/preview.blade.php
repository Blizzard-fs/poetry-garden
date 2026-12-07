@extends('admin.layout')
@section('title','Publicatievoorbeeld')
@section('content')
@php($comparing = $kind === 'gedichten' && $liveItem?->published_at)
<a href="{{ route('garden.edit',[$kind,$item->id]) }}">Terug naar bewerken</a><p class="eyebrow">Publicatievoorbeeld · {{ $section['label'] }}</p>
<article class="reading"><h1>{{ $item->title }}</h1>
@if(isset($section['image']) && $item->{$section['image']})<img class="preview-image" src="{{ route('media.show', $item->{$section['image']}) }}" alt="">@endif
@if($kind === 'bundels')<h2>Voorwoord</h2><p class="lines">{{ $item->foreword }}</p>@endif
@if($kind === 'gedichten')<p>Inspiratie · {{ $item->verse }}</p><div class="poem lines">{{ $item->body }}</div>@else<h2>Inhoud</h2><ol>@foreach($children as $title)<li>{{ $title }}</li>@endforeach</ol>@endif
@if($kind === 'bundels')<h2>Nawoord</h2><p class="lines">{{ $item->afterword }}</p>@endif</article>
@if($comparing)
    @include('admin.poem-comparison')
@endif
@if(! $item->published_at || $comparing)
    <section>
        <h2>{{ $comparing ? 'Conceptversie publiceren' : 'Publiceren' }}</h2>
        <form class="editor" method="post" action="{{ route('garden.publish',[$kind,$item->id]) }}">
            @csrf
            <input type="hidden" name="revision" value="{{ $revision }}">
            @if($comparing)
                <p>Bij publicatie vervangt dit concept de huidige versie van het gedicht.</p>
            @else
                <p>Na publicatie kunnen bezoekers en zoekmachines deze tekst en afbeelding zien zodra de hele bundel en het hoofdstuk zijn gepubliceerd. Controleer ook namen en persoonlijke details.</p>
            @endif
            <label class="check"><input required type="checkbox" name="confirm" value="1">Ik heb het voorbeeld gecontroleerd en wil dit publiceren.</label>
            <button>{{ $comparing ? 'Wijzigingen publiceren' : 'Publiceren' }}</button>
        </form>
    </section>
@endif
@endsection
