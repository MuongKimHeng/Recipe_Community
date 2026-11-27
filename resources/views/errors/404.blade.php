@extends('layouts.app')

@section('title', 'Not found')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-4">404</h1>
        <p class="lead">We could not find that page.</p>
        <a href="{{ route('recipes.index') }}" class="btn btn-primary">Back to recipes</a>
    </div>
@endsection