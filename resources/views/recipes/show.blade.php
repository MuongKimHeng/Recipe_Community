@extends('layouts.app')

@section('title', $recipe->title)

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
                <span class="badge text-bg-secondary mb-2">{{ $recipe->category->name }}</span>
                <h1 class="h2">{{ $recipe->title }}</h1>
                <p class="text-muted mb-1">
                    by {{ $recipe->user->name }} &middot; {{ $recipe->servings }} servings &middot;
                    {{ $recipe->created_at->diffForHumans() }}
                </p>
            </div>

            {{-- Buttons are only a convenience; the server enforces the same rule on the routes. --}}
            <div class="d-flex gap-2">
                @can('update', $recipe)
                    <a href="{{ route('recipes.edit', $recipe) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                @endcan
                @can('delete', $recipe)
                    <form method="POST" action="{{ route('recipes.destroy', $recipe) }}"
                          onsubmit="return confirm('Delete this recipe permanently?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                    </form>
                @endcan
            </div>
        </div>

        <div class="mb-3">
            @foreach ($recipe->tags as $tag)
                <span class="badge rounded-pill text-bg-success">{{ $tag->name }}</span>
            @endforeach
        </div>

        <div class="mb-3">
            @if ($recipe->ratings_count > 0)
                <span class="star">&#9733;</span>
                <strong>{{ number_format((float) $recipe->ratings_avg_score, 1) }}</strong> / 5
                <span class="text-muted">({{ $recipe->ratings_count }} {{ $recipe->ratings_count === 1 ? 'rating' : 'ratings' }})</span>
            @else
                <span class="text-muted">No ratings yet</span>
            @endif
        </div>

        @if ($recipe->images->isNotEmpty())
            <div class="row g-2 mb-4">
                @foreach ($recipe->images as $image)
                    <div class="col-6 col-md-4">
                        <img src="{{ $image->url() }}" class="img-fluid rounded" alt="{{ $recipe->title }}">
                    </div>
                @endforeach
            </div>
        @endif

        <p style="white-space: pre-line">{{ $recipe->description }}</p>

        <h2 class="h4 mt-4">Preparation</h2>
        <ol class="list-group list-group-numbered mb-4">
            @foreach ($recipe->steps as $step)
                <li class="list-group-item" style="white-space: pre-line">{{ $step->body }}</li>
            @endforeach
        </ol>

        <h2 class="h4">Comments ({{ $recipe->comments->count() }})</h2>
        @forelse ($recipe->comments as $comment)
            <div class="card mb-2">
                <div class="card-body py-2">
                    <strong>{{ $comment->user->name }}</strong>
                    <small class="text-muted">{{ $comment->created_at->diffForHumans() }}</small>
                    <p class="mb-0" style="white-space: pre-line">{{ $comment->body }}</p>
                </div>
            </div>
        @empty
            <p class="text-muted">No comments yet.</p>
        @endforelse
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header">Ingredients</div>
            <ul class="list-group list-group-flush">
                @foreach ($recipe->ingredients as $ingredient)
                    <li class="list-group-item">
                        <strong>{{ $ingredient->quantity }}{{ $ingredient->unit ? ' '.$ingredient->unit : '' }}</strong>
                        {{ $ingredient->name }}
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection