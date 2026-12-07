@extends('admin.layout')
@section('title',$section['label'].' bewerken')
@section('content')
<a href="{{ route('garden.index') }}">Terug naar de redactie</a>
<h1>{{ $section['label'] }} {{ $item ? 'bewerken' : 'toevoegen' }}</h1>
@if($kind === 'gedichten' && $item?->published_at)
<p class="notice">{{ $hasRevision ? 'Je bewerkt de opgeslagen conceptversie.' : 'Je maakt een conceptversie van dit gepubliceerde gedicht.' }} Lezers zien de huidige versie totdat je de wijzigingen publiceert.</p>
@endif
<form class="editor" method="post" enctype="multipart/form-data" action="{{ $item ? route('garden.save',[$kind,$item->id]) : route('garden.create',$kind) }}">@csrf
<input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
<label>Titel<input name="title" maxlength="200" required value="{{ old('title',$item->title ?? '') }}"></label>
<label>Webadres<input name="slug" maxlength="190" value="{{ old('slug',$item->slug ?? '') }}"><small>Bij een leeg veld volgt het webadres uit de titel.</small></label>
@if(isset($section['parent']))
<label>{{ $section['parent'][2] }}<select required name="{{ $section['parent'][0] }}"><option value="">Maak een keuze</option>@foreach($parents as $key => $title)<option value="{{ $key }}" @selected(old($section['parent'][0],$item->{$section['parent'][0]} ?? '') == $key)>{{ $title }}</option>@endforeach</select></label>@endif
<label>Positie {{ $kind === 'gedichten' ? 'in de bundel' : '' }}<input type="number" name="position" min="1" max="1000000" required value="{{ old('position',$item->position ?? 1) }}"></label>
@foreach($section['fields'] as $field)<label>{{ ['foreword'=>'Voorwoord','afterword'=>'Nawoord','verse'=>'Inspiratiebron','body'=>'Gedichttekst'][$field] }}
@if($field === 'verse')<input required maxlength="255" name="verse" value="{{ old('verse',$item->verse ?? '') }}">@else<textarea name="{{ $field }}" rows="{{ $field === 'body' ? 16 : 5 }}" required>{{ old($field,$item->{$field} ?? '') }}</textarea>@endif</label>@endforeach
@if(isset($section['image']))<label>{{ $kind === 'bundels' ? 'Omslag' : 'Afbeelding' }} (optioneel)<input name="image" type="file" accept="image/png,image/jpeg,image/webp"><small>PNG, JPEG of WebP, maximaal 2 MB en 4096 × 4096 pixels.</small></label>@endif
@if($kind !== 'gedichten' && $item?->published_at)<p class="notice">Opslaan als concept trekt de huidige publicatie in. Je kunt het resultaat daarna bekijken en opnieuw publiceren.</p>@endif
<button>Als concept opslaan en bekijken</button></form>
@if($item && $kind === 'gedichten')<section><h2>Leesvolgorde</h2><form class="editor" method="post" action="{{ route('garden.reorder',$item->id) }}">@csrf<input type="hidden" name="revision" value="{{ $revision }}"><label>Verplaats naar plaats<input type="number" name="rank" min="1" max="1000000" value="{{ $liveItem->position ?? $item->position }}" required><small>Dit wijzigt de volgorde in de huidige bundel direct. De andere gedichten schuiven mee.</small></label><button class="secondary">Leesvolgorde opslaan</button></form></section>@endif
@if($item)<section><a href="{{ route('garden.preview',[$kind,$item->id]) }}">{{ $kind === 'gedichten' && $item->published_at && $hasRevision ? 'Concept vergelijken met de gepubliceerde versie' : 'Opgeslagen versie bekijken' }}</a>
@if($item->published_at)<form method="post" action="{{ route('garden.withdraw',[$kind,$item->id]) }}">@csrf<input type="hidden" name="revision" value="{{ $revision }}">@if($kind === 'gedichten' && $hasRevision)<p>Bij intrekken verdwijnt het gedicht van de website. Je concept blijft bewerkbaar.</p>@endif<button class="secondary">Publicatie intrekken</button></form>
@else<details><summary>Concept verwijderen</summary><form method="post" action="{{ route('garden.remove',[$kind,$item->id]) }}">@csrf<input type="hidden" name="revision" value="{{ $revision }}"><label class="check"><input type="checkbox" name="confirm_delete" value="1" required>Ik wil dit concept definitief verwijderen.</label><button class="secondary">Verwijderen</button></form></details>@endif</section>@endif
@endsection
