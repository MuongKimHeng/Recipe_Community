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