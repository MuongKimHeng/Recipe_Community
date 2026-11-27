@extends('layouts.app')

@section('title', 'My favorites')

@section('content')
    <h1 class="h3 mb-4">My favorites</h1>

    @if ($recipes->isEmpty())
        <div class="alert alert-info">
            You have no favorite recipes yet. Open a recipe and press the heart button.
            <a href="{{ route('recipes.index') }}">Browse recipes</a>.
        </div>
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