@php($cover = $recipe->coverUrl())

<div class="card h-100 shadow-sm">
    @if ($cover)
        <img src="{{ $cover }}" class="card-img-top recipe-card-img" alt="{{ $recipe->title }}">
    @else
        <div class="recipe-placeholder d-flex align-items-center justify-content-center text-muted">No image</div>
    @endif

    <div class="card-body d-flex flex-column">
        <span class="badge text-bg-secondary align-self-start mb-2">{{ $recipe->category->name }}</span>

        <h2 class="h5 card-title">
            <a href="{{ route('recipes.show', $recipe) }}" class="stretched-link text-decoration-none text-dark">{{ $recipe->title }}</a>
        </h2>

        <p class="card-text text-muted small mb-2">by {{ $recipe->user->name }} &middot; {{ $recipe->servings }} servings</p>

        <div class="mb-2">
            @foreach ($recipe->tags as $tag)
                <span class="badge rounded-pill text-bg-success">{{ $tag->name }}</span>
            @endforeach
        </div>

        <div class="mt-auto small">
            @if ($recipe->ratings_count > 0)
                <span class="star">&#9733;</span>
                <strong>{{ number_format((float) $recipe->ratings_avg_score, 1) }}</strong>
                <span class="text-muted">({{ $recipe->ratings_count }})</span>
            @else
                <span class="text-muted">No ratings yet</span>
            @endif
        </div>
    </div>
</div>