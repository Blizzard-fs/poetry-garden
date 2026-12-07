@extends('admin.layout')
@section('title','Inloggen')
@section('content')
<div class="narrow"><h1>Inloggen</h1><form action="{{ route('garden.authenticate') }}" method="post">@csrf<label>E-mailadres<input autofocus required name="email" type="email" autocomplete="username" value="{{ old('email') }}"></label><label>Wachtwoord<input required name="password" type="password" autocomplete="current-password"></label><button>Inloggen</button></form></div>
@endsection
