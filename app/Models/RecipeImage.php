<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class RecipeImage extends Model
{
    use HasFactory;

    protected $fillable = ['recipe_id', 'path', 'position'];

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    /** Public URL of the stored file, used in Blade as $image->url(). */
    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}