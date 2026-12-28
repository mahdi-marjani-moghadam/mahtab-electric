<?php

namespace App\Models;

use App\Models\Concerns\HasViews;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PostCategory extends Model
{
    use HasFactory, HasViews;

    protected $fillable = ['title', 'slug', 'description', 'views'];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
