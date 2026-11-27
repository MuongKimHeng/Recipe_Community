@extends('layouts.app')

@section('title', 'Recipes')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">All recipes</h1>
        @auth
            <a href="{{ route('recipes.create') }}" class="btn btn-primary">+ New recipe</a>
        @endauth
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Invalid search filters:</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('recipes.index') }}" class="card shadow-sm mb-4" novalidate>
        <div class="card-body">
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <label for="q" class="form-label small mb-1">Keyword</label>
                    <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}"
                           placeholder="Title or description" class="form-control">
                </div>

                <div class="col-md-3">
                    <label for="category" class="form-label small mb-1">Category</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="ingredient" class="form-label small mb-1">Ingredient</label>
                    <input type="text" id="ingredient" name="ingredient" value="{{ $filters['ingredient'] ?? '' }}"
                           placeholder="e.g. tomato" class="form-control">
                </div>

                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">Search</button>
                    <a href="{{ route('recipes.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>

            <div>
                <span class="small me-2">Dietary tags (all selected):</span>
                @foreach ($tags as $tag)
                    <div class="form-check form-check-inline">
                        <input type="checkbox" class="form-check-input" id="filter-tag-{{ $tag->id }}" name="tags[]"
                               value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTags, true))>
                        <label class="form-check-label small" for="filter-tag-{{ $tag->id }}">{{ $tag->name }}</label>
                    </div>
                @endforeach
            </div>
        </div>
    </form>

    <p class="text-muted small">{{ $recipes->total() }} {{ $recipes->total() === 1 ? 'recipe' : 'recipes' }} found</p>

    @if ($recipes->isEmpty())
        <div class="alert alert-info">
            @if ($hasFilters)
                No recipes match your filters. <a href="{{ route('recipes.index') }}">Reset the filters</a>.
            @else
                No recipes yet.
            @endif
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