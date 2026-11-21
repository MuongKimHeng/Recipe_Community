@extends('layouts.app')

@section('title', 'Recipes')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">All recipes</h1>
        @auth
            <a href="{{ route('recipes.create') }}" class="btn btn-primary">+ New recipe</a>
        @endauth
    </div>

    @if ($recipes->isEmpty())
        <div class="alert alert-info">No recipes yet.</div>
    @else
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            @foreach ($recipes as $recipe)
                <div class="col">
                    @include('partials.recipe-card', ['recipe' => $recipe])
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $recipes->links() }}
        </div>
    @endif
@endsection