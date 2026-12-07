@extends('layouts.garden')
@section('title', 'Over de auteur')
@section('content')
<article class="shell interior prose">
    <h1>Over de auteur</h1>
    <p>De redactie van deze demonstratiesite is fictief. De voorbeeldbundel volgt een stad van de eerste tram tot de laatste lantaarn.</p>
    <a class="text-link" href="{{ route('bundles') }}">Lees de bundels</a>
</article>
@endsection
