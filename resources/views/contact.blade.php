@extends('layouts.garden')
@section('title', 'Contact')
@section('content')
<section class="shell interior prose">
    <h1>Contact</h1>
    @if(!empty($settings['instagram_url']))
        <p><a href="{{ $settings['instagram_url'] }}" rel="noopener noreferrer">Contact met de redactie</a></p>
    @else
        <p>Voor deze editie is geen contactadres ingesteld.</p>
    @endif
</section>
@endsection
