@extends('layouts.app')

@section('title', 'Page expired')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-4">419</h1>
        <p class="lead">Your session expired or the security token was missing. Please go back, reload the page and try again.</p>
        <a href="{{ route('recipes.index') }}" class="btn btn-primary">Back to recipes</a>
    </div>
@endsection