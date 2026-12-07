@extends('layouts.garden')
@section('title','Pagina niet gevonden')
@section('content')
<section class="shell interior prose"><div class="eyebrow"><i></i> 404</div><h1>Pagina niet gevonden</h1><p>Deze pagina is niet beschikbaar. In de bundels vind je alle gepubliceerde gedichten.</p><a class="button" href="{{ route('bundles') }}">Naar de bundels</a></section>
@endsection
