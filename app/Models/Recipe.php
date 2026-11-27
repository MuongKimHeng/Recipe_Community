<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'description',
        'servings',
    ];

    protected function casts(): array
    {
        return [
            'servings' => 'integer',
        ];
    }

    /** Adds ratings_count and ratings_avg_score columns to the query. */
    public function scopeWithRatingStats(Builder $query): void
    {
        $query->withCount('ratings')->withAvg('ratings', 'score');
    }

    /** Everything a recipe card needs, loaded in a fixed number of queries (no N+1). */
    public function scopeForCards(Builder $query): void
    {
        $query->with(['category', 'user:id,name', 'tags', 'images'])->withRatingStats();
    }

    /**
     * Combinable search filters. Every filter that is present narrows the result (AND).
     * All values are passed as bound parameters, never concatenated into SQL.
     *
     * @param array<string, mixed> $filters keys: q, category, ingredient, tags (array of tag ids)
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $keyword = trim((string) ($filters['q'] ?? ''));
        $ingredient = trim((string) ($filters['ingredient'] ?? ''));
        $category = $filters['category'] ?? null;
        $tagIds = is_array($filters['tags'] ?? null) ? $filters['tags'] : [];

        // Keyword: title OR description. The inner group keeps the OR from
        // leaking out and breaking the other filters.
        $query->when($keyword !== '', function (Builder $q) use ($keyword): void {
            $like = '%'.$keyword.'%';

            $q->where(function (Builder $inner) use ($like): void {
                $inner->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        });

        $query->when(filled($category), function (Builder $q) use ($category): void {
            $q->where('category_id', (int) $category);
        });

        // Ingredient: at least one ingredient row whose name contains the text.
        $query->when($ingredient !== '', function (Builder $q) use ($ingredient): void {
            $q->whereHas('ingredients', function (Builder $i) use ($ingredient): void {
                $i->where('name', 'like', '%'.$ingredient.'%');
            });
        });

        // Tags: the recipe must have EVERY selected tag (one whereHas per tag).
        foreach ($tagIds as $tagId) {
            $query->whereHas('tags', function (Builder $t) use ($tagId): void {
                $t->where('tags.id', (int) $tagId);
            });
        }
    }

    /** URL of the first image, or null when the recipe has none. */
    public function coverUrl(): ?string
    {
        return $this->images->first()?->url();
    }

    /** The author of the recipe. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class)->orderBy('position');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(RecipeStep::class)->orderBy('position');
    }

    public function images(): HasMany
    {
        return $this->hasMany(RecipeImage::class)->orderBy('position');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Users who marked this recipe as a favorite. */
    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withTimestamps();
    }
}