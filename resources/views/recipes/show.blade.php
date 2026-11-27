@extends('layouts.app')

@section('title', $recipe->title)

@section('content')
@php
    $average = $recipe->ratings_count > 0 ? number_format((float) $recipe->ratings_avg_score, 1) : null;
@endphp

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

        {{-- Rating + favorite (updated by public/js/recipe-ajax.js without reloading) --}}
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div id="rating-widget"
                         data-url="{{ route('ratings.store', $recipe) }}"
                         data-user-score="{{ $userScore ?? 0 }}">
                        <div id="rating-summary" class="mb-1">
                            @if ($average !== null)
                                <span class="star">&#9733;</span> {{ $average }} / 5
                                ({{ $recipe->ratings_count }} {{ $recipe->ratings_count === 1 ? 'rating' : 'ratings' }})
                            @else
                                No ratings yet
                            @endif
                        </div>

                        <div role="group" aria-label="Rate this recipe">
                            @for ($i = 1; $i <= 5; $i++)
                                <button type="button" class="star-btn" data-score="{{ $i }}"
                                        aria-label="Rate {{ $i }} out of 5">&#9733;</button>
                            @endfor
                        </div>

                        <div id="user-rating-text" class="small text-muted">
                            @auth
                                @if ($userScore)
                                    Your rating: {{ $userScore }} / 5
                                @else
                                    Click a star to rate this recipe.
                                @endif
                            @else
                                <a href="{{ route('login') }}">Log in</a> to rate this recipe.
                            @endauth
                        </div>
                    </div>

                    <div>
                        <button type="button" id="favorite-btn"
                                data-url="{{ route('favorites.toggle', $recipe) }}"
                                data-favorited="{{ $isFavorite ? '1' : '0' }}"
                                aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
                                class="btn {{ $isFavorite ? 'btn-danger' : 'btn-outline-danger' }}">
                            <span id="favorite-icon">{{ $isFavorite ? "\u{2665}" : "\u{2661}" }}</span>
                            Favorite
                            <span id="favorite-count" class="badge text-bg-light">{{ $recipe->favorited_by_count }}</span>
                        </button>
                    </div>
                </div>

                <div id="ajax-feedback" class="alert d-none mt-3 mb-0" role="status"></div>
            </div>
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

        <h2 class="h4" id="comments">Comments ({{ $recipe->comments->count() }})</h2>

        @auth
            <form method="POST" action="{{ route('comments.store', $recipe) }}" class="mb-3" novalidate>
                @csrf
                <textarea name="body" rows="3" placeholder="Write a comment..." aria-label="Comment"
                          @if ($errors->has('body')) autofocus @endif
                          class="form-control @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button type="submit" class="btn btn-primary btn-sm mt-2">Post comment</button>
            </form>
        @else
            <p class="text-muted"><a href="{{ route('login') }}">Log in</a> to leave a comment.</p>
        @endauth

        @forelse ($recipe->comments as $comment)
            <div class="card mb-2">
                <div class="card-body py-2">
                    <strong>{{ $comment->user->name }}</strong>
                    <small class="text-muted">{{ $comment->created_at->diffForHumans() }}</small>
                    <p class="mb-1" style="white-space: pre-line">{{ $comment->body }}</p>

                    @canany(['update', 'delete'], $comment)
                        <div class="d-flex gap-2">
                            @can('update', $comment)
                                <a href="{{ route('comments.edit', $comment) }}" class="btn btn-outline-primary btn-sm py-0">Edit</a>
                            @endcan
                            @can('delete', $comment)
                                <form method="POST" action="{{ route('comments.destroy', $comment) }}"
                                      onsubmit="return confirm('Delete this comment?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0">Delete</button>
                                </form>
                            @endcan
                        </div>
                    @endcanany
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

@push('scripts')
    <script src="{{ asset('js/recipe-ajax.js') }}"></script>
@endpush