@extends('layouts.app')

@section('title', 'Forbidden')

@section('content')
    <div class="text-center py-5">
        <h1 class="display-4">403</h1>
        <p class="lead">You are not allowed to do that.</p>
        <a href="{{ route('recipes.index') }}" class="btn btn-primary">Back to recipes</a>
    </div>
@endsection