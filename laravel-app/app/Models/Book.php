<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = ['title', 'author', 'description', 'genres', 'cover_image'];

    protected $casts = ['genres' => 'array'];

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }
}
