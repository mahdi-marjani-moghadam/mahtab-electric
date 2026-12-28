<?php

namespace App\Models;

use App\Models\Concerns\HasViews;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasFactory, HasViews;

    protected $fillable = ['title', 'slug', 'views'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
